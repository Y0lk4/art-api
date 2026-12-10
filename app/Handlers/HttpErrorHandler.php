<?php

namespace App\Handlers;

use Psr\Http\Message\ResponseInterface;
use Slim\Exception\HttpException;
use Slim\Handlers\ErrorHandler;
use Monolog\Logger;
use Monolog\Level;
use Monolog\Handler\StreamHandler;
use Monolog\Formatter\LineFormatter;


class HttpErrorHandler extends ErrorHandler
{
    protected function logErrorDetails(int $statusCode): void
    {
        $exception = $this->exception;
        $request = $this->request;

        //create an error logger
        $logger = new Logger('error');
        $handler = new StreamHandler(APP_BASE_PATH . '/var/logs/error.log', Level::Warning);
        $handler->setFormatter(new LineFormatter(
            "[%datetime%] %channel%.%level_name%: %message% %context%\n",
            "Y-m-d H:i:s"
        ));

        $logger->pushHandler($handler);
        $logger->setTimezone(new \DateTimeZone('America/Toronto'));

        $data = [
            'method' => $request->getMethod(),
            'uri' => (string) $request->getUri(),
            'ip' => $request->getServerParams()['REMOTE_ADDR'] ?? 'unknown',
            'status' => $statusCode,
            'type' => get_class($exception)
        ];

        if ($statusCode >= 500) {
            $data['file']  = $exception->getFile() . ':' . $exception->getLine(); // get which file for the error
            $data['trace'] = $exception->getTraceAsString(); // what call or method cause the error
            $logger->error($exception->getMessage(), $data);
        } else {
            $logger->warning($exception->getMessage(), $data);
        }
    }
    protected function respond(): ResponseInterface
    {
        $exception = $this->exception;

        if ($exception instanceof HttpException) {
            $statusCode = $exception->getCode();
            $description = $exception->getDescription();
        } elseif ($exception instanceof \InvalidArgumentException) {
            $statusCode = 400;
            $description = 'Bad Request';
        } else {
            $statusCode = 500;
            $description = 'Internal Server Error';
        }
        $data = [
            'code' => $statusCode,
            'type' => $this->getClassName($exception),
            //checks if the status code is 500 or above and changes the message depending on if so or not
            'message' => $statusCode >= 500 ? 'Internal server error.' : $exception->getMessage(),
            'description' => $description
        ];

        $this->logErrorDetails($statusCode);

        return $this->getErrorResponse($data, $statusCode);
    }
    private function getClassName($object)
    {
        $path = explode('\\', get_class($object));
        return array_pop($path);
    }

    private function getErrorResponse($data, $statusCode = 400): ResponseInterface
    {
        $response = $this->responseFactory->createResponse($statusCode)->withHeader('Content-type', 'application/json');


        $payload = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);

        $response->getBody()->write($payload);
        return $response;
    }
}
