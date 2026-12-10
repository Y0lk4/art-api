<?php

namespace App\Controllers;

use App\Helpers\Core\AppSettings;
use Firebase\JWT\JWT;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class AuthController extends BaseController
{
    public function __construct(private AppSettings $appSettings)
    {
    }

    public function handleGenerateToken(Request $request, Response $response): Response
    {
        $jwtSettings = $this->appSettings->get('jwt');

        $secret = $jwtSettings['secret'];
        $algorithm = $jwtSettings['algorithm'];
        $expiry = $jwtSettings['expiry'];

        $issuedAt = time();
        $expirationTime = $issuedAt + $expiry;


        $payload = [
            'iat'   => $issuedAt,
            'exp'   => $expirationTime,
            'sub'   => 1,
            'email' => 'testuser@example.com'
        ];

        $jwt = JWT::encode($payload, $secret, $algorithm);

        $responseData = [
            'status' => 'success',
            'code'   => 200,
            'jwt'    => $jwt
        ];

        $response->getBody()->write(json_encode($responseData));

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus(200);
    }

    public function handleLogin(Request $request, Response $response): Response
    {
        $data = json_decode((string) $request->getBody(), true);

        if (!isset($data['email']) || !isset($data['password'])) {
            return $this->renderJson($response, [
                'status'  => 'error',
                'code'    => 400,
                'message' => 'Email and password are required.'
            ], 400);
        }

        // For demonstration purposes, we use hardcoded credentials.
        // In a real application, you would validate against a database.
        if ($data['email'] === 'testuser@example.com' && $data['password'] === 'password') {
            // Generate JWT token
            $jwtSettings = $this->appSettings->get('jwt');
            $secret = $jwtSettings['secret'];
            $algorithm = $jwtSettings['algorithm'];
            $expiry = $jwtSettings['expiry'];

            $issuedAt = time();
            $expirationTime = $issuedAt + $expiry;

            $payload = [
                'iat'   => $issuedAt,
                'exp'   => $expirationTime,
                'sub'   => 1,
                'email' => $data['email']
            ];

            $jwt = JWT::encode($payload, $secret, $algorithm);

            return $this->renderJson($response, [
                'status' => 'success',
                'code'   => 200,
                'jwt'    => $jwt
            ], 200);
        }

        return $this->renderJson($response, [
            'status'  => 'error',
            'code'    => 401,
            'message' => 'Invalid email or password.'
        ], 401);
    }

    public function handleRegister(Request $request, Response $response): Response
    {
        $data = json_decode((string) $request->getBody(), true);

        if (!isset($data['email']) || !isset($data['password'])) {
            return $this->renderJson($response, [
                'status'  => 'error',
                'code'    => 400,
                'message' => 'Email and password are required.'
            ], 400);
        }

        // In a real application, you would save the user to a database here.
        // For demonstration purposes, we just return a success message.

        return $this->renderJson($response, [
            'status'  => 'success',
            'code'    => 201,
            'message' => 'User registered successfully.'
        ], 201);
    }   
}