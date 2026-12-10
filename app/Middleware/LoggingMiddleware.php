<?php

declare(strict_types=1);

namespace App\Middleware;

use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;
use Monolog\Level;
use Symfony\Component\Clock\MockClock;
use Monolog\Formatter\LineFormatter;


/**
 * Participant in processing a server request and response.
 *
 * An HTTP middleware component participates in processing an HTTP message:
 * by acting on the request, generating the response, or forwarding the
 * request to a subsequent middleware and possibly acting on its response.
 */
class LoggingMiddleware implements MiddlewareInterface
{
    /**
     * Process an incoming server request.
     *
     * Processes an incoming server request in order to produce a response.
     * If unable to produce the response itself, it may delegate to the provided
     * request handler to do so.
     */
    public function process(Request $request, RequestHandler $handler): ResponseInterface
    {
        //TODO: logging shit
        $logger = new Logger('access');
        $stream = new StreamHandler(APP_BASE_PATH . '/var/logs/access.log', Level::Info);

        $httpMethod = $request->getMethod();
        $uri = $request->getUri();
        $ip = $_SERVER['REMOTE_ADDR'];
        $queries = $request->getQueryParams();

        $dateFormat = "Y-m-d H:i:s";

        $output = "[%datetime%] %channel%.%level_name%: %message% %context%\n";

        $formatter = new LineFormatter($output, $dateFormat);

        $stream->setFormatter($formatter);

        $logger->pushHandler($stream);

        $logger->setTimezone(new \DateTimeZone('America/Toronto'));

        $logger->info(
            sprintf(
                "%s %s %s",
                $httpMethod,
                $ip,
                $uri
            ),
            $queries
        );

        // Invoke the next middleware and get response
        $response = $handler->handle($request);


        return $response;
    }
}
