<?php

declare(strict_types=1);

namespace Kalyx\Core\Config;

/**
 * Application settings from `settings/*.php`, addressed with dot notation (`app.debug`).
 *
 * Each settings file returns an array, or a closure that receives the Env and returns one,
 * so environment values reach settings explicitly. In production the merged result can be
 * written to one cache file and `.env` is not read on every request.
 */
final readonly class Config
{
    /**
     * @param array<string, mixed> $items
     */
    public function __construct(private array $items = [])
    {
    }

    public static function fromDirectory(string $directory, Env $env): self
    {
        $items = [];

        foreach (glob(rtrim($directory, '/\\') . '/*.php') ?: [] as $file) {
            $value = (static fn (string $file): mixed => require $file)($file);

            if ($value instanceof \Closure) {
                $value = $value($env);
            }

            if (!is_array($value)) {
                throw new \UnexpectedValueException(sprintf('%s must return an array or a closure returning one.', $file));
            }

            $items[basename($file, '.php')] = $value;
        }

        return new self($items);
    }

    public static function fromCache(string $file): self
    {
        $items = require $file;

        if (!is_array($items)) {
            throw new \UnexpectedValueException(sprintf('The config cache %s is corrupt. Run kalyx config:cache again.', $file));
        }

        /** @var array<string, mixed> $items */
        return new self($items);
    }

    public function has(string $key): bool
    {
        $this->find($key, $found);

        return $found;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->find($key, $found);

        return $found ? $value : $default;
    }

    public function string(string $key, ?string $default = null): string
    {
        $value = $this->get($key, $default);

        return is_string($value) ? $value : throw MissingConfig::key($key, 'a string', $value);
    }

    public function int(string $key, ?int $default = null): int
    {
        $value = $this->get($key, $default);

        return is_int($value) ? $value : throw MissingConfig::key($key, 'an integer', $value);
    }

    public function bool(string $key, ?bool $default = null): bool
    {
        $value = $this->get($key, $default);

        return is_bool($value) ? $value : throw MissingConfig::key($key, 'a boolean', $value);
    }

    /**
     * @param array<mixed>|null $default
     * @return array<mixed>
     */
    public function array(string $key, ?array $default = null): array
    {
        $value = $this->get($key, $default);

        return is_array($value) ? $value : throw MissingConfig::key($key, 'an array', $value);
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->items;
    }

    /** PHP source for the config cache file. */
    public function export(): string
    {
        return "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($this->items, true) . ";\n";
    }

    /**
     * @param-out bool $found
     */
    private function find(string $key, ?bool &$found): mixed
    {
        $found = false;
        $current = $this->items;

        foreach (explode('.', $key) as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return null;
            }

            $current = $current[$segment];
        }

        $found = true;

        return $current;
    }
}
