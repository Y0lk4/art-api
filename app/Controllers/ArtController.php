<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Domain\Services\ArtifactsService;
use App\Exceptions\HttpConflictException;
use App\Exceptions\HttpUnsupportedMediaTypeException;
use App\Exceptions\HttpValidationException;
use App\Helpers\Core\Result;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpBadRequestException;
use Slim\Exception\HttpException;
use Slim\Exception\HttpNotFoundException;

class ArtController extends BaseController
{
    public function __construct(private ArtifactsService $artifacts_service) {}

    public function handleGetArtifacts(Request $request, Response $response): Response
    {
        try {
            $artifacts = $this->artifacts_service->getArtifacts($request->getQueryParams());
        } catch (\InvalidArgumentException $exception) {
            throw new HttpBadRequestException($request, $exception->getMessage(), $exception);
        }

        return $this->renderJson($response, $artifacts);
    }

    public function handleGetArtifactById(Request $request, Response $response, array $args): Response
    {
        try {
            $artifact = $this->artifacts_service->getArtifactById($args['artifact_id'], $request->getQueryParams());
        } catch (\InvalidArgumentException $exception) {
            throw new HttpBadRequestException($request, $exception->getMessage(), $exception);
        }

        if ($artifact === false) {
            throw new HttpNotFoundException($request, 'Artifact not found.');
        }

        return $this->renderJson($response, $artifact);
    }

    public function handleGetArtifactEnrichment(Request $request, Response $response, array $args): Response
    {
        try {
            $record = $this->artifacts_service->getArtifactEnrichment($args['artifact_id'], $request->getQueryParams());
        } catch (\InvalidArgumentException $exception) {
            throw new HttpBadRequestException($request, $exception->getMessage(), $exception);
        } catch (GuzzleException | \JsonException | \UnexpectedValueException $exception) {
            throw new HttpException($request, 'Wikipedia historical context is currently unavailable.', 502, $exception);
        }

        if ($record === false) {
            throw new HttpNotFoundException($request, 'Artifact not found.');
        }

        return $this->renderJson($response, $record);
    }

    public function handleEstimateArtifactMass(Request $request, Response $response): Response
    {
        $result = $this->artifacts_service->estimateArtifactMass($this->readArtifactPayload($request));
        $this->checkWriteResult($request, $result);

        return $this->renderJson($response, $result->getData());
    }

    /**
     * Creates an artifact from a JSON object.
     * @param Request $request Incoming request.
     * @param Response $response Outgoing response.
     * @return Response JSON confirmation with the generated object_id.
     */
    public function handleCreateArt(Request $request, Response $response): Response
    {
        $payload = $this->readArtifactPayload($request);
        $result = $this->artifacts_service->doCreateArtifact($payload);
        $this->checkWriteResult($request, $result);

        $object_id = $result->getData()['object_id'];
        $location = rtrim((string) $request->getUri()->withQuery('')->withFragment(''), '/') . '/' . $object_id;
        return $this->renderJson($response, [
            'code' => 201,
            'message' => $result->getMessage(),
            'object_id' => $object_id
        ], 201)->withHeader('Location', $location);
    }

    /**
     * Updates an artifact; title is required and omitted optional fields are kept.
     * @param Request $request Incoming JSON request.
     * @param Response $response Outgoing response.
     * @param array $args Route parameters containing artifact_id.
     * @return Response JSON confirmation.
     */
    public function handleUpdateArtifact(Request $request, Response $response, array $args): Response
    {
        $payload = $this->readArtifactPayload($request);
        $result = $this->artifacts_service->doUpdateArtifact($args['artifact_id'], $payload);
        $this->checkWriteResult($request, $result);
        return $this->renderJson($response, ['code' => 200, 'message' => $result->getMessage()]);
    }

    /**
     * Deletes an artifact using a matching object_id in the JSON body.
     * @param Request $request Incoming JSON request.
     * @param Response $response Outgoing response.
     * @param array $args Route parameters containing artifact_id.
     * @return Response JSON confirmation.
     */
    public function handleDeleteArtifact(Request $request, Response $response, array $args): Response
    {
        $payload = $this->readArtifactPayload($request);
        $result = $this->artifacts_service->doDeleteArtifact($args['artifact_id'], $payload);
        $this->checkWriteResult($request, $result);
        return $this->renderJson($response, ['code' => 200, 'message' => $result->getMessage()]);
    }

    /**
     * Requires the JSON media type and one JSON object rather than a list or scalar.
     * @param Request $request Incoming request.
     * @return array Parsed artifact fields.
     * @throws HttpBadRequestException If the JSON object cannot be read.
     * @throws HttpUnsupportedMediaTypeException If Content-Type is unsupported.
     */
    private function readArtifactPayload(Request $request): array
    {
        $media_type = strtolower(trim(explode(';', $request->getHeaderLine('Content-Type'))[0]));
        if ($media_type !== 'application/json') {
            throw new HttpUnsupportedMediaTypeException($request, 'Content-Type must be application/json.');
        }
        $body = (string) $request->getBody();
        if (!(json_decode($body) instanceof \stdClass) || !is_array($request->getParsedBody())) {
            throw new HttpBadRequestException($request, 'Body must be a valid JSON object.');
        }
        return $request->getParsedBody();
    }

    /**
     * Converts a failed service Result to a specialized HTTP exception.
     * @param Request $request Incoming request.
     * @param Result $result Service outcome.
     * @return void
     */
    private function checkWriteResult(Request $request, Result $result): void
    {
        if ($result->isSuccess()) {
            return;
        }
        $errors = $result->getErrors();
        if (($errors['status'] ?? null) === 404) {
            throw new HttpNotFoundException($request, $result->getMessage());
        }
        if (($errors['status'] ?? null) === 409) {
            throw new HttpConflictException($request, $result->getMessage());
        }
        $details = $errors ? ' ' . json_encode($errors, JSON_UNESCAPED_SLASHES) : '';
        throw new HttpValidationException($request, $result->getMessage() . $details);
    }
}
