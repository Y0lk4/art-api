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

    public static function makeAccessLogger(): Logger
    {

        return self::createLogger('access', 'access.log', Level::Info);
    }

    public static function makeErrorLogger(): Logger
    {
        return self::createLogger('error', 'error.log', Level::Warning);
    }

    public static function makeDatabaseLogger(): Logger{
        return self::createLogger('database', 'database.log', Level::Debug);
    }

    public static function createLogger(string $channel, string $filename, Level $minLevel): Logger
    {

        //create the handler
        $handler = new StreamHandler(APP_BASE_PATH . '/var/logs/' . $filename, $minLevel);

        $handler->setFormatter(new LineFormatter(
            "[%datetime%] %channel%.%level_name%: %message% %context%\n",
            "Y-m-d H:i:s"
        ));

        $logger = new Logger($channel);
        $logger->pushHandler($handler);
        $logger->setTimezone(new \DateTimeZone('America/Toronto'));

        return $logger;
    }
}
