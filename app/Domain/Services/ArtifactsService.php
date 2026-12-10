<?php

declare(strict_types=1);

namespace App\Domain\Services;

use App\Domain\Models\ArtModel;
use App\Helpers\Core\PDOService;
use App\Helpers\Core\Result;
use Frostybee\Valicomb\Validator;
use GuzzleHttp\Client;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

class ArtifactsService extends BaseService
{
    private const WIKIPEDIA_PAGE_TITLES = [
        'Under the Wave off Kanagawa (The Great Wave)' => 'The Great Wave off Kanagawa',
    ];

    public function __construct(private PDOService $pdo_service, private Client $http_client)
    {
        parent::__construct();
    }

    public function getArtifacts(array $query): array
    {
        $allowed = ['title', 'department_id', 'culture_id', 'start_year', 'is_public_domain', 'sort', 'page', 'limit', 'offset'];
        foreach ($query as $name => $value) {
            if (!in_array($name, $allowed, true) || !is_string($value)) {
                throw new InvalidArgumentException('Invalid query parameter: ' . $name . '.');
            }
        }

        $filters = [];
        if (isset($query['title'])) {
            $length = preg_match_all('/./us', $query['title']);
            if ($length === false || $length < 1 || $length > 255 || trim($query['title']) === '') {
                throw new InvalidArgumentException('title must contain between 1 and 255 characters.');
            }
            $filters['title'] = $query['title'];
        }
        foreach (['department_id', 'culture_id', 'start_year'] as $name) {
            if (isset($query[$name])) {
                $filters[$name] = $this->validateInteger($query[$name], $name, $name === 'start_year' ? -2147483648 : 1);
            }
        }
        if (isset($query['is_public_domain'])) {
            if (!in_array($query['is_public_domain'], ['true', 'false'], true)) {
                throw new InvalidArgumentException('is_public_domain must be true or false.');
            }
            $filters['is_public_domain'] = $query['is_public_domain'] === 'true' ? 1 : 0;
        }

        $sort = $query['sort'] ?? 'title';
        $sort_field = str_starts_with($sort, '-') ? substr($sort, 1) : $sort;
        if (!in_array($sort_field, ArtModel::SORT_FIELDS, true)) {
            throw new InvalidArgumentException('sort must be title, start_year, end_year, acquisition_date, or created_at, optionally prefixed with -.');
        }

        $page = $this->validateInteger($query['page'] ?? '1', 'page', 1);
        $limit = $this->validateInteger($query['limit'] ?? '10', 'limit', 1, 100);
        $offset = isset($query['offset'])
            ? $this->validateInteger($query['offset'], 'offset', 0)
            : ($page - 1) * $limit;
        if ($offset > 2147483647) {
            throw new InvalidArgumentException('Pagination offset must not exceed 2147483647.');
        }

        $model = new ArtModel($this->pdo_service);
        return array_map($this->formatArtifact(...), $model->getArtifacts($filters, $sort, $limit, $offset));
    }

    public function getArtifactById(string $artifact_id, array $query = []): array|false
    {
        if ($query !== []) {
            throw new InvalidArgumentException('Query parameters are not supported for a single artifact.');
        }
        $object_id = $this->validateInteger($artifact_id, 'artifact_id', 1);
        $model = new ArtModel($this->pdo_service);
        $artifact = $model->getArtifactById($object_id);

        return $artifact === false ? false : $this->formatArtifact($artifact);
    }

