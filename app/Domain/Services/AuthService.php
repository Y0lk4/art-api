<?php

declare(strict_types=1);

namespace App\Domain\Services;

use App\Domain\Models\UserModel;

class AuthService
{
    public function __construct(private UserModel $userModel)
    {
    }

    public function authenticate(string $login, string $password, bool $byEmail): ?array
    {
        if ($login === '' || strlen($password) < 4 || strlen($password) > 30) {
            return null;
        }

        $user = $this->userModel->findByLogin($login, $byEmail);

        if ($user === null || $user['account_status'] !== 'active' || !password_verify($password, $user['password_hash'])) {
            return null;
        }

        return [
            'user_id' => (int) $user['user_id'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
    }

    public function register(string $username, string $email, string $password): int
    {
        return $this->userModel->createUser(
            $username,
            $email,
            password_hash($password, PASSWORD_BCRYPT)
        );
    }
}
