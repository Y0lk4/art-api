<?php

namespace App\Domain\Services;

use App\Domain\Models\ExhibitModel;
use App\Helpers\Core\Result;
use InvalidArgumentException;

class ExhibitsService extends BaseService
{

    public function __construct(private ExhibitModel $exhibit_model) {}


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
            throw new InvalidArgumentException();
        }

        if (!$this->validateID($exhibit, 'location_id',)) {
            //stand in for custom exception
            throw new InvalidArgumentException();
        }

        if (!$this->validateBoolean($exhibit, 'is_public')) {
            //stand in for custom exception
            throw new InvalidArgumentException();
        }

        if (!$this->isInArray($exhibit, 'visibility', ['private', 'public', 'unlisted'])) {
            //stand in for custom exception
            throw new InvalidArgumentException();
        }

        if (!$this->validateDate($exhibit, 'created_at', 'Y-m-d')) {
            //stand in for custom exception
            throw new InvalidArgumentException();
        }

        $this->exhibit_model->createExhibit($exhibit);
        return Result::success('ur mom');
    }

    public function doUpdateExhibit(array $exhibit): Result
    {

        return Result::success('ur mom');
    }
}
