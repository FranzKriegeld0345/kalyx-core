<?php

declare(strict_types=1);

namespace Kalyx\Core\Http\Routing;

use Kalyx\Core\Http\Exception\MethodNotAllowed;
use Kalyx\Core\Http\Exception\NotFound;
use Kalyx\Core\Http\Routing\Attribute\Prefix;
use Kalyx\Core\Http\Routing\Attribute\UsesMiddleware;
use Kalyx\Core\Http\Routing\Attribute\Route;
use Kalyx\Core\Support\Source;
use Psr\Http\Server\MiddlewareInterface;

/**
 * The route table.
 *
 * Routes are added in a route file (`paths/web.php`) with get()/post()/…, grouped with
 * group(), or read from #[Get]/#[Post]/… attributes with handlers(). A handler is always a
 * [class, method] pair, never a closure, so the table can be cached and introspected.
 */
final class Router
{
    /** @var list<RouteDefinition> */
    private array $routes = [];

    /** @var array<string, RouteDefinition> */
    private array $named = [];

    private string $prefix = '';

    private string $namePrefix = '';

    /** @var list<class-string<MiddlewareInterface>> */
    private array $middleware = [];

    /**
     * @param array{class-string, string}|class-string $handler
     * @param list<class-string<MiddlewareInterface>> $middleware
     */
    public function get(string $path, array|string $handler, ?string $name = null, array $middleware = []): RouteDefinition
    {
        return $this->add(['GET'], $path, $handler, $name, $middleware);
    }

    /**
     * @param array{class-string, string}|class-string $handler
     * @param list<class-string<MiddlewareInterface>> $middleware
     */
    public function post(string $path, array|string $handler, ?string $name = null, array $middleware = []): RouteDefinition
    {
        return $this->add(['POST'], $path, $handler, $name, $middleware);
    }

    /**
     * @param array{class-string, string}|class-string $handler
     * @param list<class-string<MiddlewareInterface>> $middleware
     */
    public function put(string $path, array|string $handler, ?string $name = null, array $middleware = []): RouteDefinition
    {
        return $this->add(['PUT'], $path, $handler, $name, $middleware);
    }

    /**
     * @param array{class-string, string}|class-string $handler
     * @param list<class-string<MiddlewareInterface>> $middleware
     */
    public function patch(string $path, array|string $handler, ?string $name = null, array $middleware = []): RouteDefinition
    {
        return $this->add(['PATCH'], $path, $handler, $name, $middleware);
    }

    /**
     * @param array{class-string, string}|class-string $handler
     * @param list<class-string<MiddlewareInterface>> $middleware
     */
    public function delete(string $path, array|string $handler, ?string $name = null, array $middleware = []): RouteDefinition
    {
        return $this->add(['DELETE'], $path, $handler, $name, $middleware);
    }

    /**
     * @param list<string> $methods
     * @param array{class-string, string}|class-string $handler A [class, method] pair, or an invokable class.
     * @param list<class-string<MiddlewareInterface>> $middleware
     */
    public function add(array $methods, string $path, array|string $handler, ?string $name = null, array $middleware = []): RouteDefinition
    {
        [$class, $action] = is_string($handler) ? [$handler, '__invoke'] : $handler;

        if (!method_exists($class, $action)) {
            throw new \InvalidArgumentException(sprintf('Route "%s": %s::%s() does not exist.', $path, $class, $action));
        }

        return $this->register(new RouteDefinition(
            array_values(array_unique(array_map(strtoupper(...), $methods))),
            $this->join($this->prefix, $path),
            $class,
            $action,
            $name === null ? null : $this->namePrefix . $name,
            [...$this->middleware, ...self::fromAttributes($class, $action), ...$middleware],
            RoutePattern::compile($this->join($this->prefix, $path)),
            Source::capture(),
        ));
    }

    /**
     * Routes that share a path prefix, a name prefix and middleware.
     *
     * @param \Closure(Router): void $routes
     * @param list<class-string<MiddlewareInterface>> $middleware
     */
    public function group(string $prefix, \Closure $routes, string $name = '', array $middleware = []): void
    {
        $saved = [$this->prefix, $this->namePrefix, $this->middleware];

        $this->prefix = $this->join($this->prefix, $prefix);
        $this->namePrefix .= $name;
        $this->middleware = [...$this->middleware, ...$middleware];

        try {
            $routes($this);
        } finally {
            [$this->prefix, $this->namePrefix, $this->middleware] = $saved;
        }
    }