    public function getArtifactEnrichment(string $artifact_id, array $query): array|false
    {
        $artifact = $this->getArtifactById($artifact_id, $query);
        if ($artifact === false) {
            return false;
        }

        $title = self::WIKIPEDIA_PAGE_TITLES[$artifact['title']] ?? $artifact['title'];
        $page = rawurlencode(str_replace(' ', '_', trim($title)));
        $response = $this->http_client->get(
            'https://en.wikipedia.org/api/rest_v1/page/summary/' . $page,
            [
                'connect_timeout' => 4,
                'timeout' => 7,
                'http_errors' => false,
                'allow_redirects' => ['max' => 3, 'protocols' => ['https']],
                'headers' => [
                    'Accept' => 'application/json',
                    'User-Agent' => 'ArtAPI/1.0 (https://github.com/Y0lk4/art-api)',
                ],
            ]
        );
        if ($response->getStatusCode() === 404) {
            return ['artifact' => $artifact, 'wikipedia' => null];
        }
        if ($response->getStatusCode() !== 200) {
            throw new \UnexpectedValueException('Wikipedia returned an unsuccessful status.');
        }

        $summary = json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);
        if (($summary['type'] ?? null) === 'disambiguation') {
            return ['artifact' => $artifact, 'wikipedia' => null];
        }
        $url = $summary['content_urls']['desktop']['page'] ?? null;
        if (!is_string($summary['title'] ?? null) || !is_string($summary['extract'] ?? null)
            || trim($summary['extract']) === '' || !is_string($url)) {
            throw new \UnexpectedValueException('Wikipedia returned an invalid page summary.');
        }

