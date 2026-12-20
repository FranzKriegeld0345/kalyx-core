<?php

declare(strict_types=1);

namespace Kalyx\Core\Tests\Http;

use Kalyx\Core\Http\Responses;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;

final class ResponsesTest extends TestCase
{
    private Responses $responses;

    protected function setUp(): void
    {
        $factory = new Psr17Factory();
        $this->responses = new Responses($factory, $factory);
    }

    public function testJsonKeepsUnicodeAndSlashes(): void
    {
        $response = $this->responses->json(['title' => 'Árvíztűrő', 'url' => '/vod/1'], 201);

        self::assertSame(201, $response->getStatusCode());
        self::assertSame('application/json', $response->getHeaderLine('Content-Type'));
        self::assertSame('{"title":"Árvíztűrő","url":"/vod/1"}', (string) $response->getBody());
    }

    public function testRedirectOnlyAcceptsRedirectStatuses(): void
    {
        self::assertSame('/login', $this->responses->redirect('/login', 303)->getHeaderLine('Location'));

        $this->expectException(\InvalidArgumentException::class);
        $this->responses->redirect('/login', 200);
    }

    public function testDownloadSanitisesTheFileName(): void
    {
        $response = $this->responses->download(__FILE__, 'mentés "2026".sql');

        self::assertSame(
            'attachment; filename="ment_s__2026_.sql"; filename*=UTF-8\'\'ment%C3%A9s%20%222026%22.sql',
            $response->getHeaderLine('Content-Disposition'),
        );
        self::assertSame((string) filesize(__FILE__), $response->getHeaderLine('Content-Length'));
    }
}
