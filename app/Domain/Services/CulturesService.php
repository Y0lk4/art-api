<?php

namespace App\Domain\Services;

use App\Domain\Models\CultureModel;
use App\Helpers\Core\Result;

class CulturesService extends BaseService
{
    public function __construct(private CultureModel $cultures_model) {
        parent::__construct();
    }
    private const WRITABLE_FIELDS = [
        'culture_name', 'region', 'continent', 'language_family',
        'time_period_start', 'time_period_end', 'description', 'is_extinct_culture',
    ];
    /**
     * Validates and inserts new cultures into the database
     * @param array $new_cultures
     * @return Result
     */
    public function doCreateCultures(array $new_cultures): Result
{
    if (array_diff(array_keys($new_cultures), self::WRITABLE_FIELDS) !== []) {
        return Result::failure("The body contains an unsupported culture field");
    }

    if (!($this->validateString($new_cultures, 'culture_name', 1, 100)
        && $this->validatePattern($new_cultures, 'culture_name',
            '/^[\p{L}\p{M}\s\'’\p{Pd},.()]+$/u'))) {
        return Result::failure("Validation failed for culture_name");
    }

    if (isset($new_cultures['region'])
        && !($this->validateString($new_cultures, 'region', 1, 100)
            && $this->validatePattern($new_cultures, 'region',
                '/^[\p{L}\p{M}\s\'’\p{Pd},.()]+$/u'))) {
        return Result::failure("Validation failed for region");
    }

    if (isset($new_cultures['continent'])
        && !in_array($new_cultures['continent'], [
            'africa', 'asia', 'europe', 'north_america',
            'south_america', 'oceania', 'antarctica',
        ], true)) {
        return Result::failure("Validation failed for continent");
    }

    if (isset($new_cultures['language_family'])
        && !($this->validateString($new_cultures, 'language_family', 1, 100)
            && $this->validatePattern($new_cultures, 'language_family',
                '/^[\p{L}\p{M}\s\p{Pd}]+$/u'))) {
        return Result::failure("Validation failed for language_family");
    }

    if (isset($new_cultures['time_period_start'])
        && (!is_int($new_cultures['time_period_start'])
            || $new_cultures['time_period_start'] < -10000
            || $new_cultures['time_period_start'] > 2100)) {
        return Result::failure("Validation failed for time_period_start");
    }

    if (isset($new_cultures['time_period_end'])
        && (!is_int($new_cultures['time_period_end'])
            || $new_cultures['time_period_end'] < -10000
            || $new_cultures['time_period_end'] > 2100)) {
        return Result::failure("Validation failed for time_period_end");
    }

    if (isset($new_cultures['time_period_start'], $new_cultures['time_period_end'])
        && $new_cultures['time_period_start'] > $new_cultures['time_period_end']) {
        return Result::failure("time_period_start must not be after time_period_end");
    }

    if (isset($new_cultures['description'])
        && !$this->validateString($new_cultures, 'description', 1, 5000)) {
        return Result::failure("Validation failed for description");
    }

    if (isset($new_cultures['is_extinct_culture'])
        && !in_array($new_cultures['is_extinct_culture'], [0, 1], true)) {
        return Result::failure("Validation failed for is_extinct_culture");
    }

    $this->cultures_model->createCultures($new_cultures);
    return Result::success("Creation Successful!");
}

public function doUpdateCultures(int $id, array $updated_cultures): Result
{
    if ($updated_cultures === []) {
        return Result::failure("Provide at least one culture field");
    }

    if (array_diff(array_keys($updated_cultures), self::WRITABLE_FIELDS) !== []) {
        return Result::failure("The body contains an unsupported culture field");
    }

    if (array_key_exists('culture_name', $updated_cultures)
        && !($this->validateString($updated_cultures, 'culture_name', 1, 100)
            && $this->validatePattern($updated_cultures, 'culture_name',
                '/^[\p{L}\p{M}\s\'’\p{Pd},.()]+$/u'))) {
        return Result::failure("Validation failed for culture_name");
    }

    if (isset($updated_cultures['region'])
        && !($this->validateString($updated_cultures, 'region', 1, 100)
            && $this->validatePattern($updated_cultures, 'region',
                '/^[\p{L}\p{M}\s\'’\p{Pd},.()]+$/u'))) {
        return Result::failure("Validation failed for region");
    }

    if (isset($updated_cultures['continent'])
        && !in_array($updated_cultures['continent'], [
            'africa', 'asia', 'europe', 'north_america',
            'south_america', 'oceania', 'antarctica',
        ], true)) {
        return Result::failure("Validation failed for continent");
    }

    if (isset($updated_cultures['language_family'])
        && !($this->validateString($updated_cultures, 'language_family', 1, 100)
            && $this->validatePattern($updated_cultures, 'language_family',
                '/^[\p{L}\p{M}\s\p{Pd}]+$/u'))) {
        return Result::failure("Validation failed for language_family");
    }

    if (isset($updated_cultures['time_period_start'])
        && (!is_int($updated_cultures['time_period_start'])
            || $updated_cultures['time_period_start'] < -10000
            || $updated_cultures['time_period_start'] > 2100)) {
        return Result::failure("Validation failed for time_period_start");
    }

    if (isset($updated_cultures['time_period_end'])
        && (!is_int($updated_cultures['time_period_end'])
            || $updated_cultures['time_period_end'] < -10000
            || $updated_cultures['time_period_end'] > 2100)) {
        return Result::failure("Validation failed for time_period_end");
    }

    if (isset($updated_cultures['description'])
        && !$this->validateString($updated_cultures, 'description', 1, 5000)) {
        return Result::failure("Validation failed for description");
    }

    if (isset($updated_cultures['is_extinct_culture'])
        && !in_array($updated_cultures['is_extinct_culture'], [0, 1], true)) {
        return Result::failure("Validation failed for is_extinct_culture");
    }

    $culture = $this->cultures_model->getCultureById($id);
    if ($culture === false) {
        return Result::failure(
            "No culture found for the ID: " . $id,
            ['code' => 'not_found']
        );
    }

    if (array_key_exists('time_period_start', $updated_cultures)
        || array_key_exists('time_period_end', $updated_cultures)) {
        $dates = array_replace($culture, $updated_cultures);

        if (isset($dates['time_period_start'], $dates['time_period_end'])
            && (int) $dates['time_period_start'] > (int) $dates['time_period_end']) {
            return Result::failure("time_period_start must not be after time_period_end");
        }
    }

    $this->cultures_model->updateCulture($id, $updated_cultures);
    return Result::success("Update Successful!");
}

    public function doDeleteCultures(int $id): Result
    {
        $deletedCulture = $this->cultures_model->getCultureById($id);
        if ($deletedCulture === 0 ) {
            return Result::failure(
                "No culture found for the ID: " . $id,
                ['code' => 'not_found']
            );
        }
        return Result::success("Deletion Successful!");
    }
}
