<?php

namespace App\Domain\Services;

use App\Domain\Models\ExhibitModel;
use App\Helpers\Core\Result;
use InvalidArgumentException;
use App\Helpers\Core\AppSettings;
use App\Helpers\LogHelper;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

class ExhibitsService extends BaseService
{

    public function __construct(
        private ExhibitModel $exhibit_model,
        private AppSettings $app_settings
    ) {
        parent::__construct();
    }


    public function enrichExhibitWithCountryData(array $exhibit): array
    {
        $countryCode = $exhibit['country_code'] ?? null;
        if (empty($countryCode)) {
            return $exhibit; // if there are no location, it will just add nothing
        }

        $client = new Client(['timeout' => 5]);

        try {
            $apiResponse = $client->request(
                'GET',
                'https://api.restcountries.com/countries/v5/codes.alpha_2/' . urlencode($countryCode),
                [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $this->app_settings->get('rest_countries_api_key'),
                        'Accept' => 'application/json',
                    ],
                    'query' => ['response_fields' => 'currencies, timezones'],
                ]
            );
        } catch (GuzzleException $e) {
            LogHelper::makeErrorLogger()->warning('Country lookup failed: ' . $e->getMessage(), [
                'country_code' => $countryCode,
            ]);
            return $exhibit;
        }

        $url = "https://api.restcountries.com/countries/v5/codes.gec/" . $countryCode;
        $apiKey = $_ENV['REST_COUNTRIES_API_KEY'] ?? "YOUR_REST_COUNTRIES_API_KEY";

        $body = json_decode((string) $apiResponse->getBody(), true);
        $country = $body['data']['objects'][0] ?? [];

        $exhibit['country'] = [
            'currencies' => $country['currencies'] ?? [],
            'timezones'  => $country['timezones'] ?? [],
        ];


