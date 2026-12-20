<?php

declare(strict_types=1);

namespace Kalyx\Core\Tests\Config;

use Kalyx\Core\Config\Env;
use Kalyx\Core\Config\MissingConfig;
use PHPUnit\Framework\TestCase;

final class EnvTest extends TestCase
{
    public function testParsesTheFileFormat(): void
    {
        $env = Env::fromFile(__DIR__ . '/../Fixtures/app/.env');

        self::assertSame('https://example.test', $env->get('APP_URL'));
        self::assertTrue($env->bool('APP_DEBUG'));
        self::assertSame('Hello "world"', $env->get('GREETING'));
        self::assertSame('raw $value', $env->get('SINGLE'));
        self::assertSame('', $env->get('EMPTY'));
        self::assertSame('yes', $env->get('EXPORTED'));
    }

    public function testRealEnvironmentWinsOverTheFile(): void
    {
        $env = Env::fromFile(__DIR__ . '/../Fixtures/app/.env', ['APP_URL' => 'https://real.test']);

        self::assertSame('https://real.test', $env->get('APP_URL'));
    }

    public function testMissingFileIsEmpty(): void
    {
        self::assertSame([], Env::fromFile(__DIR__ . '/nope.env')->keys());
    }

    public function testRequiredValuesFailClearly(): void
    {
        $this->expectException(MissingConfig::class);
        $this->expectExceptionMessage('"DB_HOST" is required');

        new Env()->require('DB_HOST');
    }

    public function testInvalidLinesAreRejected(): void
    {
        $this->expectException(\UnexpectedValueException::class);

        Env::parse("GOOD=1\nthis is not valid\n");
    }

    public function testTypedReaders(): void
    {
        $env = new Env(['PORT' => '8080', 'ON' => 'off', 'BAD' => 'x']);

        self::assertSame(8080, $env->int('PORT'));
        self::assertSame(3, $env->int('BAD', 3));
        self::assertFalse($env->bool('ON', true));
        self::assertTrue($env->bool('BAD', true));
    }
}
