<?php

declare(strict_types=1);

namespace Kalyx\Core\Tests\Http;

use Kalyx\Core\Application;
use Kalyx\Core\Http\Routing\Router;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

final class ApplicationTest extends TestCase
{
    private function app(bool $debug = true): Application
    {
        return Application::create(__DIR__ . '/../Fixtures/app', [], ['APP_DEBUG' => $debug ? 'true' : 'false']);
    }

    /**
     * @param array<string, string> $headers
     */
    private function request(string $method, string $path, array $headers = [], bool $debug = true): ResponseInterface
    {
        return $this->app($debug)->handle(new ServerRequest($method, 'https://example.test' . $path, $headers));
    }

    public function testRoutesFromTheRouteFileAndUrls(): void
    {
        $response = $this->request('GET', '/');

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('<a href="https://example.test/vod/5">Home</a>', (string) $response->getBody());
        self::assertSame('text/html; charset=utf-8', $response->getHeaderLine('Content-Type'));
    }

    public function testRouteParametersArriveTypedAndRouteMiddlewareRuns(): void
    {
        $response = $this->request('GET', '/vod/42');

        self::assertSame('{"id":42,"type":"int","tag":"tagged"}', (string) $response->getBody());
        self::assertSame('yes', $response->getHeaderLine('X-Tagged'));
    }

    public function testSecurityHeadersAndRequestIdAreAdded(): void
    {
        $response = $this->request('GET', '/');

        self::assertSame('nosniff', $response->getHeaderLine('X-Content-Type-Options'));
        self::assertStringContainsString("default-src 'self'", $response->getHeaderLine('Content-Security-Policy'));
        self::assertFalse($response->hasHeader('X-Frame-Options'), 'settings/http.php removes this header');
        self::assertMatchesRegularExpression('/^[0-9a-f]{16}$/', $response->getHeaderLine('X-Request-Id'));
    }

    public function testErrorPagesHaveTheSecurityHeadersToo(): void
    {
        $response = $this->request('GET', '/nowhere', debug: false);

        self::assertSame('nosniff', $response->getHeaderLine('X-Content-Type-Options'));

        // The built-in page allows exactly its own style block.
        preg_match('~<style>(.*)</style>~s', (string) $response->getBody(), $match);
        self::assertStringContainsString(
            "'sha256-" . base64_encode(hash('sha256', $match[1] ?? '', true)) . "'",
            $response->getHeaderLine('Content-Security-Policy'),
        );
    }

    public function testHttpExceptionsBecomeTheirStatus(): void
    {
        self::assertSame(404, $this->request('GET', '/nowhere')->getStatusCode());
        self::assertSame(403, $this->request('GET', '/vod/secret')->getStatusCode());

        $response = $this->request('DELETE', '/vod/1/like');
        self::assertSame(405, $response->getStatusCode());
        self::assertSame('POST', $response->getHeaderLine('Allow'));
    }

    public function testErrorsShowDetailsOnlyInDebug(): void
    {
        $debug = $this->request('GET', '/vod/broken', debug: true);
        $production = $this->request('GET', '/vod/broken', debug: false);

        self::assertSame(500, $debug->getStatusCode());
        self::assertStringContainsString('Something broke inside', (string) $debug->getBody());
        self::assertSame(500, $production->getStatusCode());
        self::assertStringNotContainsString('Something broke inside', (string) $production->getBody());
    }

    public function testErrorsAreJsonWhenAskedFor(): void
    {
        $response = $this->request('GET', '/nowhere', ['Accept' => 'application/json'], debug: false);

        /** @var array<string, mixed> $body */
        $body = json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);

        self::assertSame('Not Found', $body['error']);
        self::assertSame(404, $body['status']);
        self::assertArrayHasKey('request_id', $body);
        self::assertArrayNotHasKey('trace', $body);
    }

    public function testHandlersMustReturnSomethingConvertible(): void
    {
        $response = $this->request('GET', '/vod/wrong');

        self::assertSame(500, $response->getStatusCode());
        self::assertStringContainsString('VodHandler::wrong() returned string', (string) $response->getBody());
    }

    public function testTheRouterIsAvailableForIntrospection(): void
    {
        $names = array_map(
            static fn ($route): ?string => $route->name,
            $this->app()->container->make(Router::class)->routes(),
        );

        self::assertSame(['home', 'vod.show', 'vod.like', null, null, null], $names);
    }
}
