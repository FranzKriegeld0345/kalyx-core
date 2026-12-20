<?php

declare(strict_types=1);

namespace Kalyx\Core\Tests\Fixtures\Services;

interface Clock
{
    public function now(): string;
}

final class FixedClock implements Clock
{
    public function now(): string
    {
        return '2026-12-20';
    }
}

final readonly class Greeter
{
    public function __construct(
        public Clock $clock,
        public string $greeting = 'Hello',
        public ?Logger $logger = null,
    ) {
    }

    public function greet(string $name, int $times = 1): string
    {
        return str_repeat($this->greeting . ' ' . $name . ' ', $times) . $this->clock->now();
    }
}

interface Logger
{
}

final readonly class NeedsScalar
{
    public function __construct(public string $dsn)
    {
    }
}

final readonly class LoopA
{
    public function __construct(public LoopB $b)
    {
    }
}

final readonly class LoopB
{
    public function __construct(public LoopA $a)
    {
    }
}
