<?php

namespace App\Services\AI;

use RuntimeException;

class GeminiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $httpStatus = 502,
        public readonly string $errorCode = 'provider_error',
    ) {
        parent::__construct($message);
    }
}
