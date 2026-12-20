<?php

declare(strict_types=1);

namespace Kalyx\Core\Http\Exception;

final class Unauthorized extends HttpException
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(string $message = 'Unauthorized', array $headers = [], ?\Throwable $previous = null)
    {
        parent::__construct(401, $message, $headers, $previous);
    }
}
