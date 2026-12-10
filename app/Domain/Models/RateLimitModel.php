<?php

declare(strict_types=1);

namespace App\Domain\Models;

class RateLimitModel extends BaseModel
{
    public function increment(string $limit_key, int $window_start): int
    {
        // LAST_INSERT_ID(expr) saves this request's count on this connection.
        $this->count(
            'INSERT INTO ws_rate_limits (limit_key, window_start, request_count)
             VALUES (:limit_key, :window_start, LAST_INSERT_ID(1))
             ON DUPLICATE KEY UPDATE request_count = LAST_INSERT_ID(request_count + 1)',
            ['limit_key' => $limit_key, 'window_start' => $window_start]
        );

        return (int) $this->fetchSingle('SELECT LAST_INSERT_ID()', [], \PDO::FETCH_NUM)[0];
    }

    public function deleteExpired(int $window_start): void
    {
        $this->count(
            'DELETE FROM ws_rate_limits WHERE window_start < :window_start',
            ['window_start' => $window_start]
        );
    }
}