        return $exhibit;
    }

    //* The only fields a client may send in a POST/PUT body.
    //* exhibit_id, view_count, created_at and updated_at are set by the database.
    private const WRITABLE_FIELDS = ['user_id', 'location_id', 'exhibit_name', 'description', 'is_public', 'visibility', 'cover_image_url'];

    //* the acceptable filters and params and sorting fields, anything else is checked and
    //* should give an error
    private const SORT_FIELDS = ['exhibit_id', 'location_id', 'visibility', 'created_at', 'view_count', 'exhibit_name'];
    private const LIST_PARAMS = ['sort', 'order', 'page', 'page_size'];
    private const EXHIBIT_FILTERS = ['exhibit_name', 'visibility', 'location_id', 'created_after', 'created_before', 'views_min', 'views_max'];

    private function validateExhibit(array $exhibit): array
    {
        $errors = [];

        //! checks if there are any unknown fields in the writable fields (for put and post)
        $unknown = array_diff(array_keys($exhibit), self::WRITABLE_FIELDS);
        if (!empty($unknown)) {
            $errors['fields'] = 'These fields are unknown or read-only: ' . implode(', ', $unknown) . '.';
        }

        if (!$this->validateID($exhibit, 'user_id')) {
            $errors['user_id'] = 'user_id is required and must be a positive integer.';
        }

        if (!$this->validateID($exhibit, 'location_id')) {
            $errors['location_id'] = 'location_id is required and must be a positive integer.';
        }

        if (!$this->validateString($exhibit, 'exhibit_name', 1, 150)) {
            $errors['exhibit_name'] = 'exhibit_name is required and must be a string of 1 to 150 characters.';
        }

        // since the description is optional, it checks if its set first, before validating
        if (isset($exhibit['description']) && !$this->validateString($exhibit, 'description', 0, 65535)) {
            $errors['description'] = 'description must be a string of at most 65535 characters.';
        }

        if (!$this->validateBoolean($exhibit, 'is_public')) {
            $errors['is_public'] = 'is_public must be a boolean.';
        }

        if (!$this->isInArray($exhibit, 'visibility', ['private', 'public', 'unlisted'])) {
            $errors['visibility'] = 'visibility must be one of: private, public, unlisted.';
        }

        // checks if its set first before validating since this is optional
        if (isset($exhibit['cover_image_url']) && !$this->validateString($exhibit, 'cover_image_url', 1, 500)) {
            $errors['cover_image_url'] = 'cover_image_url must be a string of 1 to 500 characters.';
        }

        //* Only checks the database once the IDs are valid, so the foreign keys never fail.
        if (!isset($errors['user_id']) && !$this->exhibit_model->userExists((int) $exhibit['user_id'])) {
            $errors['user_id'] = 'No user found for the ID: ' . $exhibit['user_id'] . '.';
        }

        if (!isset($errors['location_id']) && !$this->exhibit_model->locationExists((int) $exhibit['location_id'])) {
            $errors['location_id'] = 'No location found for the ID: ' . $exhibit['location_id'] . '.';
        }

        return $errors;
    }

    // converts true or false as 1 or 0
    private function normalizeIsPublic(array $exhibit): array
    {
        if (isset($exhibit['is_public'])) {
            $exhibit['is_public'] = filter_var($exhibit['is_public'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
        }

        return $exhibit;
    }

    public function checkExhibitId(mixed $exhibit_id): ?Result
    {
        if (!$this->validateID(['exhibit_id' => $exhibit_id], 'exhibit_id')) {
            return Result::failure('The exhibit ID is invalid.', [
                'exhibit_id' => 'The exhibit ID must be a positive integer.'
            ]);
        }

        if ($this->exhibit_model->getExhibitById((int) $exhibit_id) === false) {
            return Result::failure('The exhibit was not found.', [
                'exhibit_id' => 'No exhibit found for the ID: ' . $exhibit_id
            ]);
        }

        return null;
    }

    /**
     * Checks the query params shared by both exhibit list routes:
     * no array values (?x[]=1), plus page, page_size, sort and order.
     * A bad value returns a 400 instead of reaching the model and crashing with a 500.
     */
    private function validateListParams(array $filters, array $allowed): array
    {
        $errors = [];

        //* rejects unknown parameters for filtering
        $unknown = array_diff(array_keys($filters), $allowed);
        if (!empty($unknown)) {
            $errors['params'] = 'These query parameters are not supported: ' . implode(', ', $unknown)
                . '. Allowed: ' . implode(', ', $allowed) . '.';
        }

        //! ?order[]=asc makes the value an array, which crashes string functions
        foreach ($filters as $field => $value) {
            if (is_array($value)) {
                $errors[$field] = $field . ' must be a single value, not an array.';
            }
        }

        foreach (['page', 'page_size'] as $field) {
            if (!isset($errors[$field]) && isset($filters[$field]) && !$this->validateID($filters, $field)) {
                $errors[$field] = $field . ' must be a positive integer.';
            }
        }

        if (!isset($errors['page_size']) && isset($filters['page_size']) && (int) $filters['page_size'] > 50) {
            $errors['page_size'] = 'page_size must be at most ' . 50 . '.';
        }

        //* checks if the the field you sort is an accepted field
        if (!isset($errors['sort']) && isset($filters['sort']) && !in_array($filters['sort'], self::SORT_FIELDS, true)) {
            $errors['sort'] = 'sort must be one of: ' . implode(', ', self::SORT_FIELDS) . '.';
        }

        //* checks if what the user wants to order by is an accepted value
        if (!isset($errors['order']) && isset($filters['order']) && !in_array(strtolower($filters['order']), ['asc', 'desc'], true)) {
            $errors['order'] = 'order must be one of: asc, desc.';
        }

        return $errors;
    }

    public function doGetExhibits(array $filters): Result
    {
        //*checks if the parameter is an accepted filter parameter
        $errors = $this->validateListParams($filters, array_merge(self::LIST_PARAMS, self::EXHIBIT_FILTERS));

        if (!isset($errors['visibility']) && !$this->isInArray($filters, 'visibility', ['public', 'private', 'unlisted'])) {
            $errors['visibility'] = 'visibility must be one of: public, private, unlisted.';
        }

        foreach (['location_id', 'views_min', 'views_max'] as $field) {
            if (!isset($errors[$field]) && isset($filters[$field]) && !$this->validateID($filters, $field)) {
                $errors[$field] = $field . ' must be a positive integer.';
            }
        }

        if (
            !isset($errors['views_min']) && !isset($errors['views_max'])
            && isset($filters['views_min'], $filters['views_max'])
            && (int) $filters['views_min'] > (int) $filters['views_max']
        ) {
            $errors['views_max'] = 'views_max must be greater than or equal to views_min.';
        }

        // dates only, no time: YYYY-MM-DD and a real calendar date (2026-02-30 fails checkdate)
        foreach (['created_after', 'created_before'] as $field) {
            if (!isset($errors[$field]) && isset($filters[$field])) {
                $parts = explode('-', $filters[$field]);

                //checks if the date follows the convention of yyyy-mm-dd and then checks if they
                // are ints
                //checkdate actually checks if the given date is an actual date, as in
                // if the date doesn't exist such as MM 13 or feb 30
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters[$field]) || !checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0])) {
                    $errors[$field] = $field . ' must be a date in YYYY-MM-DD format, e.g. 2026-01-01.';
                }
            }
        }

        // checks if there are errors for the filters, and the checks if they actually exist
        // to which afterwards they compare if before is bigger than after
        if (
            !isset($errors['created_after']) && !isset($errors['created_before'])
            && isset($filters['created_after'], $filters['created_before'])
            && $filters['created_after'] > $filters['created_before']
        ) {
            $errors['created_before'] = 'created_before must be on or after created_after.';
        }

        if (!empty($errors)) {
            return Result::failure('The filters are invalid.', $errors);
        }

        return Result::success('The exhibits were retrieved.', $this->exhibit_model->getExhibits($filters));
    }

    public function doGetExhibitById(mixed $exhibit_id): Result
    {
        if ($failed = $this->checkExhibitId($exhibit_id)) {
            return $failed;
        }

        $exhibit = $this->exhibit_model->getExhibitById((int) $exhibit_id);

        return Result::success('The exhibit was retrieved.', $this->enrichExhibitWithCountryData($exhibit));
    }

    public function doGetExhibitsByLocationId(mixed $location_id, array $filters): Result
    {
        if (!$this->validateID(['location_id' => $location_id], 'location_id')) {
            return Result::failure('The location ID is invalid.', [
                'location_id' => 'The location ID must be a positive integer.'
            ]);
        }

        $errors = $this->validateListParams($filters, self::LIST_PARAMS);
        if (!empty($errors)) {
            return Result::failure('The filters are invalid.', $errors);
        }

        $exhibits = $this->exhibit_model->getExhibitsByLocationId((int) $location_id, $filters);

        if (empty($exhibits['data'])) {
            return Result::failure('The exhibit was not found.', [
                'location_id' => 'No exhibit found with the location ID: ' . $location_id
            ]);
        }

        return Result::success('The exhibits were retrieved.', $exhibits);
    }

    /**
     * validates and inserts exhibits into the database
     *
     * @param array $exhibit the exhibits array to be added into the database
     * @return Result
     */
    public function doCreateExhibit(array $exhibit): Result
    {
        $errors = $this->validateExhibit($exhibit);

        if (!empty($errors)) {
            return Result::failure('The exhibit data is invalid.', $errors);
        }

        $exhibit_id = (int) $this->exhibit_model->createExhibit($this->normalizeIsPublic($exhibit));
        return Result::success('The exhibit was created.', ['exhibit_id' => $exhibit_id]);
    }

    public function doUpdateExhibit(mixed $exhibit_id, array $exhibit): Result
    {
        if ($failed = $this->checkExhibitId($exhibit_id)) {
            return $failed;
        }

        $errors = $this->validateExhibit($exhibit);
        if (!empty($errors)) {
            return Result::failure('The exhibit data is invalid.', $errors);
        }

        $this->exhibit_model->updateExhibit((int) $exhibit_id, $this->normalizeIsPublic($exhibit));

        return Result::success('The exhibit was updated.');
    }

    public function doDeleteExhibit(mixed $exhibit_id): Result
    {
        if ($failed = $this->checkExhibitId($exhibit_id)) {
            return $failed;
        }

        $this->exhibit_model->deleteExhibit((int) $exhibit_id);

        return Result::success('The exhibit was deleted.');
    }
}
