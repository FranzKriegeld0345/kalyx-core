<?php

declare(strict_types=1);

namespace Kalyx\Core\Http\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Adds security headers to every response, unless the handler already set that header.
 * Change or remove one in settings/http.php under `headers` (null removes it).
 */
final readonly class SecurityHeaders implements MiddlewareInterface
{
    /** @var array<string, string> */
    public const array DEFAULTS = [
        'Content-Security-Policy' => "default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'; object-src 'none'",
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
        'X-Frame-Options' => 'SAMEORIGIN',
    ];

    /** @var array<string, string> */
    private array $headers;

    /**
     * @param array<string, string|null> $overrides
     */
    public function __construct(array $overrides = [])
    {
        $this->headers = array_filter([...self::DEFAULTS, ...$overrides], static fn (?string $value): bool => $value !== null);
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $response = $handler->handle($request);

        foreach ($this->headers as $name => $value) {
            if (!$response->hasHeader($name)) {
                $response = $response->withHeader($name, $value);
            }
        }

        return $response;
    }
}
