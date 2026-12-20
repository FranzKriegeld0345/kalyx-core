<?php

declare(strict_types=1);

namespace Kalyx\Core\Config;

/**
 * Environment values: secrets and anything that differs between machines.
 *
 * Read once from `.env`; real environment variables win over the file. Nothing is written
 * back into `putenv()` or `$_ENV`, so the values only reach code that is given this object.
 */
final readonly class Env
{
    /**
     * @param array<string, string> $values
     */
    public function __construct(private array $values = [])
    {
    }

    /**
     * @param array<string, string> $overrides Usually getenv(): real environment variables.
     */
    public static function fromFile(string $file, array $overrides = []): self
    {
        $values = is_file($file) ? self::parse((string) file_get_contents($file)) : [];

        return new self([...$values, ...$overrides]);
    }

    /**
     * @return array<string, string>
     */
    public static function parse(string $contents): array
    {
        $values = [];

        foreach (preg_split('/\R/', $contents) ?: [] as $number => $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            if (str_starts_with($line, 'export ')) {
                $line = ltrim(substr($line, 7));
            }

            if (!preg_match('/^([A-Za-z_][A-Za-z0-9_]*)\s*=\s*(.*)$/', $line, $match)) {
                throw new \UnexpectedValueException(sprintf('Invalid .env line %d: "%s".', $number + 1, $line));
            }

            $values[$match[1]] = self::value($match[2]);
        }

        return $values;
    }

    public function has(string $key): bool
    {
        return isset($this->values[$key]);
    }

    public function get(string $key, ?string $default = null): ?string
    {
        return $this->values[$key] ?? $default;
    }

    /** A value that must exist. Fails at start-up with a clear message instead of a later null. */
    public function require(string $key): string
    {
        return $this->values[$key] ?? throw MissingConfig::env($key);
    }

    public function bool(string $key, bool $default = false): bool
    {
        $value = $this->values[$key] ?? null;

        return $value === null ? $default : (filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? $default);
    }

    public function int(string $key, int $default = 0): int
    {
        $value = filter_var($this->values[$key] ?? null, FILTER_VALIDATE_INT);

        return $value === false ? $default : $value;
    }

    /**
     * The variable names, without values, for introspection.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        return array_keys($this->values);
    }

    private static function value(string $raw): string
    {
        $raw = trim($raw);

        if ($raw === '') {
            return '';
        }

        $quote = $raw[0];

        if (($quote === '"' || $quote === "'") && preg_match('/^' . $quote . '(.*)' . $quote . '\s*(#.*)?$/s', $raw, $match)) {
            return $quote === '"' ? stripcslashes($match[1]) : $match[1];
        }

        return trim((string) preg_replace('/\s+#.*$/', '', $raw));
    }
}
