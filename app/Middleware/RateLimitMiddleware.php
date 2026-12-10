<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Domain\Models\RateLimitModel;
use App\Exceptions\RateLimitExceededException;
use App\Helpers\Core\AppSettings;
use App\Helpers\LogHelper;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Routing\RouteContext;

class RateLimitMiddleware implements MiddlewareInterface
{
    private array $limits;

    public function __construct(AppSettings $settings, private RateLimitModel $model)
    {
        $this->limits = $settings->get('rate_limit');
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $route = RouteContext::fromRequest($request)->getRoute();
        if ($route === null) {
            return $handler->handle($request);
        }

        $user_id = $request->getAttribute('token_user_id');
        if ($user_id === null) {
            $ip = $request->getServerParams()['REMOTE_ADDR'] ?? 'unknown';
            $key = 'ip:' . $ip . ':' . basename($route->getPattern());
            $limit = $this->limits['public'];
        } else {
            $key = 'user:' . $user_id;
            $limit = $this->limits[$request->getAttribute('token_role') === 'admin' ? 'admin' : 'general'];
        }

        $seconds = $this->limits['window_seconds'];
        $start = intdiv(time(), $seconds) * $seconds;
        $reset = $start + $seconds;
        $this->model->deleteExpired($start);
        $count = $this->model->increment($key, $start);
        $headers = [
            'X-RateLimit-Limit' => (string) $limit,
            'X-RateLimit-Remaining' => (string) max(0, $limit - $count),
            'X-RateLimit-Reset' => (string) $reset,
        ];

        if ($count > $limit) {
            $headers['Retry-After'] = (string) max(0, $reset - time());
            LogHelper::makeAccessLogger()->warning('Rate limit exceeded', [
                'method' => $request->getMethod(),
                'path' => $request->getUri()->getPath(),
                'limit_key' => $key,
                'limit' => $limit,
            ]);
            throw new RateLimitExceededException($request, $headers);
        }

        $response = $handler->handle($request);
        foreach ($headers as $name => $value) {
            $response = $response->withHeader($name, $value);
        }
        return $response;
    }
}
