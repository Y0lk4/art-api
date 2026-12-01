<?php

namespace App\Domain\Services;

use App\Domain\Models\ExhibitModel;
use App\Helpers\Core\Result;
use InvalidArgumentException;

class ExhibitsService extends BaseService
{

    public function __construct(private ExhibitModel $exhibit_model)
    {
        parent::__construct();
    }


    public function enrichExhibitWithCountryDate(array $exhibit): array
    {
        $countryCode = $exhibit['country_code'] ?? 'CA';

        $url = "https://api.restcountries.com/countries/v5/codes.gec/" . $countryCode;
        $apiKey = $_ENV['REST_COUNTRIES_API_KEY'] ?? "YOUR_REST_COUNTRIES_API_KEY";

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer {$apiKey}",
            "Accept: application/json"
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200 && $response) {
            $countryData = json_decode($response, true);
            $exhibit['currency'] = $countryData['currencies'] ?? [];
            $exhibit['timezones'] = $countryData['timezones'] ?? [];
        }

        return $exhibit;
    }

    private function validateExhibit(array $exhibit): array
    {
        $errors = [];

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
     * Checks the sort and order query params so a bad value returns a 400
     * instead of reaching the model and crashing with a 500.
     */
    private function validateSortAndOrder(array $filters): array
    {
        $errors = [];
        $sortFields = ['exhibit_id', 'location_id', 'visibility', 'created_at', 'view_count', 'name'];

        if (isset($filters['sort']) && !in_array($filters['sort'], $sortFields, true)) {
            $errors['sort'] = 'sort must be one of: ' . implode(', ', $sortFields) . '.';
        }

        if (isset($filters['order']) && !in_array(strtolower($filters['order']), ['asc', 'desc'], true)) {
            $errors['order'] = 'order must be one of: asc, desc.';
        }

        return $errors;
    }

    public function doGetExhibits(array $filters): Result
    {
        $errors = [];

        if (!$this->isInArray($filters, 'visibility', ['public', 'private', 'unlisted'])) {
            $errors['visibility'] = 'visibility must be one of: public, private, unlisted.';
        }

        foreach (['location_id', 'views_min', 'views_max', 'page', 'page_size'] as $field) {
            if (isset($filters[$field]) && !$this->validateID($filters, $field)) {
                $errors[$field] = $field . ' must be a positive integer.';
            }
        }

        if (isset($filters['created_after']) && strtotime($filters['created_after']) === false) {
            $errors['created_after'] = 'created_after must be a valid ISO 8601 date-time.';
        }

        $errors = array_merge($errors, $this->validateSortAndOrder($filters));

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

        return Result::success('The exhibit was retrieved.', $this->exhibit_model->getExhibitById((int) $exhibit_id));
    }

    public function doGetExhibitsByLocationId(mixed $location_id, array $filters): Result
    {
        if (!$this->validateID(['location_id' => $location_id], 'location_id')) {
            return Result::failure('The location ID is invalid.', [
                'location_id' => 'The location ID must be a positive integer.'
            ]);
        }

        $errors = $this->validateSortAndOrder($filters);
        if (!empty($errors)) {
            return Result::failure('The filters are invalid.', $errors);
        }

        $exhibits =$this->exhibit_model->getExhibitsByLocationId((int) $location_id, $filters);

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

        $this->exhibit_model->createExhibit($this->normalizeIsPublic($exhibit));
        return Result::success('The exhibit was created.');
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