    /**
     * Read #[Get], #[Post], … attributes from handler classes.
     *
     * @param class-string ...$classes
     */
    public function handlers(string ...$classes): void
    {
        foreach ($classes as $class) {
            $reflection = new \ReflectionClass($class);
            $prefix = ($reflection->getAttributes(Prefix::class)[0] ?? null)?->newInstance() ?? new Prefix();

            foreach ($reflection->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                foreach ($method->getAttributes(Route::class, \ReflectionAttribute::IS_INSTANCEOF) as $attribute) {
                    $route = $attribute->newInstance();
                    $path = $this->join($this->join($this->prefix, $prefix->path), $route->path);

                    $this->register(new RouteDefinition(
                        $route->methods,
                        $path,
                        $class,
                        $method->getName(),
                        $route->name === null ? null : $this->namePrefix . $prefix->name . $route->name,
                        [
                            ...$this->middleware,
                            ...$prefix->middleware,
                            ...self::fromAttributes($class, $method->getName()),
                            ...$route->middleware,
                        ],
                        RoutePattern::compile($path),
                        Source::ofMethod($method),
                    ));
                }
            }
        }
    }

    /**
     * Middleware asked for by attributes on the handler class and method, class first.
     *
     * @param class-string $class
     * @return list<class-string<MiddlewareInterface>>
     */
    private static function fromAttributes(string $class, string $action): array
    {
        $middleware = [];

        foreach ([new \ReflectionClass($class), new \ReflectionMethod($class, $action)] as $target) {
            foreach ($target->getAttributes(UsesMiddleware::class, \ReflectionAttribute::IS_INSTANCEOF) as $attribute) {
                $middleware[] = $attribute->newInstance()::middleware();
            }
        }

        // Two #[RateLimit] on one method are read by the same middleware.
        return array_values(array_unique($middleware));
    }

    /**
     * Find the route for a request.
     *
     * @throws NotFound when no route has this path
     * @throws MethodNotAllowed when routes have this path, but not for this method
     */
    public function match(string $method, string $path): RouteMatch
    {
        $method = strtoupper($method);
        $path = '/' . trim($path, '/');
        $allowed = [];

        foreach ($this->routes as $route) {
            $parameters = $route->pattern->match($path);

            if ($parameters === null) {
                continue;
            }

            if ($route->allows($method)) {
                return new RouteMatch($route, $parameters);
            }

            $allowed = [...$allowed, ...$route->methods];
        }

        if ($allowed !== []) {
            throw new MethodNotAllowed(array_values(array_unique($allowed)));
        }

        throw new NotFound();
    }

    public function named(string $name): RouteDefinition
    {
        return $this->named[$name] ?? throw new \InvalidArgumentException(sprintf('There is no route named "%s".', $name));
    }

    /**
     * @return list<RouteDefinition>
     */
    public function routes(): array
    {
        return $this->routes;
    }

    /** PHP source for the route cache file. */
    public function export(): string
    {
        $data = array_map(static fn (RouteDefinition $route): array => $route->toArray(), $this->routes);

        return "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($data, true) . ";\n";
    }

    public static function fromCache(string $file): self
    {
        $data = require $file;

        if (!is_array($data)) {
            throw new \UnexpectedValueException(sprintf('The route cache %s is corrupt. Run kalyx route:cache again.', $file));
        }

        $router = new self();

        foreach ($data as $route) {
            /** @var array{methods: list<string>, path: string, handler: class-string, action: string, name: ?string, middleware: list<class-string<MiddlewareInterface>>, source: array{file: string, line: int}|null} $route */
            $router->register(RouteDefinition::fromArray($route));
        }

        return $router;
    }

    private function register(RouteDefinition $route): RouteDefinition
    {
        if ($route->name !== null) {
            if (isset($this->named[$route->name])) {
                throw new \LogicException(sprintf('The route name "%s" is used twice.', $route->name));
            }

            $this->named[$route->name] = $route;
        }

        $this->routes[] = $route;

        return $route;
    }

    private function join(string $prefix, string $path): string
    {
        $joined = trim(trim($prefix, '/') . '/' . trim($path, '/'), '/');

        return '/' . $joined;
    }
}
