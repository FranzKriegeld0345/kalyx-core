<?php

declare(strict_types=1);

namespace Kalyx\Core;

use Kalyx\Core\Config\Config;
use Kalyx\Core\Container\Container;
use Kalyx\Core\Container\ServiceProvider;
use Kalyx\Core\Http\Error\DefaultErrorRenderer;
use Kalyx\Core\Http\Error\ErrorRenderer;
use Kalyx\Core\Http\HttpKernel;
use Kalyx\Core\Http\Middleware\ErrorHandling;
use Kalyx\Core\Http\Middleware\RequestId;
use Kalyx\Core\Http\Middleware\SecurityHeaders;
use Kalyx\Core\Http\RouteHandler;
use Kalyx\Core\Http\Routing\Router;
use Kalyx\Core\Http\Routing\Urls;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Psr\Http\Message\UriFactoryInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * The core services. Every binding is visible here; nothing is registered by convention.
 *
 * Settings read here (all optional):
 *  - app.url            base URL for Urls
 *  - app.debug          detailed error pages
 *  - http.middleware    global middleware, outermost first
 *  - http.headers       overrides for SecurityHeaders (null removes a header)
 */
final class CoreProvider implements ServiceProvider
{
    /** @var list<class-string<MiddlewareInterface>> */
    public const array DEFAULT_MIDDLEWARE = [
        RequestId::class,
        ErrorHandling::class,
        SecurityHeaders::class,
    ];

    public function register(Container $container): void
    {
        $container->bind(Psr17Factory::class);

        foreach ([
            RequestFactoryInterface::class,
            ResponseFactoryInterface::class,
            ServerRequestFactoryInterface::class,
            StreamFactoryInterface::class,
            UploadedFileFactoryInterface::class,
            UriFactoryInterface::class,
        ] as $interface) {
            $container->bind($interface, Psr17Factory::class);
        }

        $container->bind(LoggerInterface::class, NullLogger::class);
        $container->bind(ErrorRenderer::class, DefaultErrorRenderer::class);

        $container->bind(Router::class, static function (Container $c): Router {
            $paths = $c->make(Paths::class);
            $cache = $paths->cache('routes.php');

            if (is_file($cache)) {
                return Router::fromCache($cache);
            }

            $router = new Router();
            $file = $paths->routes('web.php');

            if (is_file($file)) {
                $routes = (static fn (string $file): mixed => require $file)($file);

                if (!$routes instanceof \Closure) {
                    throw new \UnexpectedValueException(sprintf('%s must return a closure: static function (Router $routes): void.', $file));
                }

                $c->call($routes, '__invoke', [], [Router::class => $router]);
            }

            return $router;
        });

        $container->bind(Urls::class, static fn (Container $c): Urls => new Urls(
            $c->make(Router::class),
            $c->make(Config::class)->string('app.url', ''),
        ));

        $container->bind(ErrorHandling::class, static fn (Container $c): ErrorHandling => new ErrorHandling(
            $c->make(ErrorRenderer::class),
            $c->make(LoggerInterface::class),
            $c->make(Config::class)->bool('app.debug', false),
        ));

        $container->bind(SecurityHeaders::class, static function (Container $c): SecurityHeaders {
            /** @var array<string, string|null> $headers */
            $headers = $c->make(Config::class)->array('http.headers', []);

            return new SecurityHeaders($headers);
        });

        $container->bind(HttpKernel::class, static function (Container $c): HttpKernel {
            /** @var list<class-string<MiddlewareInterface>> $middleware */
            $middleware = $c->make(Config::class)->array('http.middleware', self::DEFAULT_MIDDLEWARE);

            return new HttpKernel($c, $c->make(RouteHandler::class), $middleware);
        });
    }
}
