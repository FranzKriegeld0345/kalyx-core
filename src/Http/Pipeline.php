<?php

declare(strict_types=1);

namespace Kalyx\Core\Http;

use Kalyx\Core\Container\Container;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Runs a request through a list of PSR-15 middleware, then hands it to the final handler.
 * Middleware given as class names are built by the container only when reached.
 */
final class Pipeline implements RequestHandlerInterface
{
    private int $index = 0;

    /**
     * @param list<MiddlewareInterface|class-string<MiddlewareInterface>> $middleware
     */
    public function __construct(
        private readonly Container $container,
        private readonly array $middleware,
        private readonly RequestHandlerInterface $final,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $entry = $this->middleware[$this->index] ?? null;

        if ($entry === null) {
            return $this->final->handle($request);
        }

        $next = clone $this;
        $next->index++;

        return $this->resolve($entry)->process($request, $next);
    }

    /**
     * @param MiddlewareInterface|class-string<MiddlewareInterface> $entry
     */
    private function resolve(MiddlewareInterface|string $entry): MiddlewareInterface
    {
        return $entry instanceof MiddlewareInterface ? $entry : $this->container->make($entry);
    }
}
