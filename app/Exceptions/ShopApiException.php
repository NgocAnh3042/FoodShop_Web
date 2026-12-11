<?php

namespace App\Exceptions;

use RuntimeException;

class ShopApiException extends RuntimeException
{
    /**
     * Ngoại lệ đại diện cho lỗi trả về từ Spring Boot REST API.
     */
    public function __construct(
        public readonly int $status,
        public readonly string $apiMessage,
        public readonly ?array $body = null,
    ) {
        parent::__construct($apiMessage, $status);
    }

    public function isUnauthorized(): bool
    {
        return $this->status === 401;
    }

    public function isForbidden(): bool
    {
        return $this->status === 403;
    }

    public function isNotFound(): bool
    {
        return $this->status === 404;
    }

    public function isUnprocessable(): bool
    {
        return $this->status === 422;
    }

    public function isServerError(): bool
    {
        return $this->status >= 500;
    }
}
