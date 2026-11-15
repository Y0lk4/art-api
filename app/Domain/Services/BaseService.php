<?php

declare(strict_types=1);

namespace App\Domain\Services;

use Frostybee\Valicomb\Validator;

/**
 * Base service class for all services.
 *
 * This class provides a base implementation for all services.
 * It is intended to be extended by specific service classes.
 */
abstract class BaseService
{

    private ?Validator $v = null;
    //*NOTES: Here, you can define common methods for all services such as logging, validation, etc.
    public function __construct()
    {
        $this->v = new Validator([]);
    }
    /**
     * Summary of validateInteger
     * @param array $data
     * @return void
     */
    public function validateID(array $data, string $parameterName): bool | array
    {
        $v = $this->v->withData($data);
        $v->rule('required', $parameterName)
            ->rule('integer', $parameterName)
            ->rule('min', $parameterName, 1);

        return $v->validate();
    }
    /**
     * Validates if a string's length is within the given range.
     * @param array $data
     * @param string $parameterName
     * @param int $min
     * @param int $max
     * @return bool|array true if valid, or an array of errors if invalid
     */
    public function validateString(array $data, string $parameterName, int $min, int $max): bool | array {
        $v = $this->v->withData($data);

        $v->rule('required', $parameterName)
        ->rule('lengthBetween', $parameterName, $min, $max);

        return $v->validate();
    }
    /**
     * Summary of validateRange
     * @param array $data
     * @param int $min
     * @param int $max
     * @return void
     */
    public function validateRange(array $data, string $parameterName, int $min, int $max): bool | array
    {
        $v = $this->v->withData($data);
        $v->rule('between', $parameterName, [$min, $max]);

        return $v->validate();
    }
    /**
     * Summary of validateDate
     * @param array $data
     * @param string $date
     * @return void
     */
    public function validateDate(array $data, string $parameterName, string $dateFormat): bool | array
    {
        $v = $this->v->withData($data);
        $v->rule('dateFormat', $parameterName, $dateFormat);

        return $v->validate();
    }

    /**
     * Verifies if a data is in the array given
     * @param array $data the data that we are validating
     * @param array $array the array we are looking into to validate if the data is equal to a value in the array
     * @return bool
     * For example:
     *      data given: banana
     *      array: [banana, apple, grapes]
     *      returns true;
     */
    public function isInArray(array $data, string $parameterName, array $array): bool | array
    {
        //how to make it not case sensitive
        $v = $this->v->withData($data);
        $v->forFields([
            $parameterName => [[
                'in',
                $array,
                'ignoreCase' => true
            ]],
        ]);
        return $v->validate();
    }

    /**
     * Summary of validateBoolean
     * @param array $data the data that we need to validate
     * @param string $dataName the name of the data that is supposed to be a boolean
     * @return void
     */
    public function validateBoolean(array $data, string $parameterName): bool | array
    {
        $v = $this->v->withData($data);
        $v->rule('boolean', $parameterName);

        return $v->validate();
    }
}