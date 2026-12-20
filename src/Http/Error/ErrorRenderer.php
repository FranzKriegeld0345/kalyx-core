<?php

declare(strict_types=1);

namespace Kalyx\Core\Http\Error;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Builds the response for an error. kalyx-view replaces the default with template pages.
 */
interface ErrorRenderer
{
    public function render(ServerRequestInterface $request, \Throwable $error, int $status, bool $debug): ResponseInterface;
}
