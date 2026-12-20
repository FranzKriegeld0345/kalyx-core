<?php

declare(strict_types=1);

namespace Kalyx\Core\Http\Routing;

/**
 * Builds URLs from route names. Ask for it in a constructor; there is no global url() helper.
 */
final readonly class Urls
{
    public function __construct(
        private Router $router,
        private string $baseUrl = '',
    ) {
    }

    /**
     * A path (or an absolute URL when a base URL is set) for a named route.
     * Values that are not route parameters become the query string.
     *
     * @param array<string, scalar> $parameters
     */
    public function route(string $name, array $parameters = []): string
    {
        $path = $this->router->named($name)->pattern->build($parameters, $rest);
        $query = $rest === [] ? '' : '?' . http_build_query($rest, '', '&', PHP_QUERY_RFC3986);

        return rtrim($this->baseUrl, '/') . $path . $query;
    }

    /** A URL for a plain path under the base URL. */
    public function to(string $path): string
    {
        return rtrim($this->baseUrl, '/') . '/' . ltrim($path, '/');
    }
}
