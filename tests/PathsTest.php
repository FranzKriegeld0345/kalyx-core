<?php

declare(strict_types=1);

namespace Kalyx\Core\Tests;

use Kalyx\Core\Paths;
use PHPUnit\Framework\TestCase;

final class PathsTest extends TestCase
{
    private Paths $paths;

    private string $root;

    protected function setUp(): void
    {
        $this->root = str_replace('\\', '/', (string) realpath(__DIR__ . '/Fixtures/app'));
        $this->paths = new Paths(__DIR__ . '/Fixtures/app/');
    }

    public function testEveryFolderComesFromTheLayout(): void
    {
        self::assertSame($this->root, $this->paths->root());
        self::assertSame($this->root . '/public/index.php', $this->paths->public('index.php'));
        self::assertSame($this->root . '/paths/web.php', $this->paths->routes('web.php'));
        self::assertSame($this->root . '/schema/changes', $this->paths->changes());
        self::assertSame($this->root . '/runtime/cache/routes.php', $this->paths->cache('/routes.php'));
        self::assertSame($this->root . '/src/Handlers', $this->paths->handlers());
    }

    public function testAllListsEveryRole(): void
    {
        $all = $this->paths->all();

        self::assertSame(array_keys(Paths::LAYOUT), array_keys($all));
        self::assertSame($this->root . '/screens', $all['screens']);
    }

    public function testPathsCannotEscapeTheirFolder(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->paths->public('../.env');
    }

    public function testRootMustExist(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Paths(__DIR__ . '/does-not-exist');
    }
}
