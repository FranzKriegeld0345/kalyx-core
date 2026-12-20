<?php

declare(strict_types=1);

namespace Kalyx\Core\Http;

use Psr\Http\Message\ResponseInterface;

/**
 * Sends a PSR-7 response to the browser through the PHP SAPI.
 */
final class Emitter
{
    private const int CHUNK = 8192;

    public function emit(ResponseInterface $response, bool $withBody = true): void
    {
        if (headers_sent($file, $line)) {
            throw new \RuntimeException(sprintf('Output already started in %s:%d, cannot send headers.', $file, $line));
        }

        header(sprintf(
            'HTTP/%s %d %s',
            $response->getProtocolVersion(),
            $response->getStatusCode(),
            $response->getReasonPhrase(),
        ), true, $response->getStatusCode());

        foreach ($response->getHeaders() as $name => $values) {
            $replace = strtolower((string) $name) !== 'set-cookie';

            foreach ($values as $value) {
                header($name . ': ' . $value, $replace);
                $replace = false;
            }
        }

        if (!$withBody) {
            return;
        }

        $body = $response->getBody();

        if ($body->isSeekable()) {
            $body->rewind();
        }

        while (!$body->eof()) {
            echo $body->read(self::CHUNK);
        }
    }
}
