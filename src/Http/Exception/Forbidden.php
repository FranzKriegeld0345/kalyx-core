<?php

declare(strict_types=1);

namespace Kalyx\Core\Http\Exception;

final class Forbidden extends HttpException
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(string $message = 'Forbidden', array $headers = [], ?\Throwable $previous = null)
    {
        parent::__construct(403, $message, $headers, $previous);
    }
}
