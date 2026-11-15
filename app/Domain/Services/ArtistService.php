<?php

namespace App\Domain\Services;

use App\Domain\Models\ArtistModel;
use App\Helpers\Core\Result;

class ArtistService extends BaseService
{
    public function __construct(private ArtistModel $artist_model)
    {
        parent::__construct();
    }

    /**
     * Validates and inserts a new artist into the database.
     * @param array $new_artists
     * @return Result
     */
    public function doCreateArtists(array $new_artists): Result
    {
        if (!isset($new_artists['full_name']) ||
            !is_string($new_artists['full_name']) ||
            $this->validateString($new_artists, 'full_name', 1, 150) !== true) {
            return Result::failure("Invalid full_name.");
        }

        if (isset($new_artists['display_name']) &&
            (!is_string($new_artists['display_name']) ||
            $this->validateString($new_artists, 'display_name', 1, 150) !== true)) {
            return Result::failure("Invalid display_name.");
        }

        if (isset($new_artists['nationality']) &&
            (!is_string($new_artists['nationality']) ||
            $this->validateString($new_artists, 'nationality', 1, 100) !== true)) {
            return Result::failure("Invalid nationality.");
        }

        if (isset($new_artists['birth_date']) &&
            (!is_string($new_artists['birth_date']) ||
            $this->validateDate($new_artists, 'birth_date', 'Y-m-d') !== true)) {
            return Result::failure("Invalid birth_date.");
        }

        if (isset($new_artists['death_date']) &&
            (!is_string($new_artists['death_date']) ||
            $this->validateDate($new_artists, 'death_date', 'Y-m-d') !== true)) {
            return Result::failure("Invalid death_date.");
        }

        if (isset($new_artists['gender']) &&
            (!is_string($new_artists['gender']) ||
            $this->isInArray(
                $new_artists,
                'gender',
                ['male', 'female', 'unknown', 'other']
            ) !== true)) {
            return Result::failure("Invalid gender.");
        }

        if (isset($new_artists['biography']) &&
            !is_string($new_artists['biography'])) {
            return Result::failure("Invalid biography.");
        }

        if (isset($new_artists['is_anonymous']) &&
            $this->validateBoolean($new_artists, 'is_anonymous') !== true) {
            return Result::failure("Invalid is_anonymous.");
        }

        if (isset($new_artists['wikidata_url']) &&
            (!is_string($new_artists['wikidata_url']) ||
            $this->validateString($new_artists, 'wikidata_url', 1, 255) !== true)) {
            return Result::failure("Invalid wikidata_url.");
        }

        $this->artist_model->createArtist($new_artists);

        return Result::success("Artist created.");
    }

    /**
     * Validates and updates an existing artist in the database.
     * @param int $artist_id
     * @param array $updated_artist
     * @return Result
     */
    public function doUpdateArtist(int $artist_id, array $updated_artist): Result
    {
        if ($this->validateID(
            ['artist_id' => $artist_id],
            'artist_id'
        ) !== true) {
            return Result::failure("Invalid artist ID.");
        }

        if (array_key_exists('artist_id', $updated_artist) &&
            (string) $updated_artist['artist_id'] !== (string) $artist_id) {
            return Result::failure("Artist ID mismatch.");
        }

        if (!$this->artist_model->getArtistById($artist_id)) {
            return Result::failure("Artist not found.");
        }

        if (!isset($updated_artist['full_name']) ||
            !is_string($updated_artist['full_name']) ||
            $this->validateString($updated_artist, 'full_name', 1, 150) !== true) {
            return Result::failure("Invalid full_name.");
        }

        if (isset($updated_artist['display_name']) &&
            (!is_string($updated_artist['display_name']) ||
            $this->validateString($updated_artist, 'display_name', 1, 150) !== true)) {
            return Result::failure("Invalid display_name.");
        }

        if (isset($updated_artist['nationality']) &&
            (!is_string($updated_artist['nationality']) ||
            $this->validateString($updated_artist, 'nationality', 1, 100) !== true)) {
            return Result::failure("Invalid nationality.");
        }

        if (isset($updated_artist['birth_date']) &&
            (!is_string($updated_artist['birth_date']) ||
            $this->validateDate($updated_artist, 'birth_date', 'Y-m-d') !== true)) {
            return Result::failure("Invalid birth_date.");
        }

        if (isset($updated_artist['death_date']) &&
            (!is_string($updated_artist['death_date']) ||
            $this->validateDate($updated_artist, 'death_date', 'Y-m-d') !== true)) {
            return Result::failure("Invalid death_date.");
        }

        if (isset($updated_artist['gender']) &&
            (!is_string($updated_artist['gender']) ||
            $this->isInArray(
                $updated_artist,
                'gender',
                ['male', 'female', 'unknown', 'other']
            ) !== true)) {
            return Result::failure("Invalid gender.");
        }

        if (isset($updated_artist['biography']) &&
            !is_string($updated_artist['biography'])) {
            return Result::failure("Invalid biography.");
        }

        if (isset($updated_artist['is_anonymous']) &&
            $this->validateBoolean($updated_artist, 'is_anonymous') !== true) {
            return Result::failure("Invalid is_anonymous.");
        }

        if (isset($updated_artist['wikidata_url']) &&
            (!is_string($updated_artist['wikidata_url']) ||
            $this->validateString($updated_artist, 'wikidata_url', 1, 255) !== true)) {
            return Result::failure("Invalid wikidata_url.");
        }

        unset($updated_artist['artist_id']);

        $this->artist_model->updateArtist($artist_id, $updated_artist);

        return Result::success("Artist updated.");
    }

    /**
     * Validates and deletes an existing artist from the database.
     * @param int $artist_id
     * @return Result
     */
    public function doDeleteArtist(int $artist_id): Result
    {
        if ($this->validateID(
            ['artist_id' => $artist_id],
            'artist_id'
        ) !== true) {
            return Result::failure("Invalid artist ID.");
        }

        if (!$this->artist_model->getArtistById($artist_id)) {
            return Result::failure("Artist not found.");
        }

        $this->artist_model->deleteArtist($artist_id);

        return Result::success("Artist deleted.");
    }
}
