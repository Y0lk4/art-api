<?php

declare(strict_types=1);

namespace App\Domain\Models;

class UserModel extends BaseModel
{
    public function findByLogin(string $login, bool $byEmail): ?array
    {
        $column = $byEmail ? 'email' : 'username';
        $user = $this->fetchSingle(
            "SELECT ws_user_id AS user_id, email, password_hash, account_status, role
             FROM ws_users WHERE $column = :login",
            ['login' => $login]
        );

        return $user === false ? null : $user;
    }

    public function createUser(string $username, string $email, string $passwordHash): int
    {
        return (int) $this->insert('ws_users', [
            'username' => $username,
            'email' => $email,
            'password_hash' => $passwordHash,
            'role' => 'general',
        ]);
    }
}
