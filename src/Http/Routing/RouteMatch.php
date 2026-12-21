<?php

declare(strict_types=1);

namespace Kalyx\Core\Http\Routing;

/**
 * The route that matched a request and its parameter values.
 * Available to middleware as the request attribute `RouteMatch::class`.
 */
final readonly class RouteMatch
{
    /**
     * @param array<string, string> $parameters
     */
    public function __construct(
        public RouteDefinition $route,
        public array $parameters,
    ) {
    }

    /**
     * The attributes of one kind on the matched handler: the class's first, then the method's.
     *
     * @template T of object
     * @param class-string<T> $attribute
     * @return list<T>
     */
    public function attributes(string $attribute): array
    {
        $found = [];

        foreach ([new \ReflectionClass($this->route->handler), new \ReflectionMethod($this->route->handler, $this->route->action)] as $target) {
            foreach ($target->getAttributes($attribute, \ReflectionAttribute::IS_INSTANCEOF) as $reflection) {
                $found[] = $reflection->newInstance();
            }
        }

        return $found;
    }
}
