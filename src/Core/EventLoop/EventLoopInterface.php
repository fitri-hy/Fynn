<?php

declare(strict_types=1);

namespace Fynn\Core\EventLoop;

interface EventLoopInterface
{
    public function run(): void;
    public function stop(): void;
    public function isRunning(): bool;
    public function tick(): void;
    
    public function defer(callable $callback): void;
    public function delay(float $seconds, callable $callback): string;
    public function repeat(float $interval, callable $callback): string;
    public function cancelTimer(string $timerId): void;
    public function addReadStream(mixed $stream, callable $callback): void;
    public function addWriteStream(mixed $stream, callable $callback): void;
    public function removeReadStream(mixed $stream): void;
    public function removeWriteStream(mixed $stream): void;
    public function futureTick(callable $callback): void;
    
    public function now(): float;
    public function loop(): self;
}