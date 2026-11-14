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


    /**
     * validates and inserts exhibits into the database
     *
     * @param array $exhibit the exhibits array to be added into the database
     * @return Result
     */
    public function doCreateExhibit(array $exhibit): Result
    {

        //     CREATE TABLE exhibit (
        //     exhibit_id          INT AUTO_INCREMENT PRIMARY KEY,
        //     user_id             INT NOT NULL,
        //     location_id         INT NOT NULL,
        //     exhibit_name        VARCHAR(150) NOT NULL,
        //     description         TEXT,
        //     is_public           BOOLEAN DEFAULT FALSE,
        //     cover_image_url     VARCHAR(500),
        //     visibility          ENUM('private','public','unlisted') DEFAULT 'private',
        //     created_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        //     updated_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        //     view_count          INT DEFAULT 0,
        //     CONSTRAINT fk_exhibit_user     FOREIGN KEY (user_id)     REFERENCES user(user_id),
        //     CONSTRAINT fk_exhibit_location FOREIGN KEY (location_id) REFERENCES location(location_id)
        // );
        //do shit
        //TODO: use the Valicomb lib to validate the singleton resources/items.
        // I will process ONLY 1 item.
        if (!$this->validateID($exhibit, 'user_id',)) {
            //stand in for custom exception
            return Result::failure('ur mom');
        }

        if (!$this->validateID($exhibit, 'location_id',)) {
            //stand in for custom exception
            return Result::failure('ur mom');
        }

        if (!$this->validateBoolean($exhibit, 'is_public')) {
            //stand in for custom exception
            return Result::failure('ur mom');
        }

        if (!$this->isInArray($exhibit, 'visibility', ['private', 'public', 'unlisted'])) {
            //stand in for custom exception
            return Result::failure('ur mom');
        }

        if (!$this->validateDate($exhibit, 'created_at', 'Y-m-d')) {
            //stand in for custom exception
            $error = [
                'created_at' => 'The inputted date does not have the correct format'
            ];
            return Result::failure('ur mom');
        }

        if (!$this->validateDate($exhibit, 'updated_at', 'Y-m-d')) {
            //stand in for custom exception
            $error = [
                'updated_at' => 'The inputted date does not have the correct format'
            ];
            return Result::failure('ur mom');
        }

        $this->exhibit_model->createExhibit($exhibit);
        return Result::success('ur mom');
    }

    public function doUpdateExhibit(array $exhibit): Result
    {
        if (!$this->validateID($exhibit, 'user_id',)) {
            //stand in for custom exception
            return Result::failure('ur mom');
        }

        if (!$this->validateID($exhibit, 'location_id',)) {
            //stand in for custom exception
            return Result::failure('ur mom');
        }

        if (!$this->validateBoolean($exhibit, 'is_public')) {
            //stand in for custom exception
            return Result::failure('ur mom');
        }

        if (!$this->isInArray($exhibit, 'visibility', ['private', 'public', 'unlisted'])) {
            //stand in for custom exception
            return Result::failure('ur mom');
        }

        if (!$this->validateDate($exhibit, 'created_at', 'Y-m-d')) {
            //stand in for custom exception
            $error = [
                'created_at' => 'The inputted date does not have the correct format'
            ];
            return Result::failure('ur mom');
        }

        if (!$this->validateDate($exhibit, 'updated_at', 'Y-m-d')) {
            //stand in for custom exception
            $error = [
                'updated_at' => 'The inputted date does not have the correct format'
            ];
            return Result::failure('ur mom');
        }


        $this->exhibit_model->updateExhibit($exhibit);
        return Result::success('ur mom');
    }

    public function doDeleteExhibit(array $exhibit): Result
    {
        $this->exhibit_model->deleteExhibit($exhibit);
        return Result::success('ur mom');
    }
}
