<?php

declare(strict_types=1);

namespace Kalyx\Core\Http\Exception;

final class BadRequest extends HttpException
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(string $message = 'Bad Request', array $headers = [], ?\Throwable $previous = null)
    {
        parent::__construct(400, $message, $headers, $previous);
    }
}
