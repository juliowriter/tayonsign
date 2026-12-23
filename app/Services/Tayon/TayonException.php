<?php

namespace App\Services\Tayon;

use RuntimeException;

class TayonException extends RuntimeException
{
    public function __construct(string $message, public readonly string $kind = 'error', public readonly int $retryAfter = 0)
    {
        parent::__construct($message);
    }

    public function isAuth(): bool
    {
        return $this->kind === 'auth';
    }

    public function isRateLimited(): bool
    {
        return $this->kind === 'rate_limit';
    }
}
