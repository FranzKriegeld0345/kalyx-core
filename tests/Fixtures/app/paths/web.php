<?php

declare(strict_types=1);

use Kalyx\Core\Http\Routing\Router;
use Kalyx\Core\Tests\Fixtures\Handlers\HomeHandler;
use Kalyx\Core\Tests\Fixtures\Handlers\VodHandler;

return static function (Router $routes): void {
    $routes->get('/', HomeHandler::class, name: 'home');
    $routes->handlers(VodHandler::class);
};
