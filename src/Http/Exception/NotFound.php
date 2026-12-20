<?php

declare(strict_types=1);

namespace Kalyx\Core\Http\Exception;

final class NotFound extends HttpException
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(string $message = 'Not Found', array $headers = [], ?\Throwable $previous = null)
    {
        parent::__construct(404, $message, $headers, $previous);
    }
}
