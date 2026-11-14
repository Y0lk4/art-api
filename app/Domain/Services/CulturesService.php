<?php

namespace App\Domain\Services;

use App\Domain\Models\CultureModel;
use App\Helpers\Core\Result;

class CulturesService extends BaseService
{
    public function __construct(private CultureModel $cultures_model) {}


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
        if(!($this->validateString($new_cultures,'culture_name', 1, 255)
            && $this->validatePattern($new_cultures, 'culture_name', '/^[\p{L}\p{M}\s\'’\p{Pd},.()]+$/u'))) {
            return Result::failure("Validation failed for culture_name");
        }
        $this->cultures_model->createCultures($new_cultures);
        return Result::success("Creation Successful!");
    }

    public function doUpdateCultures(int $id, array $updated_cultures): Result
    {
        //TODO: Use the Valicomb library to validate your updated singleton resource
        $this->cultures_model->updateCulture($id, $updated_cultures);
        return Result::success("Update Successful!");
    }

    public function doDeleteCultures(int $id): Result
    {
        $this->cultures_model->deleteCulture($id);
        return Result::success("Deletion Successful!");
    }
}