<?php

declare(strict_types=1);

namespace Kalyx\Core\Http\Routing\Attribute;

use Psr\Http\Server\MiddlewareInterface;

/**
 * Declares a route on a handler method: #[Route(['GET', 'POST'], '/contact', name: 'contact')].
 * The shorter #[Get], #[Post], #[Put], #[Patch] and #[Delete] say the same for one method.
 */
#[\Attribute(\Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
readonly class Route
{
    /** @var list<string> */
    public array $methods;

    /**
     * @param string|list<string> $methods
     * @param list<class-string<MiddlewareInterface>> $middleware
     */
    public function __construct(
        string|array $methods,
        public string $path,
        public ?string $name = null,
        public array $middleware = [],
    ) {
        $this->methods = array_map(strtoupper(...), (array) $methods);
    }
}
