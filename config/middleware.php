<?php

declare(strict_types=1);

use App\Exceptions\RateLimitExceededException;
use App\Middleware\AuthMiddleware;
use App\Middleware\RateLimitMiddleware;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\App;

return function (App $app) {
    $app->addBodyParsingMiddleware();
    $route_errors = $app->addErrorMiddleware(true, true, true);
    $route_errors->getDefaultErrorHandler()->forceContentType(APP_MEDIA_TYPE_JSON);

    $app->add(RateLimitMiddleware::class);
    $app->add(AuthMiddleware::class);
    $app->addRoutingMiddleware();

    $errorMiddleware = $app->addErrorMiddleware(true, true, true);
    $error_handler = $errorMiddleware->getDefaultErrorHandler();
    $error_handler->forceContentType(APP_MEDIA_TYPE_JSON);
    $errorMiddleware->setErrorHandler(
        RateLimitExceededException::class,
        function (ServerRequestInterface $request, RateLimitExceededException $exception) use ($app): ResponseInterface {
            $response = $app->getResponseFactory()->createResponse(429)
                ->withHeader('Content-Type', APP_MEDIA_TYPE_JSON);
            $response->getBody()->write(json_encode(['code' => 429, 'message' => $exception->getMessage()]));
            foreach ($exception->headers as $name => $value) {
                $response = $response->withHeader($name, $value);
            }
            return $response;
        }
    );
};
