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
use Slim\Exception\HttpForbiddenException;
use Slim\Exception\HttpUnauthorizedException;
use Slim\Routing\RouteContext;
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
        $routeName = RouteContext::fromRequest($request)->getRoute()?->getName();

        if (in_array($routeName, ['auth.login', 'auth.register'], true)) {
            return $handler->handle($request);
        }

        $jwtSettings = $this->appSettings->get('jwt');
        $authorization = trim($request->getHeaderLine('Authorization'));

        if ($authorization === '') {
            throw new HttpUnauthorizedException($request, 'Token required');
        }

        if (!preg_match('/^Bearer\s+(\S+)$/i', $authorization, $matches)) {
            throw new HttpUnauthorizedException($request, 'Invalid token format');
        }

        try {
            $decoded = JWT::decode(
                $matches[1],
                new Key($jwtSettings['secret'], $jwtSettings['algorithm'])
            );
        } catch (ExpiredException $exception) {
            throw new HttpUnauthorizedException($request, 'Token has expired');
        } catch (SignatureInvalidException $exception) {
            throw new HttpUnauthorizedException($request, 'Invalid token signature');
        } catch (BeforeValidException $exception) {
            throw new HttpUnauthorizedException($request, 'Token is not valid yet');
        } catch (UnexpectedValueException | DomainException $exception) {
            throw new HttpUnauthorizedException($request, 'Invalid token');
        }

        if (!is_int($decoded->user_id ?? null) || $decoded->user_id < 1 || !is_string($decoded->email ?? null) || !is_int($decoded->iat ?? null) || !is_int($decoded->exp ?? null) || !in_array($decoded->role ?? null, ['admin', 'general'], true)) {
            throw new HttpUnauthorizedException($request, 'Invalid token claims');
        }

        if ($decoded->role === 'general' && $request->getMethod() !== 'GET') {
            throw new HttpForbiddenException($request, 'General accounts can only make GET requests.');
        }

        $request = $request->withAttribute('token_user_id', $decoded->user_id);
        $request = $request->withAttribute('token_email', $decoded->email);
        $request = $request->withAttribute('token_role', $decoded->role);

        return $handler->handle($request);
    }
}
