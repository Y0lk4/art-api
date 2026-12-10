<?php

declare(strict_types=1);

use App\Middleware\HelloMiddleware;
use App\Middleware\LoggingMiddleware;
use App\Handlers\HttpErrorHandler;
use App\Exceptions\RateLimitExceededException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\App;

return function (App $app) {
    $app->addBodyParsingMiddleware();
    $app->addRoutingMiddleware();

    $app->add(LoggingMiddleware::class);

    //!NOTE: the error handling middleware MUST be added last.
    $errorMiddleware = $app->addErrorMiddleware(true, false, false);
    $errorHandler = new HttpErrorHandler($app->getCallableResolver(), $app->getResponseFactory());
    $errorMiddleware->setDefaultErrorHandler($errorHandler);
    $errorMiddleware->getDefaultErrorHandler()->forceContentType(APP_MEDIA_TYPE_JSON);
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
    //!NOTE: You can add override the default error handler with your custom error handler.
    //* For more details, refer to Slim framework's documentation.
};
