<?php

declare(strict_types=1);

namespace Kalyx\Core\Http\Exception;

final class MethodNotAllowed extends HttpException
{
    /**
     * @param list<string> $allowed
     */
    public function __construct(public readonly array $allowed, string $message = 'Method Not Allowed')
    {
        parent::__construct(405, $message, ['Allow' => implode(', ', $allowed)]);
    }
}
