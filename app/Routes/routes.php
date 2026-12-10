<?php

declare(strict_types=1);

use App\Controllers\AboutController;
use App\Domain\Services\ExhibitsService;
use App\Controllers\ExhibitController;
use App\Controllers\CultureController;
use App\Helpers\DateTimeHelper;
use App\Controllers\ExhibitObjectController;
use App\Controllers\ArtistController;
use App\Controllers\AuthController;
use App\Helpers\LogHelper;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use App\Controllers\ArtController;
use App\Middleware\ArtifactAcceptMiddleware;
use App\Middleware\AuthMiddleware;
use Slim\Routing\RouteCollectorProxy;


return static function (Slim\App $app): void {

    // Routes without authentication check: /login, /token
    $app->get('/token', [AuthController::class, 'handleGenerateToken']);
    $app->post('/login', [AuthController::class, 'handleLogin']);
    $app->post('/register', [AuthController::class, 'handleRegister']);

    
    //* ROUTE: GET /
    $app->get('/', [AboutController::class, 'handleAboutWebService']);
    $app->get('/exhibits', [ExhibitController::class, 'handleGetExhibits']);

    $app->get('/log-access', [LogHelper::class, 'logAccess']);
    $app->get('/log-error', [LogHelper::class, 'logError']);


    $app->get('/exhibits/objects', [ExhibitObjectController::class, 'handleGetExhibitObjects']);
    $app->get('/exhibits/location/{location_id}', [ExhibitController::class, 'handleGetByLocationId']);


    $app->get('/exhibits/objects/{exhibit_object_id}', [ExhibitObjectController::class, 'handleGetByExhibitObjectId']);
    $app->get('/exhibits/{exhibit_id}/objects', [ExhibitObjectController::class, 'handleGetByExhibitId']);

    $app->get('/artists', [ArtistController::class, 'handleGetArtists']);
    $app->get('/artists/{artist_id}', [ArtistController::class, 'handleGetArtistById']);

    $app->get('/exhibits/{exhibit_id}', [ExhibitController::class, 'handleGetByExhibitId']);

    //* ROUTE: POST /exhibits
    $app->post('/exhibits', [ExhibitController::class, 'handleCreateExhibit']);

    //*Route: PUT /exhibits
    $app->put('/exhibits/{exhibit_id}', [ExhibitController::class, 'handleUpdateExhibit']);

    //*Route: Delete/exhibits
    $app->delete('/exhibits/{exhibit_id}', [ExhibitController::class, 'handleDeleteExhibit']);

    //* ROUTE: POST /artists
    $app->post('/artists', [ArtistController::class, 'handleCreateArtist']);
    $artifacts = $app->group('/artifacts', function (Slim\Routing\RouteCollectorProxy $group) {
        $group->get('', [ArtController::class, 'handleGetArtifacts']);
        $group->post('', [ArtController::class, 'handleCreateArt']);
        $group->put('/{artifact_id}', [ArtController::class, 'handleUpdateArtifact']);
        $group->delete('/{artifact_id}', [ArtController::class, 'handleDeleteArtifact']);
        $group->get('/{artifact_id}', [ArtController::class, 'handleGetArtifactById']);
    });
    $app->put('/artists/{artist_id}', [ArtistController::class, 'handleUpdateArtist']);
    $app->delete('/artists/{artist_id}', [ArtistController::class, 'handleDeleteArtist']);

    $artifacts->add(ArtifactAcceptMiddleware::class);
    $artifact_errors = new Slim\Middleware\ErrorMiddleware(
        $app->getCallableResolver(),
        $app->getResponseFactory(),
        false,
        true,
        true
    );
    $artifact_error_handler = $artifact_errors->getDefaultErrorHandler();
    $artifact_error_handler->forceContentType('application/json');
    $artifact_error_handler->registerErrorRenderer('application/json', function (\Throwable $exception, bool $display_error_details): string {
        $code = $exception instanceof Slim\Exception\HttpException ? $exception->getCode() : 500;
        return json_encode([
            'code' => $code,
            'message' => $code === 500 ? 'Internal server error.' : $exception->getMessage()
        ], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    });
    $artifacts->add($artifact_errors);


    //* NOTE: callback naming pattern: handle<ActionName>, e.g. handleGetPlayers
    //* ROUTE: GET /players
    //$app->get('/players', [PlayersController::class, 'handleGetPlayers']);

    //* ROUTE: GET /ping
    $app->get('/ping', function (Request $request, Response $response, $args) {

        $payload = [
            "greetings" => "Reporting! Hello there!",
            "now" => DateTimeHelper::now(DateTimeHelper::Y_M_D_H_M),
        ];
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR));
        return $response;
    });

    // Example route to test error handling.
    $app->get('/error', function (Request $request, Response $response, $args) {
        throw new \Slim\Exception\HttpNotFoundException($request, "Something went wrong");
    });

    //* ROUTE: GET /phpinfo -> Display PHP configuration (useful for Docker)
    //* Docker URL: http://localhost:8080/phpinfo
    $app->get('/phpinfo', function (Request $request, Response $response, $args) {
        ob_start();
        phpinfo();
        $info = ob_get_clean();
        $response->getBody()->write($info);
        return $response->withHeader('Content-Type', 'text/html');
    });

    //* ROUTE:POST /cultures
    $app->post("/cultures", [CultureController::class, "handleCreateCulture"]);

    //* ROUTE: PUT /cultures/{culture_id}
    $app->put("/cultures/{culture_id}", [CultureController::class, "handleUpdateCulture"]);

    //* ROUTE: DELETE /cultures/{culture_id}
    $app->delete("/cultures/{culture_id}", [CultureController::class, "handleDeleteCulture"]);

    //* ROUTE: GET /cultures/{culture_id}/
    $app->get('/cultures', [CultureController::class, 'handleGetCultures']);
    $app->get('/cultures/{culture_id}', [CultureController::class, 'handleGetCultureById']);
    $app->get('/cultures/{culture_id}/anthropology', [CultureController::class, 'handleGetCultureAnthropology']);
    $app->get('/cultures/{culture_id}/timeline', [CultureController::class, 'handleGetCultureTimeline']);
};
