<?php

declare(strict_types=1);

namespace Kalyx\Core\Http\Middleware;

use Kalyx\Core\Http\Error\ErrorRenderer;
use Kalyx\Core\Http\Exception\HttpException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;

/**
 * Catches every exception. HTTP exceptions become their status; anything else is logged
 * and becomes a 500. Details are shown only when debug is on.
 */
final readonly class ErrorHandling implements MiddlewareInterface
{
    public function __construct(
        private ErrorRenderer $renderer,
        private LoggerInterface $logger,
        private bool $debug = false,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        try {
            return $handler->handle($request);
        } catch (HttpException $error) {
            $response = $this->renderer->render($request, $error, $error->status, $this->debug);

            foreach ($error->headers as $name => $value) {
                $response = $response->withHeader($name, $value);
            }

            return $response;
        } catch (\Throwable $error) {
            $this->logger->error($error->getMessage(), [
                'exception' => $error,
                'method' => $request->getMethod(),
                'path' => $request->getUri()->getPath(),
                'request_id' => $request->getAttribute('request_id'),
            ]);

            return $this->renderer->render($request, $error, 500, $this->debug);
        }
    }
}
