<?php

declare(strict_types=1);

namespace Kalyx\Core\Tests\Fixtures\Handlers;

use Kalyx\Core\Http\Exception\Forbidden;
use Kalyx\Core\Http\Responses;
use Kalyx\Core\Http\Routing\Attribute\Get;
use Kalyx\Core\Http\Routing\Attribute\Post;
use Kalyx\Core\Http\Routing\Attribute\Prefix;
use Kalyx\Core\Tests\Fixtures\Middleware\Tag;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

#[Prefix('/vod', name: 'vod.')]
final readonly class VodHandler
{
    public function __construct(private Responses $responses)
    {
    }

    #[Get('/{id:\d+}', name: 'show', middleware: [Tag::class])]
    public function show(int $id, ServerRequestInterface $request): ResponseInterface
    {
        return $this->responses->json([
            'id' => $id,
            'type' => get_debug_type($id),
            'tag' => $request->getAttribute('tag'),
        ]);
    }

    #[Post('/{id:\d+}/like', name: 'like')]
    public function like(int $id): ResponseInterface
    {
        return $this->responses->noContent();
    }

    #[Get('/secret')]
    public function secret(): never
    {
        throw new Forbidden('No entry');
    }

    #[Get('/broken')]
    public function broken(): ResponseInterface
    {
        throw new \LogicException('Something broke inside');
    }

    #[Get('/wrong')]
    public function wrong(): string
    {
        return 'not a response';
    }
}
