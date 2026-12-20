<?php

declare(strict_types=1);

namespace Kalyx\Core\Container;

use Psr\Container\NotFoundExceptionInterface;

final class NotFound extends ContainerException implements NotFoundExceptionInterface
{
    public static function for(string $id): self
    {
        if (interface_exists($id) || (class_exists($id) && (new \ReflectionClass($id))->isAbstract())) {
            return new self(sprintf(
                '"%s" cannot be built automatically. Bind it to a concrete class or a factory.',
                $id,
            ));
        }

        return new self(sprintf(
            'Nothing is registered for "%s", and it is not a class that can be built automatically.',
            $id,
        ));
    }
}
