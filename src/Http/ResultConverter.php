<?php

declare(strict_types=1);

namespace Kalyx\Core\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Turns something a handler returned (e.g. a View from kalyx-view) into a response.
 */
interface ResultConverter
{
    public function supports(mixed $result): bool;

    public function convert(mixed $result, ServerRequestInterface $request): ResponseInterface;
}
