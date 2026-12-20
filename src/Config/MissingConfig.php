<?php

declare(strict_types=1);

namespace Kalyx\Core\Config;

final class MissingConfig extends \RuntimeException
{
    public static function env(string $key): self
    {
        return new self(sprintf('The environment variable "%s" is required. Add it to .env.', $key));
    }

    public static function key(string $key, string $expected, mixed $actual): self
    {
        return new self(sprintf(
            'The setting "%s" must be %s, %s given. Check settings/%s.php.',
            $key,
            $expected,
            get_debug_type($actual),
            explode('.', $key)[0],
        ));
    }
}
