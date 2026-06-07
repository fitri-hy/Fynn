<?php

declare(strict_types=1);

namespace Fynn\Concurrency;

use Fynn\Core\EventLoop\EventLoop;
use Fynn\Concurrency\Cancellation\CancellationToken;

class Context
{
    private EventLoop $loop;
    private CancellationToken $cancellationToken;
    private array $values = [];
    
    public function __construct(EventLoop $loop, ?CancellationToken $cancellationToken = null)
    {
        $this->loop = $loop;
        $this->cancellationToken = $cancellationToken ?? new CancellationToken();
    }
    
    public function getLoop(): EventLoop
    {
        return $this->loop;
    }
    
    public function getCancellationToken(): CancellationToken
    {
        return $this->cancellationToken;
    }
    
    public function withCancellationToken(CancellationToken $token): self
    {
        $context = clone $this;
        $context->cancellationToken = $token;
        return $context;
    }
    
    public function get(string $key, mixed $default = null): mixed
    {
        return $this->values[$key] ?? $default;
    }
    
    public function set(string $key, mixed $value): void
    {
        $this->values[$key] = $value;
    }
    
    public function has(string $key): bool
    {
        return isset($this->values[$key]);
    }
    
    public function delete(string $key): void
    {
        unset($this->values[$key]);
    }
    
    public function clear(): void
    {
        $this->values = [];
    }
    
    public function isCancelled(): bool
    {
        return $this->cancellationToken->isCancelled();
    }
    
    public function throwIfCancelled(): void
    {
        $this->cancellationToken->throwIfCancelled();
    }
}