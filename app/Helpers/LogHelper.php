<?php

declare(strict_types=1);

namespace App\Helpers;

use Monolog\Formatter\LineFormatter;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Monolog\Logger;
use Monolog\Level;
use Monolog\Handler\StreamHandler;

class LogHelper
{
    public static function logAccess(Request $request, Response $response): Response
    {
        $logger = new Logger('access');
        $handler = (new StreamHandler(APP_BASE_PATH . '/var/logs/access.log', Level::Info));
        $logger->setTimezone(new \DateTimeZone('America/Toronto'));
        $dateFormat = "Y-m-d H:i:s";
        $output = "[%datetime%] %channel%.%level_name%: %message% %context%\n";
        $formatter = new LineFormatter($output, $dateFormat);
        $handler->setFormatter($formatter);
        $logger->pushHandler($handler);
        $method = $request->getMethod();
        $uri = $request->getUri()->__toString();
        $ip = $_SERVER['REMOTE_ADDR'];
        $params = $request->getQueryParams();

        $data = array(
            'method' => $method,
            'uri' => $uri,
            'ip' => $ip,
            'params' => $params
        );
        $logger->info('data', $data);

        return $response;
    }

    public static function logError(Request $request, Response $response): Response
    {
        $logger = new Logger('error');
        $handler = (new StreamHandler(APP_BASE_PATH . '/var/logs/error.log', Level::Error));
        $logger->setTimezone(new \DateTimeZone('America/Toronto'));
        $dateFormat = "Y-m-d H:i:s";
        $output = "[%datetime%] %channel%.%level_name%: %message% %context%\n";
        $formatter = new LineFormatter($output, $dateFormat);
        $handler->setFormatter($formatter);
        $logger->pushHandler($handler);
        $method = $request->getMethod();
        $uri = $request->getUri()->__toString();
        $ip = $_SERVER['REMOTE_ADDR'];
        $params = $request->getQueryParams();

        $data = array(
            'method' => $method,
            'uri' => $uri,
            'ip' => $ip,
            'params' => $params
        );
        $logger->error('data', $data);

        return $response;
    }
}
