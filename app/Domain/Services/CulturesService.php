<?php

namespace App\Domain\Services;

use App\Domain\Models\CultureModel;
use App\Helpers\Core\Result;

class CulturesService extends BaseService
{
    public function __construct(private CultureModel $cultures_model) {
        parent::__construct();
    }


    /**
     * Validates and inserts new cultures into the database
     * @param array $new_cultures
     * @return Result
     */
    public function doCreateCultures(array $new_cultures): Result
    {
        //TODO: Use the Valicomb library to validate your new singleton resource
        if (!$this->validateID($new_cultures,'culture_id')) {
            return Result::failure("Validation failed for culture_id");
        }
        if(!($this->validateString($new_cultures,'culture_name', 1, 100)
            && $this->validatePattern($new_cultures, 'culture_name', 
            '/^[\p{L}\p{M}\s\'’\p{Pd},.()]+$/u'))) {
            return Result::failure("Validation failed for culture_name");
        }
        if(!($this->validateString($new_cultures,'region', 1, 100)
            && $this->validatePattern($new_cultures, 'region', 
            '/^[\p{L}\p{M}\s\'’\p{Pd},.()]+$/u'))) {
            return Result::failure("Validation failed for region");
        }
        if (!$this->isInArray($new_cultures, 'continent', [
            'africa', 'asia', 'europe', 'north_america', 'south_america', 'oceania', 'antarctica'])) {
            return Result::failure("Validation failed for continent");
        }
        if(!($this->validateString($new_cultures,'language_family', 1, 100)
            && $this->validatePattern($new_cultures, 'language_family', 
            '/^[\p{L}\p{M}\s\p{Pd}]+$/u'))) {
            return Result::failure("Validation failed for language_family");
        }
        if (!$this->validateID($new_cultures, 'time_period_start')
            || !$this->validateRange($new_cultures, 'time_period_start', -10000, 2100)) {
            return Result::failure("Validation failed for time_period_start");
        }
        if (!$this->validateID($new_cultures, 'time_period_end')
            || !$this->validateRange($new_cultures, 'time_period_end', -10000, 2100)) {
            return Result::failure("Validation failed for time_period_end");
        }
        if ((int) $new_cultures['time_period_start'] > (int) $new_cultures['time_period_end']) {
            return Result::failure("time_period_start must not be after time_period_end");
        }
        if(!$this->validateString($new_cultures,'description', 1, 5000)) {
            return Result::failure("Validation failed for description");
        }
        if (!array_key_exists('is_extinct_culture', $new_cultures)
            || !$this->validateBoolean($new_cultures, 'is_extinct_culture')) {
            return Result::failure("Validation failed for is_extinct_culture");
        }
        $this->cultures_model->createCultures($new_cultures);
        return Result::success("Creation Successful!");
    }

    public function doUpdateCultures(int $id, array $updated_cultures): Result
    {
        //TODO: Use the Valicomb library to validate your updated singleton resource
        if (isset($updated_cultures['culture_id']) && (int) $updated_cultures['culture_id'] !== $id) {
            return Result::failure("culture_id in the body does not match the URL");
        }
        if(!($this->validateString($updated_cultures,'culture_name', 1, 100)
            && $this->validatePattern($updated_cultures, 'culture_name', 
            '/^[\p{L}\p{M}\s\'’\p{Pd},.()]+$/u'))) {
            return Result::failure("Validation failed for culture_name");
        }
        if(!($this->validateString($updated_cultures,'region', 1, 100)
            && $this->validatePattern($updated_cultures, 'region', 
            '/^[\p{L}\p{M}\s\'’\p{Pd},.()]+$/u'))) {
            return Result::failure("Validation failed for region");
        }
        if (!$this->isInArray($updated_cultures, 'continent', [
            'africa', 'asia', 'europe', 'north_america', 'south_america', 'oceania', 'antarctica'])) {
            return Result::failure("Validation failed for continent");
        }
        if(!($this->validateString($updated_cultures,'language_family', 1, 100)
            && $this->validatePattern($updated_cultures, 'language_family', 
            '/^[\p{L}\p{M}\s\p{Pd}]+$/u'))) {
            return Result::failure("Validation failed for language_family");
        }
        if (!$this->validateID($updated_cultures, 'time_period_start')
            || !$this->validateRange($updated_cultures, 'time_period_start', -10000, 2100)) {
            return Result::failure("Validation failed for time_period_start");
        }
        if (!$this->validateID($updated_cultures, 'time_period_end')
            || !$this->validateRange($updated_cultures, 'time_period_end', -10000, 2100)) {
            return Result::failure("Validation failed for time_period_end");
        }
        if ((int) $updated_cultures['time_period_start'] > (int) $updated_cultures['time_period_end']) {
            return Result::failure("time_period_start must not be after time_period_end");
        }
        if(!$this->validateString($updated_cultures,'description', 1, 5000)) {
            return Result::failure("Validation failed for description");
        }
        if (!array_key_exists('is_extinct_culture', $updated_cultures)
            || !$this->validateBoolean($updated_cultures, 'is_extinct_culture')) {
            return Result::failure("Validation failed for is_extinct_culture");
        }
        $this->cultures_model->updateCulture($id, $updated_cultures);
        return Result::success("Update Successful!");
    }

    public function doDeleteCultures(int $id): Result
    {
        $this->cultures_model->deleteCulture($id);
        return Result::success("Deletion Successful!");
    }
}