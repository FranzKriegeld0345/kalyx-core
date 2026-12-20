<?php

declare(strict_types=1);

namespace Kalyx\Core\Container;

/**
 * Every package registers its own services in one class that implements this.
 */
interface ServiceProvider
{
    public function register(Container $container): void;
}
