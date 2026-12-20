<?php

declare(strict_types=1);

namespace Kalyx\Core\Support;

/**
 * The place in user code where something was registered (a route, a binding, a listener).
 *
 * Captured once, at registration time, so introspection (`kalyx graph`) can always answer
 * "where was this defined?" without guessing from naming conventions.
 */
final readonly class Source
{
    public function __construct(
        public string $file,
        public int $line,
    ) {
    }

    /**
     * The first stack frame outside of the given framework directories.
     *
     * @param list<string> $skipDirectories Directories whose frames belong to the framework itself.
     */
    public static function capture(array $skipDirectories = []): ?self
    {
        $skip = array_map(self::normalise(...), [dirname(__DIR__), ...$skipDirectories]);

        foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS) as $frame) {
            if (!isset($frame['file'], $frame['line'])) {
                continue;
            }

            $file = self::normalise($frame['file']);
            foreach ($skip as $directory) {
                if (str_starts_with($file, $directory . '/')) {
                    continue 2;
                }
            }

            return new self($frame['file'], $frame['line']);
        }

        return null;
    }

    public static function ofMethod(\ReflectionMethod $method): ?self
    {
        $file = $method->getFileName();
        $line = $method->getStartLine();

        return $file === false || $line === false ? null : new self($file, $line);
    }

    /**
     * @return array{file: string, line: int}
     */
    public function toArray(): array
    {
        return ['file' => $this->file, 'line' => $this->line];
    }

    /**
     * @param array{file: string, line: int}|null $data
     */
    public static function fromArray(?array $data): ?self
    {
        return $data === null ? null : new self($data['file'], $data['line']);
    }

    private static function normalise(string $path): string
    {
        return rtrim(str_replace('\\', '/', $path), '/');
    }
}
