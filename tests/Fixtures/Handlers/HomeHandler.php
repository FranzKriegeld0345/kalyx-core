<?php

declare(strict_types=1);

namespace Kalyx\Core\Tests\Fixtures\Handlers;

use Kalyx\Core\Http\Responses;
use Kalyx\Core\Http\Routing\Urls;
use Psr\Http\Message\ResponseInterface;

final readonly class HomeHandler
{
    public function __construct(
        private Responses $responses,
        private Urls $urls,
    ) {
    }

    public function __invoke(): ResponseInterface
    {
        return $this->responses->html('<a href="' . $this->urls->route('vod.show', ['id' => 5]) . '">Home</a>');
    }
}
