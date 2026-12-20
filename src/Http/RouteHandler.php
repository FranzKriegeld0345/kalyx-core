<?php

declare(strict_types=1);

namespace Kalyx\Core\Http;

use Kalyx\Core\Container\Container;
use Kalyx\Core\Http\Routing\RouteMatch;
use Kalyx\Core\Http\Routing\Router;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Finds the route, runs the route's own middleware, then calls the handler method.
 *
 * Handler parameters are filled by name from the route parameters, by type from the request
 * and the container, then from defaults.
 */
final readonly class RouteHandler implements RequestHandlerInterface
{
    public function __construct(
        private Container $container,
        private Router $router,
        private ResultConverters $converters,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $match = $this->router->match($request->getMethod(), $request->getUri()->getPath());

        foreach ($match->parameters as $name => $value) {
            $request = $request->withAttribute($name, $value);
        }

        $request = $request->withAttribute(RouteMatch::class, $match);

        $action = new readonly class ($this->container, $this->converters, $match) implements RequestHandlerInterface {
            public function __construct(
                private Container $container,
                private ResultConverters $converters,
                private RouteMatch $match,
            ) {
            }

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $route = $this->match->route;
                $handler = $this->container->make($route->handler);
                $result = $this->container->call(
                    $handler,
                    $route->action,
                    $this->match->parameters,
                    [ServerRequestInterface::class => $request, RouteMatch::class => $this->match],
                );

                return $this->converters->convert($result, $request, $route->handler . '::' . $route->action . '()');
            }
        };

        return new Pipeline($this->container, $match->route->middleware, $action)->handle($request);
    }
}
