<?php

declare(strict_types=1);

namespace Kalyx\Core\Container;

use Kalyx\Core\Support\Source;

/**
 * One explicit registration in the container.
 */
final readonly class Definition
{
    /**
     * @param string|\Closure(Container): mixed $concrete A class name to build, or a factory.
     */
    public function __construct(
        public string $id,
        public string|\Closure $concrete,
        public bool $shared,
        public ?Source $source,
    ) {
    }

    public function describe(): string
    {
        return is_string($this->concrete) ? $this->concrete : 'factory';
    }
}
