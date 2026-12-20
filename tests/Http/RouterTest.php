<?php

declare(strict_types=1);

namespace Kalyx\Core\Tests\Http;

use Kalyx\Core\Http\Exception\MethodNotAllowed;
use Kalyx\Core\Http\Exception\NotFound;
use Kalyx\Core\Http\Routing\Router;
use Kalyx\Core\Http\Routing\Urls;
use Kalyx\Core\Tests\Fixtures\Handlers\HomeHandler;
use Kalyx\Core\Tests\Fixtures\Handlers\VodHandler;
use Kalyx\Core\Tests\Fixtures\Middleware\Tag;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    public function testMatchesTypedParameters(): void
    {
        $router = new Router();
        $router->handlers(VodHandler::class);

        $match = $router->match('GET', '/vod/42/');

        self::assertSame('vod.show', $match->route->name);
        self::assertSame(['id' => '42'], $match->parameters);
        self::assertSame([Tag::class], $match->route->middleware);
    }

    public function testParameterPatternsAreEnforced(): void
    {
        $router = new Router();
        $router->handlers(VodHandler::class);

        $this->expectException(NotFound::class);
        $router->match('GET', '/vod/abc');
    }

    public function testWrongMethodListsTheAllowedOnes(): void
    {
        $router = new Router();
        $router->handlers(VodHandler::class);

        try {
            $router->match('GET', '/vod/1/like');
            self::fail('Expected MethodNotAllowed');
        } catch (MethodNotAllowed $e) {
            self::assertSame(['POST'], $e->allowed);
            self::assertSame(['Allow' => 'POST'], $e->headers);
        }
    }

    public function testHeadIsServedByGetRoutes(): void
    {
        $router = new Router();
        $router->get('/', HomeHandler::class);

        self::assertSame('/', $router->match('HEAD', '/')->route->path);
    }

    public function testGroupsShareThePrefixNameAndMiddleware(): void
    {
        $router = new Router();
        $router->group('/admin', static function (Router $r): void {
            $r->get('/', HomeHandler::class, name: 'home');
            $r->handlers(VodHandler::class);
        }, name: 'admin.', middleware: [Tag::class]);
        $router->get('/after', HomeHandler::class, name: 'after');

        self::assertSame('/admin', $router->named('admin.home')->path);
        self::assertSame('/admin/vod/{id:\d+}', $router->named('admin.vod.show')->path);
        self::assertSame([Tag::class, Tag::class], $router->named('admin.vod.show')->middleware);
        self::assertSame('/after', $router->named('after')->path);
        self::assertSame([], $router->named('after')->middleware);
    }

    public function testRoutesRememberWhereTheyAreDefined(): void
    {
        $router = new Router();
        $router->get('/', HomeHandler::class, name: 'home'); $line = __LINE__;
        $router->handlers(VodHandler::class);

        self::assertSame(__FILE__, $router->named('home')->source?->file);
        self::assertSame($line, $router->named('home')->source->line);
        self::assertStringEndsWith('VodHandler.php', (string) $router->named('vod.show')->source?->file);
    }

    public function testDuplicateNamesAreRejected(): void
    {
        $router = new Router();
        $router->get('/a', HomeHandler::class, name: 'x');

        $this->expectException(\LogicException::class);
        $router->get('/b', HomeHandler::class, name: 'x');
    }

    public function testUnknownHandlerMethodsAreRejectedEarly(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Router()->get('/', [HomeHandler::class, 'nope']);
    }

    public function testTheTableSurvivesTheCache(): void
    {
        $router = new Router();
        $router->get('/', HomeHandler::class, name: 'home');
        $router->handlers(VodHandler::class);

        $file = tempnam(sys_get_temp_dir(), 'kalyx');
        self::assertIsString($file);

        try {
            file_put_contents($file, $router->export());
            $cached = Router::fromCache($file);
        } finally {
            unlink($file);
        }

        self::assertEquals($router->routes(), $cached->routes());
        self::assertSame('vod.show', $cached->match('GET', '/vod/9')->route->name);
    }

    public function testUrlsAreBuiltFromNames(): void
    {
        $router = new Router();
        $router->get('/', HomeHandler::class, name: 'home');
        $router->handlers(VodHandler::class);
        $urls = new Urls($router, 'https://vods.test/');

        self::assertSame('https://vods.test/vod/5', $urls->route('vod.show', ['id' => 5]));
        self::assertSame('https://vods.test/vod/5?t=30&q=a%20b', $urls->route('vod.show', ['id' => 5, 't' => 30, 'q' => 'a b']));
        self::assertSame('https://vods.test/', $urls->route('home'));
        self::assertSame('https://vods.test/css/app.css', $urls->to('css/app.css'));
    }

    public function testUrlsValidateParameters(): void
    {
        $router = new Router();
        $router->handlers(VodHandler::class);
        $urls = new Urls($router);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('does not match');
        $urls->route('vod.show', ['id' => 'abc']);
    }

    public function testValuesWithSlashesRoundTrip(): void
    {
        $router = new Router();
        $router->get('/hello/{name}', HomeHandler::class, name: 'hello');
        $url = new Urls($router)->route('hello', ['name' => '</script>']);

        self::assertSame('/hello/%3C%2Fscript%3E', $url);
        self::assertSame(['name' => '</script>'], $router->match('GET', $url)->parameters);
    }

    public function testPatternsWithQuantifiers(): void
    {
        $router = new Router();
        $router->get('/archive/{year:\d{4}}/{slug}', HomeHandler::class, name: 'archive');

        self::assertSame(['year' => '2026', 'slug' => 'a b'], $router->match('GET', '/archive/2026/a%20b')->parameters);
        self::assertSame('/archive/2026/a%20b', new Urls($router)->route('archive', ['year' => 2026, 'slug' => 'a b']));
    }
}
