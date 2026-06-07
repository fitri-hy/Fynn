<?php

declare(strict_types=1);

namespace Fynn\Stream\Contract;

use Fynn\Promise\PromiseInterface;

interface StreamInterface
{
    public function read(int $length = 8192): PromiseInterface;
    public function write(string $data): PromiseInterface;
    public function end(): PromiseInterface;
    public function close(): void;
    public function isReadable(): bool;
    public function isWritable(): bool;
    public function isClosed(): bool;
    public function onClose(callable $callback): void;
    public function onError(callable $callback): void;
    public function getBuffer(): string;
    public function getResource();
}