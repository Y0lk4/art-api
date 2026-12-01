<?php

namespace App\Controllers;

use App\Domain\Services\ExhibitsService;
use App\Exceptions\HttpValidationException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpBadRequestException;
use Slim\Exception\HttpNotFoundException;

class ExhibitController extends BaseController
{
    public function __construct(private ExhibitsService $exhibits_service) {}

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
        $payload = $request->getParsedBody() ?? [];

        //* send the new items to service where they handle the validation
        $result = $this->exhibits_service->doCreateExhibit($payload);

        if ($result->isFailure()) {
            throw new HttpValidationException($request, implode(' ', $result->getErrors()));
        }

        return $this->renderJson($response, [
            "code" => 201,
            "message" => $result->getMessage(),
            "data" => $result->getData()
        ], 201);
    }

    public function handleUpdateExhibit(Request $request, Response $response, array $args): Response
    {
        $payload = $request->getParsedBody() ?? [];

        $result = $this->exhibits_service->doUpdateExhibit($args['exhibit_id'], $payload);

        if ($result->isFailure()) {
            if ($result->getMessage() === 'The exhibit ID is invalid.') {
                throw new HttpBadRequestException($request, implode(' ', $result->getErrors()));
            }
            if ($result->getMessage() === 'The exhibit was not found.') {
                throw new HttpNotFoundException($request, implode(' ', $result->getErrors()));
            }
            throw new HttpValidationException($request, implode(' ', $result->getErrors()));
        }

        return $this->renderJson($response, [
            "code" => 200,
            "message" => $result->getMessage(),
            "data" => $result->getData()
        ], 200);
    }

    public function handleDeleteExhibit(Request $request, Response $response, array $args): Response
    {

        $result = $this->exhibits_service->doDeleteExhibit($args['exhibit_id']);

        if ($result->isFailure()) {
            if ($result->getMessage() === 'The exhibit ID is invalid.') {
                throw new HttpBadRequestException($request, implode(' ', $result->getErrors()));
            }
            throw new HttpNotFoundException($request, implode(' ', $result->getErrors()));
        }

        return $this->renderJson($response, [
            "code" => 200,
            "message" => $result->getMessage(),
            "data" => $result->getData()
        ], 200);
    }
}
