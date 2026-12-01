<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class AboutController extends BaseController
{
    private const API_NAME = 'art-api';

    private const API_VERSION = '1.0.0';

    /**
     * Lists the API resources with full URIs and descriptions.
     * @param Request $request Incoming root request.
     * @param Response $response Outgoing response.
     * @return Response JSON service description.
     */
    public function handleAboutWebService(Request $request, Response $response): Response
    {

        $base_uri = rtrim((string) $request->getUri()->withQuery('')->withFragment(''), '/');
        $data = array(
            'api' => self::API_NAME,
            'version' => self::API_VERSION,
            'about' => 'API that displays arts and artifacts with their different cultures, exhibits and artists that it belongs to',
            'authors' => 'Jonathan, Renz, Adyen, Fahad',
            'resources' => [
                ['uri' => $base_uri . '/exhibits', 'description' => 'Museum exhibits.'],
                ['uri' => $base_uri . '/artists', 'description' => 'Artists represented in the collection.'],
                ['uri' => $base_uri . '/cultures', 'description' => 'Cultures represented in the collection.'],
                ['uri' => $base_uri . '/artifacts', 'description' => 'Museum artifacts with filtering, sorting, pagination, and write operations.']
            ]
        );

        return $this->renderJson($response, $data);
    }
}
