<?php

declare(strict_types=1);

namespace Kalyx\Core\Http;

use Kalyx\Core\Container\Container;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Turns a request into a response: global middleware first, then the route.
 */
final readonly class HttpKernel implements RequestHandlerInterface
{
    /**
     * @param list<MiddlewareInterface|class-string<MiddlewareInterface>> $middleware Global middleware, outermost first.
     */
    public function __construct(
        private Container $container,
        private RouteHandler $routes,
        private array $middleware = [],
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return new Pipeline($this->container, $this->middleware, $this->routes)->handle($request);
    }

    /**
     * The same kernel with more global middleware, run after the existing ones (closest to
     * the route). For service providers, through Container::extend(). A class that is
     * already in the list keeps its place.
     *
     * @param class-string<MiddlewareInterface> ...$middleware
     */
    public function withMiddleware(string ...$middleware): self
    {
        $new = array_filter($middleware, fn (string $class): bool => !in_array($class, $this->middleware, true));

        return new self($this->container, $this->routes, [...$this->middleware, ...array_values($new)]);
    }

    /**
     * @return list<MiddlewareInterface|class-string<MiddlewareInterface>>
     */
    public function middleware(): array
    {
        return $this->middleware;
    }
}
