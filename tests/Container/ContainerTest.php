<?php

declare(strict_types=1);

namespace Kalyx\Core\Tests\Container;

use Kalyx\Core\Container\Container;
use Kalyx\Core\Container\ContainerException;
use Kalyx\Core\Container\NotFound;
use Kalyx\Core\Tests\Fixtures\Services\Clock;
use Kalyx\Core\Tests\Fixtures\Services\FixedClock;
use Kalyx\Core\Tests\Fixtures\Services\Greeter;
use Kalyx\Core\Tests\Fixtures\Services\LoopA;
use Kalyx\Core\Tests\Fixtures\Services\NeedsScalar;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;

final class ContainerTest extends TestCase
{
    public function testAutowiresConstructorTypesAndUsesDefaults(): void
    {
        $container = new Container();
        $container->bind(Clock::class, FixedClock::class);

        $greeter = $container->make(Greeter::class);

        self::assertInstanceOf(FixedClock::class, $greeter->clock);
        self::assertSame('Hello', $greeter->greeting);
        self::assertNull($greeter->logger);
    }

    public function testServicesAreSharedUnlessToldOtherwise(): void
    {
        $container = new Container();
        $container->bind(Clock::class, FixedClock::class);
        $container->bind('fresh', static fn (): \stdClass => new \stdClass(), shared: false);

        self::assertSame($container->get(Clock::class), $container->get(Clock::class));
        self::assertNotSame($container->get('fresh'), $container->get('fresh'));
    }

    public function testFactoriesReceiveTheContainer(): void
    {
        $container = new Container();
        $container->bind(NeedsScalar::class, static fn (Container $c): NeedsScalar => new NeedsScalar('sqlite::memory:'));

        self::assertSame('sqlite::memory:', $container->make(NeedsScalar::class)->dsn);
    }

    public function testItRegistersItself(): void
    {
        $container = new Container();

        self::assertSame($container, $container->get(ContainerInterface::class));
        self::assertSame($container, $container->get(Container::class));
    }

    public function testUnknownIdsAreNotFound(): void
    {
        $container = new Container();

        self::assertFalse($container->has('nope'));
        $this->expectException(NotFound::class);
        $container->get('nope');
    }

    public function testInterfacesNeedABinding(): void
    {
        $this->expectException(NotFound::class);
        $this->expectExceptionMessage('cannot be built automatically');

        new Container()->get(Clock::class);
    }

    public function testScalarsWithoutDefaultsExplainWhatIsMissing(): void
    {
        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage('$dsn of ' . NeedsScalar::class . '::__construct()');

        new Container()->get(NeedsScalar::class);
    }

    public function testCircularDependenciesAreReported(): void
    {
        $this->expectException(ContainerException::class);
        $this->expectExceptionMessage('Circular dependency');

        new Container()->get(LoopA::class);
    }

    public function testCallFillsParametersByNameTypeAndDefault(): void
    {
        $container = new Container();
        $container->bind(Clock::class, FixedClock::class);
        $greeter = $container->make(Greeter::class);

        $result = $container->call($greeter, 'greet', ['name' => 'Bence', 'times' => '2']);

        self::assertSame('Hello Bence Hello Bence 2026-12-20', $result);
    }

    public function testCallSupportsClosures(): void
    {
        $container = new Container();
        $container->bind(Clock::class, FixedClock::class);

        $result = $container->call(static fn (Clock $clock, int $n): string => $clock->now() . '#' . $n, '__invoke', ['n' => '7']);

        self::assertSame('2026-12-20#7', $result);
    }

    public function testExtendChangesAServiceWhenItIsBuilt(): void
    {
        $container = new Container();
        $container->bind(\ArrayObject::class, static fn (): \ArrayObject => new \ArrayObject(['core']));
        $container->extend(\ArrayObject::class, static function (mixed $list): mixed {
            \assert($list instanceof \ArrayObject);
            $list->append('db');

            return $list;
        });

        self::assertSame(['core', 'db'], $container->make(\ArrayObject::class)->getArrayCopy());

        // Already built: the extender runs at once, and only once.
        $container->extend(\ArrayObject::class, static function (mixed $list): mixed {
            \assert($list instanceof \ArrayObject);
            $list->append('mongo');

            return $list;
        });

        self::assertSame(['core', 'db', 'mongo'], $container->make(\ArrayObject::class)->getArrayCopy());
    }

    public function testDefinitionsRememberWhereTheyWereMade(): void
    {
        $container = new Container();
        $container->bind(Clock::class, FixedClock::class); $line = __LINE__;

        $source = $container->definitions()[Clock::class]->source;

        self::assertNotNull($source);
        self::assertSame(__FILE__, $source->file);
        self::assertSame($line, $source->line);
    }
}
