<?php

declare(strict_types=1);

namespace Fynn\Promise;

interface PromiseInterface
{
    public function then(callable $onFulfilled = null, callable $onRejected = null): PromiseInterface;

    public function catch(callable $onRejected): PromiseInterface;

    public function finally(callable $onFinally): PromiseInterface;

    public function getState(): State;

    public function isPending(): bool;

    public function isResolved(): bool;

    public function isRejected(): bool;

    public function resolve(mixed $value = null): void;

    public function reject(\Throwable $reason): void;

    public function await(): mixed;
}