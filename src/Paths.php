<?php

declare(strict_types=1);

namespace Kalyx\Core;

/**
 * The single place that knows where an application's folders are.
 *
 * Nothing else in the framework builds a path by hand: generators, the route loader,
 * introspection and every package ask this object. The names are fixed for now; a later
 * `kalyx.json` can change them here without touching any other code.
 */
final readonly class Paths
{
    /** @var array<string, string> Folder role => path relative to the project root. */
    public const array LAYOUT = [
        'public' => 'public',
        'src' => 'src',
        'handlers' => 'src/Handlers',
        'layers' => 'src/Layers',
        'records' => 'src/Records',
        'reactions' => 'src/Reactions',
        'commands' => 'src/Commands',
        'routes' => 'paths',
        'screens' => 'screens',
        'settings' => 'settings',
        'changes' => 'schema/changes',
        'seeds' => 'schema/seeds',
        'runtime' => 'runtime',
        'cache' => 'runtime/cache',
        'logs' => 'runtime/logs',
        'bin' => 'bin',
    ];

    private string $root;

    public function __construct(string $root)
    {
        $real = realpath($root);

        if ($real === false || !is_dir($real)) {
            throw new \InvalidArgumentException(sprintf('The project root "%s" does not exist.', $root));
        }

        $this->root = self::normalise($real);
    }

    public function root(string $path = ''): string
    {
        return self::join($this->root, $path);
    }

    /** The web document root. Only this folder may be reachable from the web. */
    public function public(string $path = ''): string
    {
        return $this->resolve('public', $path);
    }

    public function src(string $path = ''): string
    {
        return $this->resolve('src', $path);
    }

    public function handlers(string $path = ''): string
    {
        return $this->resolve('handlers', $path);
    }

    public function layers(string $path = ''): string
    {
        return $this->resolve('layers', $path);
    }

    public function records(string $path = ''): string
    {
        return $this->resolve('records', $path);
    }

    public function reactions(string $path = ''): string
    {
        return $this->resolve('reactions', $path);
    }

    public function commands(string $path = ''): string
    {
        return $this->resolve('commands', $path);
    }

    /** Route files (`paths/web.php`, `paths/console.php`). */
    public function routes(string $path = ''): string
    {
        return $this->resolve('routes', $path);
    }

    public function screens(string $path = ''): string
    {
        return $this->resolve('screens', $path);
    }

    public function settings(string $path = ''): string
    {
        return $this->resolve('settings', $path);
    }

    /** Migrations. */
    public function changes(string $path = ''): string
    {
        return $this->resolve('changes', $path);
    }

    public function seeds(string $path = ''): string
    {
        return $this->resolve('seeds', $path);
    }

    public function runtime(string $path = ''): string
    {
        return $this->resolve('runtime', $path);
    }

    public function cache(string $path = ''): string
    {
        return $this->resolve('cache', $path);
    }

    public function logs(string $path = ''): string
    {
        return $this->resolve('logs', $path);
    }

    public function bin(string $path = ''): string
    {
        return $this->resolve('bin', $path);
    }

    /**
     * Every folder role with its absolute path, for introspection.
     *
     * @return array<string, string>
     */
    public function all(): array
    {
        return array_map(fn (string $relative): string => $this->root($relative), self::LAYOUT);
    }

    private function resolve(string $role, string $path): string
    {
        return self::join($this->root(self::LAYOUT[$role]), $path);
    }

    private static function join(string $base, string $path): string
    {
        $path = trim(str_replace('\\', '/', $path), '/');

        if (str_contains('/' . $path . '/', '/../')) {
            throw new \InvalidArgumentException(sprintf('Path "%s" must not leave its folder.', $path));
        }

        return $path === '' ? $base : $base . '/' . $path;
    }

    private static function normalise(string $path): string
    {
        return rtrim(str_replace('\\', '/', $path), '/');
    }
}
