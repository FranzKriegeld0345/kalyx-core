<?php

declare(strict_types=1);

namespace Kalyx\Core\Http\Routing;

use Kalyx\Core\Support\Source;
use Psr\Http\Server\MiddlewareInterface;

/**
 * One route: which methods and path lead to which handler method, and through which middleware.
 */
final readonly class RouteDefinition
{
    /**
     * @param list<string> $methods
     * @param class-string $handler
     * @param list<class-string<MiddlewareInterface>> $middleware
     */
    public function __construct(
        public array $methods,
        public string $path,
        public string $handler,
        public string $action,
        public ?string $name,
        public array $middleware,
        public RoutePattern $pattern,
        public ?Source $source,
    ) {
    }

    public function allows(string $method): bool
    {
        return in_array($method, $this->methods, true) || ($method === 'HEAD' && in_array('GET', $this->methods, true));
    }

    /**
     * Plain data for the route cache and for introspection.
     *
     * @return array{methods: list<string>, path: string, handler: class-string, action: string, name: ?string, middleware: list<class-string<MiddlewareInterface>>, source: array{file: string, line: int}|null}
     */
    public function toArray(): array
    {
        return [
            'methods' => $this->methods,
            'path' => $this->path,
            'handler' => $this->handler,
            'action' => $this->action,
            'name' => $this->name,
            'middleware' => $this->middleware,
            'source' => $this->source?->toArray(),
        ];
    }

    /**
     * @param array{methods: list<string>, path: string, handler: class-string, action: string, name: ?string, middleware: list<class-string<MiddlewareInterface>>, source: array{file: string, line: int}|null} $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['methods'],
            $data['path'],
            $data['handler'],
            $data['action'],
            $data['name'],
            $data['middleware'],
            RoutePattern::compile($data['path']),
            Source::fromArray($data['source']),
        );
    }
}
