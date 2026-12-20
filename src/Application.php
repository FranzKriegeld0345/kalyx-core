<?php

declare(strict_types=1);

namespace Kalyx\Core;

use Kalyx\Core\Config\Config;
use Kalyx\Core\Config\Env;
use Kalyx\Core\Container\Container;
use Kalyx\Core\Container\ServiceProvider;
use Kalyx\Core\Http\Emitter;
use Kalyx\Core\Http\HttpKernel;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7Server\ServerRequestCreator;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Wires an application together: paths, environment, settings, the container and providers.
 *
 *     // public/index.php
 *     require __DIR__ . '/../vendor/autoload.php';
 *     Application::create(dirname(__DIR__), [AppProvider::class])->run();
 */
final readonly class Application
{
    private function __construct(
        public Paths $paths,
        public Container $container,
    ) {
    }

    /**
     * @param list<ServiceProvider|class-string<ServiceProvider>> $providers
     * @param array<string, string>|null $environment Real environment variables; defaults to getenv().
     */
    public static function create(string $root, array $providers = [], ?array $environment = null): self
    {
        $paths = new Paths($root);
        $env = Env::fromFile($paths->root('.env'), $environment ?? getenv());
        $cache = $paths->cache('config.php');
        $config = is_file($cache) ? Config::fromCache($cache) : Config::fromDirectory($paths->settings(), $env);

        $container = new Container();
        $container->instance(Paths::class, $paths);
        $container->instance(Env::class, $env);
        $container->instance(Config::class, $config);

        new CoreProvider()->register($container);

        foreach ($providers as $provider) {
            ($provider instanceof ServiceProvider ? $provider : new $provider())->register($container);
        }

        $app = new self($paths, $container);
        $container->instance(self::class, $app);

        return $app;
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return $this->container->make(HttpKernel::class)->handle($request);
    }

    /** Handle the current request from PHP's globals and send the response. */
    public function run(): void
    {
        $factory = $this->container->make(Psr17Factory::class);
        $request = new ServerRequestCreator($factory, $factory, $factory, $factory)->fromGlobals();
        $response = $this->handle($request);

        new Emitter()->emit($response, $request->getMethod() !== 'HEAD');
    }
}
