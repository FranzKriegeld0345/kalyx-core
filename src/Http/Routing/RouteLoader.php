<?php

declare(strict_types=1);

namespace Kalyx\Core\Http\Routing;

use Kalyx\Core\Container\Container;

/**
 * Builds the route table from a route file (paths/web.php). Used by the web kernel and by
 * `kalyx route:cache`, so both always see the same routes.
 */
final readonly class RouteLoader
{
    public function __construct(private Container $container)
    {
    }

    /** The route table from the file, ignoring any cache. A missing file gives an empty table. */
    public function fromFile(string $file): Router
    {
        $router = new Router();

        if (!is_file($file)) {
            return $router;
        }

        $routes = (static fn (string $file): mixed => require $file)($file);

        if (!$routes instanceof \Closure) {
            throw new \UnexpectedValueException(sprintf('%s must return a closure: static function (Router $routes): void.', $file));
        }

        $this->container->call($routes, '__invoke', [], [Router::class => $router]);

        return $router;
    }
}
