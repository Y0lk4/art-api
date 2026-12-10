<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Domain\Services\AuthService;
use App\Helpers\Core\AppSettings;
use Firebase\JWT\JWT;
use PDOException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use RuntimeException;
use ValueError;

class AuthController extends BaseController
{
    public function __construct(
        private AppSettings $appSettings,
        private AuthService $authService
    ) {
    }

    public function handleLogin(Request $request, Response $response): Response
    {
        $data = json_decode((string) $request->getBody(), true);
        $login = $data['email'] ?? $data['username'] ?? null;
        $password = $data['password'] ?? null;

        if (!is_string($login) || trim($login) === '' || !is_string($password) || $password === '') {
            return $this->renderJson(
                $response,
                [
                    'status' => 'error',
                    'code' => 400,
                    'message' => 'A username or email and a password are required.'
                ],
                400
            );
        }

        $user = $this->authService->authenticate(trim($login), $password, isset($data['email']));

        if ($user === null) {
            return $this->renderJson(
                $response,
                [
                    'status' => 'error',
                    'code' => 401,
                    'message' => 'Invalid email or password.'
                ],
                401
            );
        }

        $jwtSettings = $this->appSettings->get('jwt');
        $issuedAt = time();

        $token = JWT::encode(
            [
                'iat' => $issuedAt,
                'exp' => $issuedAt + $jwtSettings['expiry'],
                'sub' => $user['user_id'],
                'user_id' => $user['user_id'],
                'email' => $user['email'],
                'role' => $user['role'],
            ],
            $jwtSettings['secret'],
            $jwtSettings['algorithm']
        );

        return $this->renderJson(
            $response->withHeader('Cache-Control', 'no-store'),
            [
                'status' => 'success',
                'code' => 200,
                'jwt' => $token
            ]
        );
    }

    public function handleRegister(Request $request, Response $response): Response
    {
        $data = json_decode((string) $request->getBody(), true);
        $username = $data['username'] ?? null;
        $email = $data['email'] ?? null;
        $password = $data['password'] ?? null;
        $role = $data['role'] ?? 'general';

        $username = is_string($username) ? trim($username) : '';
        $email = is_string($email) ? trim($email) : '';

        if ($username === '' || mb_strlen($username) > 50 || strlen($email) > 150 || filter_var($email, FILTER_VALIDATE_EMAIL) === false || !is_string($password) || strlen($password) < 4 || strlen($password) > 30) {
            return $this->renderJson(
                $response,
                [
                    'status' => 'error',
                    'code' => 400,
                    'message' => 'Provide a username up to 50 characters, a valid email up to 150 characters, and a password of 4 to 30 bytes.'
                ],
                400
            );
        }

        if (!in_array($role, ['general', 'admin'], true)) {
            return $this->renderJson(
                $response,
                ['status' => 'error', 'code' => 400, 'message' => 'Role must be general or admin.'],
                400
            );
        }

        if ($role === 'admin') {
            return $this->renderJson(
                $response,
                ['status' => 'error', 'code' => 403, 'message' => 'Admin accounts are provisioned by a database administrator.'],
                403
            );
        }

        try {
            $userId = $this->authService->register($username, $email, $password);
        } catch (ValueError) {
            return $this->renderJson(
                $response,
                [
                    'status' => 'error',
                    'code' => 400,
                    'message' => 'Password could not be hashed.'
                ],
                400
            );
        } catch (RuntimeException $exception) {
            $cause = $exception->getPrevious();

            if (!$cause instanceof PDOException || (int) ($cause->errorInfo[1] ?? 0) !== 1062) {
                throw $exception;
            }

            return $this->renderJson(
                $response,
                [
                    'status' => 'error',
                    'code' => 409,
                    'message' => 'Username or email is already in use.'
                ],
                409
            );
        }

        return $this->renderJson(
            $response,
            [
                'status' => 'success',
                'code' => 201,
                'message' => 'User registered successfully.',
                'user_id' => $userId
            ],
            201
        );
    }
}
