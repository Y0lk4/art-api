<?php

namespace App\Controllers;


use App\Domain\Models\ArtistModel;
use App\Domain\Services\ArtistService;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpBadRequestException;
use Slim\Exception\HttpNotFoundException;
use App\Exceptions\HttpValidationException;
use App\Helpers\Validator;

class ArtistController extends BaseController 
{
    /**
     * Initializes the controller.
     *
     * @param ArtistModel $artist_model Artist model.
     * @param ArtistService $artist_service Artist service.
     */
    public function __construct(
        private ArtistModel $artist_model,
        private ArtistService $artist_service,
        private Client $museum_client = new Client(),
    ) {}

    /**
     * Gets all artists.
     *
     * @param Request $request HTTP request.
     * @param Response $response HTTP response.
     * @return Response JSON response.
     */
    public function handleGetArtists(Request $request, Response $response): Response
    {
        $filters = $request->getQueryParams();
        $artists = $this->artist_model->getArtists($filters);

        return $this->renderJson($response, $artists);
    }

    /**
     * Gets an artist by ID.
     *
     * @param Request $request HTTP request.
     * @param Response $response HTTP response.
     * @param array $args Route parameters.
     * @return Response JSON response.
     */
    public function handleGetArtistById(Request $request, Response $response, array $args): Response
    {
        $artist_id = $args['artist_id'];
        if (!Validator::isPositiveInt($artist_id)) {
            throw new HttpBadRequestException($request, "Invalid artist ID format.");
        }

        $artist = $this->artist_model->getArtistById((int) $artist_id);
        if ($artist === false) {
            throw new HttpNotFoundException($request, "No artist found for the ID: " . $artist_id);
        }

        return $this->renderJson($response, $artist, 200);
    }

    public function handleGetArtistEnrichment(Request $request, Response $response, array $args): Response
    {
        $artist_id = $args['artist_id'];
        if (!Validator::isPositiveInt($artist_id)) {
            throw new HttpBadRequestException($request, "Invalid artist ID format.");
        }

        $artist = $this->artist_model->getArtistById((int) $artist_id);
        if ($artist === false) {
            throw new HttpNotFoundException($request, "No artist found for the ID: " . $artist_id);
        }

        $displayName = trim($artist['display_name'] ?? '');
        $name = $displayName === '' ? trim($artist['full_name']) : $displayName;
        $enrichment = null;

        if ($name !== '') {
            try {
                $museumResponse = $this->museum_client->get('https://api.artic.edu/api/v1/agents/search', [
                    'query' => ['q' => $name, 'fields' => 'id,title,api_link', 'limit' => 5],
                    'connect_timeout' => 1,
                    'timeout' => 2,
                    'allow_redirects' => false,
                ]);
                $results = json_decode((string) $museumResponse->getBody(), true);

                if ($museumResponse->getStatusCode() === 200 && is_array($results['data'] ?? null)) {
                    $enrichment = $results;
                }
            } catch (GuzzleException) {
                // The local artist is still available if the museum request fails.
            }
        }

        return $this->renderJson($response, [
            'artist' => $artist,
            'enrichment' => $enrichment,
        ]);
    }

    /**
     * creates a new artist.
     *
     * @param Request $request HTTP request.
     * @param Response $response HTTP response.
     * @return Response JSON response.
     */
    public function handleCreateArtist(Request $request, Response $response): Response
    {
        $payload = $request->getParsedBody();

        if (!is_array($payload)) {
            throw new HttpBadRequestException($request, "Invalid JSON body.");
        }

        $result = $this->artist_service->doCreateArtists($payload);

        if ($result->isFailure()) {
            throw new HttpValidationException($request, "Failed to validate artist data.");
        }

        $data = [
            "code" => 201,
            "message" => "Artist created."
        ];

        return $this->renderJson($response, $data, 201);
    }
    
    public function handleUpdateArtist(Request $request, Response $response, array $args): Response
    {
        $artist_id = $args["artist_id"];

        if (!Validator::isPositiveInt($artist_id)) {
            throw new HttpBadRequestException($request, "Invalid artist ID format.");
        }

        if (!$this->artist_model->getArtistById((int) $artist_id)) {
            throw new HttpNotFoundException($request, "Artist not found.");
        }

        $payload = $request->getParsedBody();

        if (!is_array($payload)) {
            throw new HttpBadRequestException($request, "Invalid JSON body.");
        }

        $result = $this->artist_service->doUpdateArtist((int) $artist_id, $payload);

        if ($result->isFailure()) {
            throw new HttpValidationException($request, "Failed to validate artist data.");
        }

        $data = [
            "code" => 200,
            "message" => "Artist updated."
        ];

        return $this->renderJson($response, $data, 200);
    }

    public function handleDeleteArtist(Request $request, Response $response, array $args): Response
    {
        $artist_id = $args["artist_id"];

        if (!Validator::isPositiveInt($artist_id)) {
            throw new HttpBadRequestException($request, "Invalid artist ID format.");
        }

        if (!$this->artist_model->getArtistById((int) $artist_id)) {
            throw new HttpNotFoundException($request, "Artist not found.");
        }

        $result = $this->artist_service->doDeleteArtist((int) $artist_id);

        if ($result->isFailure()) {
            throw new HttpBadRequestException($request, "Failed to delete artist.");
        }

        $data = [
            "code" => 200,
            "message" => "Artist deleted."
        ];

        return $this->renderJson($response, $data, 200);
    }
}
