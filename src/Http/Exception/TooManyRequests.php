<?php

declare(strict_types=1);

namespace Kalyx\Core\Http\Exception;

final class TooManyRequests extends HttpException
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(string $message = 'Too Many Requests', array $headers = [], ?\Throwable $previous = null)
    {
        parent::__construct(429, $message, $headers, $previous);
    }
}
