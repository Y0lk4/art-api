<?php

declare(strict_types=1);

namespace App\Exceptions;

use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpTooManyRequestsException;

class RateLimitExceededException extends HttpTooManyRequestsException
{
    public function __construct(ServerRequestInterface $request, public readonly array $headers)
    {
        parent::__construct($request, 'Rate limit exceeded. Please try again later.');
    }
}
