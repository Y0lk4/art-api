<?php

declare(strict_types=1);

use App\Controllers\AboutController;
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
use App\Middleware\RateLimitMiddleware;
use Slim\Routing\RouteCollectorProxy;


return static function (Slim\App $app): void {

    // Public authentication routes.
    $app->post('/login', [AuthController::class, 'handleLogin'])
        ->add(RateLimitMiddleware::class);
    $app->post('/register', [AuthController::class, 'handleRegister'])
        ->add(RateLimitMiddleware::class);

    $app->group('', function (RouteCollectorProxy $protected) use ($app): void {
        // GET/
        $protected->get('/', [AboutController::class, 'handleAboutWebService']);

        $protected->get('/artists', [ArtistController::class, 'handleGetArtists']);
        $protected->get('/artists/{artist_id}', [ArtistController::class, 'handleGetArtistById']);
        $protected->get('/artists/{artist_id}/enrichment', [ArtistController::class, 'handleGetArtistEnrichment']);

        $artifactRoutes[] = $protected->get('/artifacts', [ArtController::class, 'handleGetArtifacts']);
        $artifactRoutes[] = $protected->get('/artifacts/{artifact_id}', [ArtController::class, 'handleGetArtifactById']);
        $artifactRoutes[] = $protected->get('/artifacts/{artifact_id}/enrichment', [ArtController::class, 'handleGetArtifactEnrichment']);

        $protected->get('/exhibits', [ExhibitController::class, 'handleGetExhibits']);
        $protected->get('/exhibits/objects', [ExhibitObjectController::class, 'handleGetExhibitObjects']);
        $protected->get('/exhibits/objects/{exhibit_object_id}', [ExhibitObjectController::class, 'handleGetByExhibitObjectId']);
        $protected->get('/exhibits/location/{location_id}', [ExhibitController::class, 'handleGetByLocationId']);
        $protected->get('/exhibits/{exhibit_id}/objects', [ExhibitObjectController::class, 'handleGetByExhibitId']);
        $protected->get('/exhibits/{exhibit_id}', [ExhibitController::class, 'handleGetByExhibitId']);

        $protected->get('/cultures', [CultureController::class, 'handleGetCultures']);
        $protected->get('/cultures/{culture_id}', [CultureController::class, 'handleGetCultureById']);
        $protected->get('/cultures/{culture_id}/anthropology', [CultureController::class, 'handleGetCultureAnthropology']);
        $protected->get('/cultures/{culture_id}/timeline', [CultureController::class, 'handleGetCultureTimeline']);

        // POST/
        $protected->post('/artists', [ArtistController::class, 'handleCreateArtist']);
        $artifactRoutes[] = $protected->post('/artifacts', [ArtController::class, 'handleCreateArt']);
        $artifactRoutes[] = $protected->post('/artifacts/mass-estimate', [ArtController::class, 'handleEstimateArtifactMass']);
        $protected->post('/exhibits', [ExhibitController::class, 'handleCreateExhibit']);
        $protected->post('/cultures', [CultureController::class, 'handleCreateCulture']);

        // PUT/
        $protected->put('/artists/{artist_id}', [ArtistController::class, 'handleUpdateArtist']);
        $artifactRoutes[] = $protected->put('/artifacts/{artifact_id}', [ArtController::class, 'handleUpdateArtifact']);
        $protected->put('/exhibits/{exhibit_id}', [ExhibitController::class, 'handleUpdateExhibit']);
        $protected->put('/cultures/{culture_id}', [CultureController::class, 'handleUpdateCulture']);

        // DELETE/
        $protected->delete('/artists/{artist_id}', [ArtistController::class, 'handleDeleteArtist']);
        $artifactRoutes[] = $protected->delete('/artifacts/{artifact_id}', [ArtController::class, 'handleDeleteArtifact']);
        $protected->delete('/exhibits/{exhibit_id}', [ExhibitController::class, 'handleDeleteExhibit']);
        $protected->delete('/cultures/{culture_id}', [CultureController::class, 'handleDeleteCulture']);

        // GET/ development routes
        $protected->get('/log-access', [LogHelper::class, 'logAccess']);
        $protected->get('/log-error', [LogHelper::class, 'logError']);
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

        foreach ($artifactRoutes as $route) {
            $route->add(ArtifactAcceptMiddleware::class);
            $route->add($artifact_errors);
        }
    })
        ->add(RateLimitMiddleware::class)
        ->add(AuthMiddleware::class);
};
