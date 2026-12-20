<?php

declare(strict_types=1);

namespace Kalyx\Core\Container;

use Psr\Container\ContainerExceptionInterface;

class ContainerException extends \RuntimeException implements ContainerExceptionInterface
{
}
