<?php

declare(strict_types=1);

namespace Fynn\Stream\Contract;

use Fynn\Promise\PromiseInterface;

interface SocketInterface
{
    public function connect(string $host, int $port): PromiseInterface;
    public function close(): void;
    public function isConnected(): bool;
    public function getResource();
    public function getRemoteAddress(): ?string;
    public function getLocalAddress(): ?string;
}