        return ['artifact' => $artifact, 'wikipedia' => [
            'title' => $summary['title'],
            'summary' => $summary['extract'],
            'url' => $url,
        ]];
    }

    public function estimateArtifactMass(array $measurements): Result
    {
        $fields = ['outer_diameter_cm', 'outer_height_cm', 'inner_diameter_cm', 'cavity_depth_cm', 'density_g_cm3'];
        $validator = new Validator($measurements);
        $validator->rule('required', $fields)->rule('numeric', $fields);
        $validator->validate();
        $errors = $validator->errors() ?: [];

        foreach ($fields as $field) {
            $value = $measurements[$field] ?? null;
            if (isset($measurements[$field]) && ((!is_int($value) && !is_float($value))
                || !is_finite($value) || $value <= 0)) {
                $errors[$field] = ['Must be a finite, positive JSON number.'];
            }
        }
        foreach (array_diff_key($measurements, array_flip($fields)) as $field => $value) {
            $errors[$field] = ['Unknown field.'];
        }
        if ($errors !== []) {
            return Result::failure('Invalid mass estimate inputs.', $errors);
        }

        if ($measurements['inner_diameter_cm'] >= $measurements['outer_diameter_cm']) {
            $errors['inner_diameter_cm'] = ['Must be smaller than the outer diameter.'];
        }
        if ($measurements['cavity_depth_cm'] >= $measurements['outer_height_cm']) {
            $errors['cavity_depth_cm'] = ['Must be smaller than the outer height.'];
        }
        if ($errors !== []) {
            return Result::failure('Invalid vessel dimensions.', $errors);
        }

        $outer_radius = $measurements['outer_diameter_cm'] / 2;
        $inner_radius = $measurements['inner_diameter_cm'] / 2;
        $outer_volume = M_PI * $outer_radius ** 2 * $measurements['outer_height_cm'];
        $cavity_volume = M_PI * $inner_radius ** 2 * $measurements['cavity_depth_cm'];
        $material_volume = $outer_volume - $cavity_volume;
        $mass_kg = $material_volume / 1000 * $measurements['density_g_cm3'];
        if (!is_finite($mass_kg) || $mass_kg <= 0) {
            return Result::failure('The estimate is outside the supported numeric range.');
        }

        return Result::success('Artifact mass estimated.', [
            'material_volume_cm3' => $material_volume,
            'estimated_mass_kg' => $mass_kg,
        ]);
    }

    private function validateInteger(string $value, string $name, int $minimum, int $maximum = 2147483647): int
    {
        if (!preg_match('/^-?(0|[1-9][0-9]*)$/D', $value)) {
            throw new InvalidArgumentException($name . ' must be an integer between ' . $minimum . ' and ' . $maximum . '.');
        }
        $integer = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $minimum, 'max_range' => $maximum]]);
        if ($integer === false) {
            throw new InvalidArgumentException($name . ' must be an integer between ' . $minimum . ' and ' . $maximum . '.');
        }

        return $integer;
    }

    private function formatArtifact(array $artifact): array
    {
        foreach (['object_id', 'department_id', 'culture_id', 'period_id', 'medium_id', 'start_year', 'end_year'] as $field) {
            if ($artifact[$field] !== null) {
                $artifact[$field] = (int) $artifact[$field];
            }
        }
        foreach (['height_cm', 'width_cm'] as $field) {
            if ($artifact[$field] !== null) {
                $artifact[$field] = (float) $artifact[$field];
            }
        }
        foreach (['is_highlight', 'is_public_domain'] as $field) {
            if ($artifact[$field] !== null) {
                $artifact[$field] = (bool) $artifact[$field];
            }
        }
        $timezone = new DateTimeZone(date_default_timezone_get());
        foreach (['created_at', 'updated_at'] as $field) {
            if ($artifact[$field] !== null) {
                $artifact[$field] = (new DateTimeImmutable($artifact[$field], $timezone))->format(DATE_RFC3339);
            }
        }

        return $artifact;
    }

    /**
     * Validates JSON fields and creates an artifact.
     * @param array $artifact Submitted writable fields.
     * @return Result Validation errors or the generated object_id.
     */
    public function doCreateArtifact(array $artifact): Result
    {
        $result = $this->validateArtifactData($artifact);
        if ($result->isFailure()) {
            return $result;
        }
        $model = new ArtModel($this->pdo_service);
        $object_id = $model->createArtifact($artifact);
        return Result::success('Artifact created.', ['object_id' => $object_id]);
    }

    /**
     * Validates the path ID and fields, then updates one existing artifact.
     * @param string $artifact_id Public path ID mapping to object_id.
     * @param array $artifact Submitted fields; title is required.
     * @return Result Success, validation errors, or a missing-record result.
     */
    public function doUpdateArtifact(string $artifact_id, array $artifact): Result
    {
        $result = $this->validateWriteId($artifact_id);
        if ($result->isFailure()) {
            return $result;
        }
        $model = new ArtModel($this->pdo_service);
        if ($model->getArtifactById((int) $artifact_id) === false) {
            return Result::failure('Artifact not found.', ['status' => 404]);
        }
        $result = $this->validateArtifactData($artifact);
        if ($result->isFailure()) {
            return $result;
        }
        $model->updateArtifact((int) $artifact_id, $artifact);
        return Result::success('Artifact updated.');
    }

    /**
     * Validates the JSON deletion ID and deletes only the requested artifact.
     * @param string $artifact_id Public path ID.
     * @param array $payload JSON object containing only object_id.
     * @return Result Success, validation errors, missing record, or relationship conflict.
     */
    public function doDeleteArtifact(string $artifact_id, array $payload): Result
    {
        $result = $this->validateWriteId($artifact_id);
        if ($result->isFailure()) {
            return $result;
        }
        $v = new Validator($payload);
        $v->rule('required', 'object_id')->rule('integer', 'object_id')
            ->rule('min', 'object_id', 1)->rule('max', 'object_id', 2147483647);
        if (!$v->validate()) {
            return Result::failure('Invalid deletion data.', $v->errors());
        }
        if (array_keys($payload) !== ['object_id'] || !is_int($payload['object_id'])
            || $payload['object_id'] !== (int) $artifact_id) {
            return Result::failure('Body must contain only an integer object_id matching artifact_id.');
        }
        $model = new ArtModel($this->pdo_service);
        if ($model->getArtifactById((int) $artifact_id) === false) {
            return Result::failure('Artifact not found.', ['status' => 404]);
        }
        try {
            $deleted = $model->deleteArtifact((int) $artifact_id);
        } catch (\RuntimeException $exception) {
            // BaseModel preserves the PDO exception as the previous exception.
            $previous = $exception->getPrevious();
            if ($previous instanceof \PDOException && ($previous->errorInfo[1] ?? null) === 1451) {
                return Result::failure('Artifact is referenced by an image, artist, or exhibit.', ['status' => 409]);
            }
            throw $exception;
        }
        if ($deleted === 0) {
            return Result::failure('Artifact not found.', ['status' => 404]);
        }
        return Result::success('Artifact deleted.');
    }

    /**
     * Validates an artifact path ID with Valicomb and canonical integer syntax.
     * @param string $artifact_id Public path ID.
     * @return Result Valid ID or validation details.
     */
    private function validateWriteId(string $artifact_id): Result
    {
        $v = new Validator(['artifact_id' => $artifact_id]);
        $v->rule('required', 'artifact_id')->rule('integer', 'artifact_id')
            ->rule('min', 'artifact_id', 1)->rule('max', 'artifact_id', 2147483647);
        if (!$v->validate()) {
            return Result::failure('Invalid artifact_id.', $v->errors());
        }
        if (!preg_match('/^[1-9][0-9]*$/D', $artifact_id)) {
            return Result::failure('artifact_id must be a positive integer.');
        }
        return Result::success('Valid artifact_id.');
    }

    /**
     * Validates writable fields against artifact SQL types and relationships.
     * Generated IDs/timestamps and unknown fields cannot be written.
     * @param array $artifact Submitted JSON object.
     * @return Result Validation details or success.
     */
    private function validateArtifactData(array $artifact): Result
    {
        $strings = ['title' => 255, 'object_name' => 100, 'object_date' => 50, 'credit_line' => 255];
        $foreign_keys = ['department_id', 'culture_id', 'period_id', 'medium_id'];
        $integers = array_merge($foreign_keys, ['start_year', 'end_year']);
        $decimals = ['height_cm', 'width_cm'];
        $booleans = ['is_highlight', 'is_public_domain'];
        $allowed = array_merge(array_keys($strings), $integers, $decimals, $booleans,
            ['acquisition_date', 'rights_and_reproduction']);
        $errors = [];
        $v = new Validator($artifact);
        $v->rule('required', 'title')->rule('lengthBetween', 'title', 1, 255);
        foreach ($artifact as $field => $value) {
            if (!in_array($field, $allowed, true)) {
                $errors[$field] = ['Unknown or generated field.'];
                continue;
            }
            if ($value === null && $field !== 'title') {
                continue;
            }
            if (isset($strings[$field])) {
                if (!is_string($value)) {
                    $errors[$field] = ['Must be a JSON string.'];
                } else {
                    $v->rule('lengthMax', $field, $strings[$field]);
                    if ($field === 'title' && trim($value) === '') {
                        $errors[$field] = ['Title cannot be blank.'];
                    }
                }
            } elseif (in_array($field, $integers, true)) {
                if (!is_int($value)) {
                    $errors[$field] = ['Must be a JSON integer.'];
                }
                $v->rule('integer', $field)->rule('min', $field, in_array($field, $foreign_keys, true) ? 1 : -2147483648)
                    ->rule('max', $field, 2147483647);
            } elseif (in_array($field, $decimals, true)) {
                if (!is_int($value) && !is_float($value)) {
                    $errors[$field] = ['Must be a JSON number.'];
                }
                $v->rule('numeric', $field)->rule('min', $field, -999999.99)->rule('max', $field, 999999.99);
                if (is_numeric($value) && abs((float) $value - round((float) $value, 2)) > 0.0000001) {
                    $errors[$field] = ['Use at most two decimal places.'];
                }
            } elseif (in_array($field, $booleans, true)) {
                $v->rule('boolean', $field);
                if (!is_bool($value)) {
                    $errors[$field] = ['Must be a JSON boolean.'];
                }
            } elseif ($field === 'acquisition_date') {
                $v->rule('dateFormat', $field, 'Y-m-d');
                if (!is_string($value) || !preg_match('/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}$/D', $value)) {
                    $errors[$field] = ['Use a date in YYYY-MM-DD format, year 1000 through 9999.'];
                }
            } elseif ($field === 'rights_and_reproduction') {
                $v->rule('in', $field, ['public_domain', 'restricted', 'unknown']);
                if (!is_string($value) || !in_array($value, ['public_domain', 'restricted', 'unknown'], true)) {
                    $errors[$field] = ['Use public_domain, restricted, or unknown.'];
                }
            }
        }
        if (!$v->validate()) {
            $errors = array_merge($v->errors(), $errors);
        }
        if ($errors !== []) {
            return Result::failure('Invalid artifact data.', $errors);
        }
        $model = new ArtModel($this->pdo_service);
        foreach ($foreign_keys as $field) {
            if (isset($artifact[$field]) && !$model->relatedRecordExists($field, $artifact[$field])) {
                $errors[$field] = ['Related record does not exist.'];
            }
        }
        if ($errors !== []) {
            return Result::failure('Invalid artifact relationships.', $errors);
        }
        return Result::success('Valid artifact data.');
    }
}
