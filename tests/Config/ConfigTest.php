<?php

declare(strict_types=1);

namespace Kalyx\Core\Tests\Config;

use Kalyx\Core\Config\Config;
use Kalyx\Core\Config\Env;
use Kalyx\Core\Config\MissingConfig;
use PHPUnit\Framework\TestCase;

final class ConfigTest extends TestCase
{
    private function config(): Config
    {
        return Config::fromDirectory(
            __DIR__ . '/../Fixtures/app/settings',
            Env::fromFile(__DIR__ . '/../Fixtures/app/.env'),
        );
    }

    public function testReadsSettingsFilesWithEnvClosures(): void
    {
        $config = $this->config();

        self::assertSame('https://example.test', $config->string('app.url'));
        self::assertTrue($config->bool('app.debug'));
        self::assertNull($config->get('http.headers.X-Frame-Options'));
        self::assertTrue($config->has('http.headers.X-Frame-Options'));
        self::assertFalse($config->has('app.missing'));
        self::assertSame('fallback', $config->get('app.missing', 'fallback'));
    }

    public function testWrongTypesNameTheKeyAndFile(): void
    {
        $this->expectException(MissingConfig::class);
        $this->expectExceptionMessage('"app.name" must be an integer, string given. Check settings/app.php');

        $this->config()->int('app.name');
    }

    public function testExportRoundTripsThroughTheCache(): void
    {
        $config = $this->config();
        $file = tempnam(sys_get_temp_dir(), 'kalyx');
        self::assertIsString($file);

        try {
            file_put_contents($file, $config->export());
            self::assertSame($config->all(), Config::fromCache($file)->all());
        } finally {
            unlink($file);
        }
    }
}
