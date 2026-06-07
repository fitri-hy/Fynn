<?php

declare(strict_types=1);

namespace Fynn\Promise;

use Fynn\Core\EventLoop\EventLoop;

class Deferred
{
    private Promise $promise;

    public function __construct(?EventLoop $loop = null)
    {
        $this->promise = new Promise($loop);
    }

    public function promise(): Promise
    {
        return $this->promise;
    }

    public function resolve(mixed $value = null): void
    {
        $this->promise->resolve($value);
    }

    public function reject(\Throwable $reason): void
    {
        $this->promise->reject($reason);
    }

    public function isResolved(): bool
    {
        return $this->promise->isResolved();
    }

    public function isRejected(): bool
    {
        return $this->promise->isRejected();
    }

    public function isPending(): bool
    {
        return $this->promise->isPending();
    }

    public function getState(): State
    {
        return $this->promise->getState();
    }
}