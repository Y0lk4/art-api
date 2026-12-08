<?php

namespace App\Controllers;

use App\Helpers\Core\AppSettings;
use GuzzleHttp\Client;
use App\Domain\Models\CultureModel;
use App\Domain\Services\CulturesService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpBadRequestException;
use Slim\Exception\HttpNotFoundException;
use Psr\Container\ContainerInterface;

class CultureController extends BaseController
{
    public function __construct(
        private CultureModel $cultures_model,
        private CulturesService $cultures_service,
        private AppSettings $app_settings
    ) {}

    public function handleGetCultures(Request $request, Response $response): Response
    {
        $filters = $request->getQueryParams();
        $page = filter_var($filters['page'] ?? 1, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        $page_size = filter_var($filters['page_size'] ?? 5, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        if (array_key_exists('is_extinct_culture', $filters)) {
            $filters['is_extinct_culture'] = match ($filters['is_extinct_culture']) {
                'true','1' => 1,
                'false','0' => 0,
                default => throw new HttpBadRequestException(
                    $request,
                    "is_extinct_culture must be a boolean value (true/false or 1/0)."
                ),
            };
        }

        if ($page === false || $page_size === false) {
            throw new HttpBadRequestException(
                $request,
                "page and page_size must be positive integers."
            );
        }
        $this->cultures_model->setPaginationOptions($page, $page_size);
        $cultures = $this->cultures_model->getCultures($filters);
        return $this->renderJson($response, $cultures);
    }
    public function handleGetCultureById(Request $request, Response $response, array $args): Response
    {
        $culture_id = $args["culture_id"];
        $pattern = "/^\d{1,9}$/";
        if (preg_match($pattern, $culture_id) === 0) {
            throw new HttpBadRequestException($request, "Invalid culture ID format.");
        }
        $culture = $this->cultures_model->getCultureById($culture_id);
        if (empty($culture) || !is_array($culture) && $culture === false) {
            throw new HttpNotFoundException($request, "No culture found for the ID: " . $culture_id);
        }
        return $this->renderJson($response, $culture, 200);
    }
    public function handleGetCultureAnthropology(Request $request, Response $response, array $args): Response
    {
        $client = new Client();
        $culture_id = $args["culture_id"];
        $culture = $this->cultures_model->getCultureById($culture_id);
        if (empty($culture) || !is_array($culture) && $culture === false) {
            throw new HttpNotFoundException($request, "No culture found for the ID: " . $culture_id);
        }
        $cultureName = $culture['culture_name'];
        $apiUrl = "https://api.si.edu/openaccess/api/v1.0/search?api_key=DEMO_KEY&q=" . urlencode($cultureName);
        $apiResponse = $client->request('GET',$apiUrl);
        $body = $apiResponse->getBody();
        $apiData = json_decode($body, true);
        $data = [
            'culture'=>$culture,
            'anthropology'=>$apiData
        ];
        return $this->renderJson($response, $data, 200);

    }
    public function handleGetCultureTimeline(Request $request, Response $response, array $args): Response
    {
        $client = new Client();
       

        $culture_id = $args["culture_id"];
        $culture = $this->cultures_model->getCultureById($culture_id);
        if (empty($culture) || !is_array($culture) && $culture === false) {
            throw new HttpNotFoundException($request, "No culture found for the ID: " . $culture_id);
        }

        $apiKey = $this->app_settings->get('harvard_api_key');

        $cultureName = $culture['culture_name'];

        $apiResponse = $client->request('GET','https://api.harvardartmuseums.org/object',[
        'query' => [
            'apikey' => $apiKey,
            'culture' => $cultureName
            ]
        ]);

        $body = $apiResponse->getBody();
        $apiData = json_decode($body, true);
        $data = [
            'culture'=>$culture,
            'timeline'=>$apiData
        ];
        return $this->renderJson($response, $data, 200);

    }

    public function handleCreateCulture(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        if (!is_array($data) || empty($data)) {
            throw new HttpBadRequestException($request, "No data provided for creating culture.");
        }
        $result = $this->cultures_service->doCreateCultures($data);
        if ($result->isFailure()) {
            throw new HttpBadRequestException($request, $result->getMessage());
        }
        
        return $this->renderJson($response, ["message" => "Culture created successfully."], 201);
    }

    public function handleUpdateCulture(Request $request, Response $response, array $args): Response
    {
        $culture_id = $args["culture_id"];
        $data = $request->getParsedBody();
        if (!is_array($data) || empty($data)) {
            throw new HttpBadRequestException($request, "No data provided for updating culture.");
        }
        $result = $this->cultures_service->doUpdateCultures($culture_id, $data);
        if ($result->isFailure()) {
            $errors = $result->getErrors();
            if (($errors['code'] ?? null) === 'not_found') {
                throw new HttpNotFoundException($request, "No culture found for the ID: " . $culture_id);
            }
            throw new HttpBadRequestException($request, $result->getMessage());
        }
        return $this->renderJson($response, ["message" => "Culture updated successfully."], 200);
    }

    public function handleDeleteCulture(Request $request, Response $response, array $args): Response
    {
        $culture_id = $args["culture_id"];
        $result = $this->cultures_service->doDeleteCultures($culture_id);
        if ($result->isFailure()) {
            throw new HttpNotFoundException($request, "No culture found for the ID: " . $culture_id);
        }
        return $this->renderJson($response, ["message" => "Culture deleted successfully."], 200);
    }
}

