<?php

declare(strict_types=1);

namespace Kalyx\Core\Http;

use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * Shortcuts for the common responses. Ask for it in a handler's constructor.
 */
final readonly class Responses
{
    public function __construct(
        private ResponseFactoryInterface $responses,
        private StreamFactoryInterface $streams,
    ) {
    }

    public function html(string $html, int $status = 200): ResponseInterface
    {
        return $this->body($html, 'text/html; charset=utf-8', $status);
    }

    public function text(string $text, int $status = 200): ResponseInterface
    {
        return $this->body($text, 'text/plain; charset=utf-8', $status);
    }

    public function json(mixed $data, int $status = 200, int $flags = 0): ResponseInterface
    {
        $json = json_encode($data, $flags | JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return $this->body($json, 'application/json', $status);
    }

    public function redirect(string $url, int $status = 302): ResponseInterface
    {
        if (!in_array($status, [301, 302, 303, 307, 308], true)) {
            throw new \InvalidArgumentException(sprintf('%d is not a redirect status.', $status));
        }

        return $this->responses->createResponse($status)->withHeader('Location', $url);
    }

    public function noContent(): ResponseInterface
    {
        return $this->responses->createResponse(204);
    }

    /**
     * Send a file as a download. The file name is sanitised for the header.
     */
    public function download(string $file, ?string $name = null, string $type = 'application/octet-stream'): ResponseInterface
    {
        if (!is_file($file) || !is_readable($file)) {
            throw new \InvalidArgumentException(sprintf('Cannot read "%s".', $file));
        }

        $name ??= basename($file);
        $ascii = (string) preg_replace('/[^A-Za-z0-9._-]/u', '_', $name);

        return $this->responses->createResponse(200)
            ->withHeader('Content-Type', $type)
            ->withHeader('Content-Length', (string) filesize($file))
            ->withHeader('Content-Disposition', sprintf(
                'attachment; filename="%s"; filename*=UTF-8\'\'%s',
                $ascii,
                rawurlencode($name),
            ))
            ->withBody($this->streams->createStreamFromFile($file));
    }

    private function body(string $content, string $type, int $status): ResponseInterface
    {
        return $this->responses->createResponse($status)
            ->withHeader('Content-Type', $type)
            ->withBody($this->streams->createStream($content));
    }
}
