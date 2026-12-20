<?php

declare(strict_types=1);

namespace Kalyx\Core\Http\Routing\Attribute;

use Psr\Http\Server\MiddlewareInterface;

#[\Attribute(\Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
final readonly class Delete extends Route
{
    /**
     * @param list<class-string<MiddlewareInterface>> $middleware
     */
    public function __construct(string $path, ?string $name = null, array $middleware = [])
    {
        parent::__construct('DELETE', $path, $name, $middleware);
    }
}
