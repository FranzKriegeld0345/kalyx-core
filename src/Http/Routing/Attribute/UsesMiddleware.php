<?php

declare(strict_types=1);

namespace Kalyx\Core\Http\Routing\Attribute;

use Psr\Http\Server\MiddlewareInterface;

/**
 * For attributes that put a middleware on a route, like #[SignedIn] in kalyx-security.
 *
 * The router reads them from the handler class and method however the route was registered,
 * so the middleware is part of the route: it is in the route cache and in `kalyx routes`.
 * The middleware finds its attribute again with RouteMatch::attributes().
 */
interface UsesMiddleware
{
    /**
     * @return class-string<MiddlewareInterface>
     */
    public static function middleware(): string;
}
