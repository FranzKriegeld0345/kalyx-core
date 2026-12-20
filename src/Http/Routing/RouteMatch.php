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
}
