<?php

declare(strict_types=1);

namespace Kalyx\Core\Http\Exception;

/**
 * An exception that maps directly to an HTTP status. Throw it anywhere in a handler;
 * the error middleware turns it into the right response.
 */
class HttpException extends \RuntimeException
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        public readonly int $status,
        string $message = '',
        public readonly array $headers = [],
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
