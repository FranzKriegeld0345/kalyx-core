<?php

declare(strict_types=1);

namespace Kalyx\Core\Http\Routing\Attribute;

use Psr\Http\Server\MiddlewareInterface;

/**
 * A shared path prefix, name prefix and middleware for every route of a handler class.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class Prefix
{
    /**
     * @param list<class-string<MiddlewareInterface>> $middleware
     */
    public function __construct(
        public string $path = '',
        public string $name = '',
        public array $middleware = [],
    ) {
    }
}
