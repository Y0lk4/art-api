<?php

declare(strict_types=1);

use App\Controllers\AboutController;
use App\Controllers\AuthController;
use App\Domain\Services\ExhibitsService;
use App\Controllers\ExhibitController;
use App\Controllers\CultureController;
use App\Helpers\DateTimeHelper;
use App\Controllers\ExhibitObjectController;
use App\Controllers\ArtistController;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use App\Controllers\ArtController;
use App\Middleware\ArtifactAcceptMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\RateLimitMiddleware;
use Slim\Middleware\ErrorMiddleware;
use Slim\Routing\RouteCollectorProxy;


return static function (Slim\App $app): void {

    $route_errors = new ErrorMiddleware($app->getCallableResolver(), $app->getResponseFactory(), true, true, true);
    $route_errors->getDefaultErrorHandler()->forceContentType(APP_MEDIA_TYPE_JSON);

    $app->post('/register', [AuthController::class, 'handleRegister'])
        ->add($route_errors)
        ->add(RateLimitMiddleware::class);
    $app->post('/login', [AuthController::class, 'handleLogin'])
        ->add($route_errors)
        ->add(RateLimitMiddleware::class);

    $app->group('', function (RouteCollectorProxy $protected) use ($app): void {
        //* ROUTE: GET /
        $protected->get('/', [AboutController::class, 'handleAboutWebService']);
        $protected->get('/exhibits', [ExhibitController::class, 'handleGetExhibits']);


        $protected->get('/exhibits/objects', [ExhibitObjectController::class, 'handleGetExhibitObjects']);
        $protected->get('/exhibits/location/{location_id}', [ExhibitController::class, 'handleGetByLocationId']);


        $protected->get('/exhibits/objects/{exhibit_object_id}', [ExhibitObjectController::class, 'handleGetByExhibitObjectId']);
        $protected->get('/exhibits/{exhibit_id}/objects', [ExhibitObjectController::class, 'handleGetByExhibitId']);

        $protected->get('/artists', [ArtistController::class, 'handleGetArtists']);
        $protected->get('/artists/{artist_id}', [ArtistController::class, 'handleGetArtistById']);

        $protected->get('/exhibits/{exhibit_id}', [ExhibitController::class, 'handleGetByExhibitId']);

        //* ROUTE: POST /exhibits
        $protected->post('/exhibits', [ExhibitController::class, 'handleCreateExhibit']);

        //*Route: PUT /exhibits
        $protected->put('/exhibits/{exhibit_id}', [ExhibitController::class, 'handleUpdateExhibit']);

        //*Route: Delete/exhibits
        $protected->delete('/exhibits/{exhibit_id}', [ExhibitController::class, 'handleDeleteExhibit']);

        //* ROUTE: POST /artists
        $protected->post('/artists', [ArtistController::class, 'handleCreateArtist']);
        $artifacts = $protected->group('/artifacts', function (RouteCollectorProxy $group) {
            $group->get('', [ArtController::class, 'handleGetArtifacts']);
            $group->post('', [ArtController::class, 'handleCreateArt']);
            $group->post('/mass-estimate', [ArtController::class, 'handleEstimateArtifactMass']);
            $group->put('/{artifact_id}', [ArtController::class, 'handleUpdateArtifact']);
            $group->delete('/{artifact_id}', [ArtController::class, 'handleDeleteArtifact']);
            $group->get('/{artifact_id}', [ArtController::class, 'handleGetArtifactById']);
            $group->get('/{artifact_id}/enrichment', [ArtController::class, 'handleGetArtifactEnrichment']);
        });
        $protected->put('/artists/{artist_id}', [ArtistController::class, 'handleUpdateArtist']);
        $protected->delete('/artists/{artist_id}', [ArtistController::class, 'handleDeleteArtist']);

        $artifacts->add(ArtifactAcceptMiddleware::class);
        $artifact_errors = new ErrorMiddleware(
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
        //$protected->get('/players', [PlayersController::class, 'handleGetPlayers']);

        //* ROUTE: GET /ping
        $protected->get('/ping', function (Request $request, Response $response, $args) {

            $payload = [
                "greetings" => "Reporting! Hello there!",
                "now" => DateTimeHelper::now(DateTimeHelper::Y_M_D_H_M),
            ];
            $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR));
            return $response;
        });

        // Example route to test error handling.
        $protected->get('/error', function (Request $request, Response $response, $args) {
            throw new \Slim\Exception\HttpNotFoundException($request, "Something went wrong");
        });

        //* ROUTE: GET /phpinfo -> Display PHP configuration (useful for Docker)
        //* Docker URL: http://localhost:8080/phpinfo
        $protected->get('/phpinfo', function (Request $request, Response $response, $args) {
            ob_start();
            phpinfo();
            $info = ob_get_clean();
            $response->getBody()->write($info);
            return $response->withHeader('Content-Type', 'text/html');
        });

        //* ROUTE:POST /cultures
        $protected->post("/cultures", [CultureController::class, "handleCreateCulture"]);

        //* ROUTE: PUT /cultures/{culture_id}
        $protected->put("/cultures/{culture_id}", [CultureController::class, "handleUpdateCulture"]);

        //* ROUTE: DELETE /cultures/{culture_id}
        $protected->delete("/cultures/{culture_id}", [CultureController::class, "handleDeleteCulture"]);

        //* ROUTE: GET /cultures/{culture_id}/
        $protected->get('/cultures', [CultureController::class, 'handleGetCultures']);
        $protected->get('/cultures/{culture_id}', [CultureController::class, 'handleGetCultureById']);
        $protected->get('/cultures/{culture_id}/anthropology', [CultureController::class, 'handleGetCultureAnthropology']);
        $protected->get('/cultures/{culture_id}/timeline', [CultureController::class, 'handleGetCultureTimeline']);
    })
        ->add($route_errors)
        ->add(RateLimitMiddleware::class)
        ->add(AuthMiddleware::class);
};
