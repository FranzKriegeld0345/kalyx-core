<?php

declare(strict_types=1);

namespace Kalyx\Core\Http\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Gives every request an id (request attribute `request_id`, response header X-Request-Id),
 * so one error can be followed through the logs.
 */
final class RequestId implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $id = bin2hex(random_bytes(8));

        return $handler->handle($request->withAttribute('request_id', $id))->withHeader('X-Request-Id', $id);
    }
}
