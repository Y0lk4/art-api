<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\Core\AppSettings;
use DomainException;
use Firebase\JWT\BeforeValidException;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\SignatureInvalidException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;
use Slim\Exception\HttpUnauthorizedException;
use UnexpectedValueException;

class AuthMiddleware implements MiddlewareInterface
{
    private AppSettings $appSettings;

    public function __construct(AppSettings $appSettings)
    {
        $this->appSettings = $appSettings;
    }

    public function process(Request $request, RequestHandler $handler): ResponseInterface
    {
        $jwtSettings = $this->appSettings->get('jwt');
        $authorization = trim($request->getHeaderLine('Authorization'));

        if ($authorization === '') {
            throw new HttpUnauthorizedException($request, 'Token required');
        }

        if (!preg_match('/^Bearer\s+(\S+)$/i', $authorization, $matches)) {
            throw new HttpUnauthorizedException($request, 'Invalid token format');
        }

        try {
            $decoded = JWT::decode($matches[1], new Key($jwtSettings['secret'], $jwtSettings['algorithm']));
        } catch (ExpiredException $exception) {
            throw new HttpUnauthorizedException($request, 'Token has expired');
        } catch (SignatureInvalidException $exception) {
            throw new HttpUnauthorizedException($request, 'Invalid token signature');
        } catch (BeforeValidException $exception) {
            throw new HttpUnauthorizedException($request, 'Token is not valid yet');
        } catch (UnexpectedValueException | DomainException $exception) {
            throw new HttpUnauthorizedException($request, 'Invalid token');
        }

        $request = $request->withAttribute('token_user_id', $decoded->sub);
        $request = $request->withAttribute('token_email', $decoded->email);

        return $handler->handle($request);
    }
}