<?php

namespace App\Controllers;

use App\Helpers\Validator;
use App\Domain\Services\ExhibitsService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use App\Domain\Models\ExhibitModel;
use Slim\Exception\HttpBadRequestException;
use Slim\Exception\HttpNotFoundException;
use function DI\string;

class ExhibitController extends BaseController
{

    public function __construct(private ExhibitModel $exhibit_model, private ExhibitsService $exhibits_service) {}

    public function handleGetExhibits(Request $request, Response $response): Response
    {
        $result = $this->exhibits_service->doGetExhibits($request->getQueryParams());

        if ($result->isFailure()) {
            throw new HttpBadRequestException($request, implode(' ', $result->getErrors()));
        }

        return $this->renderJson($response, $result->getData(), 200);
    }

    public function handleGetByExhibitId(Request $request, Response $response, array $args): Response
    {
        $result = $this->exhibits_service->doGetExhibitById($args['exhibit_id']);

        if ($result->isFailure()) {
            if ($result->getMessage() === 'The exhibit was not found.') {
                throw new HttpNotFoundException($request, implode(' ', $result->getErrors()));
            }
            throw new HttpBadRequestException($request, implode(' ', $result->getErrors()));
        }

        return $this->renderJson($response, $result->getData(), 200);
    }

    public function handleGetByLocationId(Request $request, Response $response, array $args): Response
    {
        $result = $this->exhibits_service->doGetExhibitsByLocationId($args['location_id'], $request->getQueryParams());

        if ($result->isFailure()) {
            if ($result->getMessage() === 'The exhibit was not found.') {
                throw new HttpNotFoundException($request, implode(' ', $result->getErrors()));
            }
            throw new HttpBadRequestException($request, implode(' ', $result->getErrors()));
        }

        return $this->renderJson($response, $result->getData(), 200);
    }

    public function handleCreateExhibit(Request $request, Response $response): Response
    {
        //* Get/retrieve from the body the representation of the collection to be created.
        //TODO: Check the null edge case
        $payload = $request->getParsedBody() ?? [];

        //* send the new items to service where they handle the validation
        $result = $this->exhibits_service->doCreateExhibit($payload);
        if ($result->isFailure()) {
            return $this->renderJson($response, [
                "code" => 422,
                "message" => $result->getMessage(),
                "errors" => $result->getErrors()
            ], 422);
        }

        return $this->renderJson($response, [
            "code" => 201,
            "message" => $result->getMessage(),
            "data" => $result->getData()
        ], 201);
    }

    public function handleUpdateExhibit(Request $request, Response $response, array $args): Response
    {
        $exhibit_id = $args['exhibit_id'];

        $payload = $request->getParsedBody() ?? [];

        $result = $this->exhibits_service->doUpdateExhibit((int) $exhibit_id, $payload);
        if ($result->isFailure()) {
            return $this->renderJson($response, [
                "code" => 404,
                "message" => $result->getMessage(),
                "errors" => $result->getErrors()
            ], 404);
        }

        return $this->renderJson($response, [
            "code" => 200,
            "message" => $result->getMessage(),
            "data" => $result->getData()
        ], 200);
    }

    public function handleDeleteExhibit(Request $request, Response $response, array $args): Response
    {
        $exhibit_id = $args['exhibit_id'];


        $result = $this->exhibits_service->doDeleteExhibit((int) $exhibit_id);
        if ($result->isFailure()) {
            return $this->renderJson($response, [
                "code" => 404,
                "message" => $result->getMessage(),
                "errors" => $result->getErrors()
            ], 404);
        }

        return $this->renderJson($response, [
            "code" => 200,
            "message" => $result->getMessage(),
            "data" => $result->getData()
        ], 200);
    }
}
