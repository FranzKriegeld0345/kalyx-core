<?php

declare(strict_types=1);

namespace Kalyx\Core\Http\Error;

use Kalyx\Core\Http\Exception\HttpException;
use Kalyx\Core\Http\Responses;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * A plain error page, or JSON when the client asks for it. Details only in debug mode.
 */
final readonly class DefaultErrorRenderer implements ErrorRenderer
{
    private const string STYLE = 'body{font:16px/1.5 system-ui,sans-serif;max-width:60rem;margin:4rem auto;padding:0 1.5rem;color:#1b1b1f}'
        . 'pre{overflow:auto;background:#f4f4f5;padding:1rem;font-size:13px}small{color:#71717a}';

    public function __construct(private Responses $responses)
    {
    }

    public function render(ServerRequestInterface $request, \Throwable $error, int $status, bool $debug): ResponseInterface
    {
        $title = $error instanceof HttpException && $error->getMessage() !== '' ? $error->getMessage() : self::title($status);
        $requestId = $request->getAttribute('request_id');
        $requestId = is_string($requestId) ? $requestId : null;

        if (str_contains($request->getHeaderLine('Accept'), 'application/json')) {
            $body = ['error' => $title, 'status' => $status];

            if ($requestId !== null) {
                $body['request_id'] = $requestId;
            }

            if ($debug) {
                $body['exception'] = $error::class;
                $body['message'] = $error->getMessage();
                $body['at'] = $error->getFile() . ':' . $error->getLine();
                $body['trace'] = explode("\n", $error->getTraceAsString());
            }

            return $this->responses->json($body, $status);
        }

        $e = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $details = '';

        if ($debug) {
            $details = sprintf(
                '<h2>%s</h2><p>%s</p><p><code>%s:%d</code></p><pre>%s</pre>',
                $e($error::class),
                $e($error->getMessage()),
                $e($error->getFile()),
                $error->getLine(),
                $e($error->getTraceAsString()),
            );
        }

        $html = sprintf(
            '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>%1$d %2$s</title>'
            . '<style>%5$s</style></head>'
            . '<body><h1>%1$d %2$s</h1>%3$s%4$s</body></html>',
            $status,
            $e($title),
            $requestId !== null ? '<p><small>Request ' . $e($requestId) . '</small></p>' : '',
            $details,
            self::STYLE,
        );

        // This page needs nothing but its own style block, so its policy allows exactly that.
        return $this->responses->html($html, $status)->withHeader('Content-Security-Policy', sprintf(
            "default-src 'none'; style-src 'sha256-%s'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'",
            base64_encode(hash('sha256', self::STYLE, true)),
        ));
    }

    private static function title(int $status): string
    {
        return match ($status) {
            400 => 'Bad Request',
            401 => 'Unauthorized',
            403 => 'Forbidden',
            404 => 'Not Found',
            405 => 'Method Not Allowed',
            419 => 'Page Expired',
            429 => 'Too Many Requests',
            503 => 'Service Unavailable',
            default => $status >= 500 ? 'Server Error' : 'Error',
        };
    }
}
