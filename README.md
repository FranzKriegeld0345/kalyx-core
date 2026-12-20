# kalyx-core

The core of [Kalyx](https://github.com/FranzKriegeld0345/kalyx): turns a request into a
response. Kernel, attribute router, PSR-15 middleware pipeline, PSR-11 container with
autowiring, a `Paths` object for every folder, and config from `.env` + `settings/*.php`.

> This is a read-only mirror. Issues and pull requests go to the main repository.

```bash
composer require bencebakos/kalyx-core
```

Requires PHP 8.4 or newer.

## A working example

```php
// public/index.php
require __DIR__ . '/../vendor/autoload.php';

Kalyx\Core\Application::create(dirname(__DIR__))->run();
```

```php
// paths/web.php
use App\Handlers\VodHandler;
use Kalyx\Core\Http\Routing\Router;

return static function (Router $routes): void {
    $routes->handlers(VodHandler::class);
};
```

```php
// src/Handlers/VodHandler.php
namespace App\Handlers;

use Kalyx\Core\Http\Exception\NotFound;
use Kalyx\Core\Http\Responses;
use Kalyx\Core\Http\Routing\Attribute\Get;
use Kalyx\Core\Http\Routing\Urls;
use Psr\Http\Message\ResponseInterface;

final readonly class VodHandler
{
    public function __construct(
        private Responses $responses,
        private Urls $urls,
    ) {}

    #[Get('/vod/{id:\d+}', name: 'vod.show')]
    public function show(int $id): ResponseInterface
    {
        if ($id > 100) {
            throw new NotFound();
        }

        return $this->responses->json([
            'id' => $id,
            'self' => $this->urls->route('vod.show', ['id' => $id]),
        ]);
    }
}
```

Route parameters arrive by name and are converted to the declared type (`"42"` → `int 42`).
Everything else a handler asks for (the request, services) comes from the container.

## Application layout

```
public/          web root, only index.php and assets
src/Handlers/    request handlers
src/Layers/      middleware
src/Records/     models and repositories
src/Reactions/   event listeners
paths/web.php    routes
screens/         templates
settings/        configuration (*.php, arrays or fn (Env $env) => [...])
schema/changes/  migrations
runtime/         logs, cache
```

The folder names are fixed for now and only ever read through `Kalyx\Core\Paths`.

## Settings read by the core

| Key | Default | Meaning |
| --- | --- | --- |
| `app.url` | `''` | Base URL for `Urls` |
| `app.debug` | `false` | Detailed error pages |
| `http.middleware` | RequestId, ErrorHandling, SecurityHeaders | Global middleware, outermost first |
| `http.headers` | see `SecurityHeaders::DEFAULTS` | Override a security header, or `null` to remove it |

## Why it exists

To have a framework whose every part I understand, built from a real application, where an
editor can ask "what calls what, and where is it defined?" and get an exact answer.

## License

MIT
