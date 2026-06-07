<?php

declare(strict_types=1);

namespace Fynn\Promise;

use Fynn\Core\EventLoop\EventLoop;
use Fynn\Exception\AsyncException;

class Promise implements PromiseInterface
{
    private State $state = State::Pending;
    private mixed $value = null;
    private ?\Throwable $reason = null;

    private array $handlers = [];

    private ?EventLoop $loop = null;
    private ?Queue $queue = null;

    public function __construct(?EventLoop $loop = null)
    {
        $this->loop = $loop;
        $this->queue = $loop
            ? Queue::getInstance($loop)
            : Queue::getInstance();
    }

    public function then(callable $onFulfilled = null, callable $onRejected = null): PromiseInterface
    {
        $nextPromise = new self($this->loop);

        if ($this->state === State::Pending) {
            $this->handlers[] = [$onFulfilled, $onRejected, null, $nextPromise];
        } else {
            $this->queue?->enqueue(function () use ($onFulfilled, $onRejected, $nextPromise) {
                $this->executeHandler($onFulfilled, $onRejected, null, $nextPromise);
            });
        }

        return $nextPromise;
    }

    public function catch(callable $onRejected): PromiseInterface
    {
        return $this->then(null, $onRejected);
    }

    public function finally(callable $onFinally): PromiseInterface
    {
        return $this->then(
            function (mixed $value) use ($onFinally): mixed {
                $onFinally();
                return $value;
            },
            function (\Throwable $reason) use ($onFinally): never {
                $onFinally();
                throw $reason;
            }
        );
    }

    public function getState(): State
    {
        return $this->state;
    }

    public function isPending(): bool
    {
        return $this->state === State::Pending;
    }

    public function isResolved(): bool
    {
        return $this->state === State::Resolved;
    }

    public function isRejected(): bool
    {
        return $this->state === State::Rejected;
    }

    public function resolve(mixed $value = null): void
    {
        if ($this->state !== State::Pending) {
            return;
        }

        if ($value instanceof PromiseInterface) {
            $value->then(
                fn($v) => $this->resolve($v),
                fn($r) => $this->reject($r)
            );
            return;
        }

        $this->state = State::Resolved;
        $this->value = $value;

        $this->processHandlers();
    }

    public function reject(\Throwable $reason): void
    {
        if ($this->state !== State::Pending) {
            return;
        }

        $this->state = State::Rejected;
        $this->reason = $reason;

        $this->processHandlers();
    }

    public function await(): mixed
    {
        if ($this->state === State::Resolved) {
            return $this->value;
        }

        if ($this->state === State::Rejected) {
            throw $this->reason;
        }

        if ($this->loop !== null && $this->loop->isRunning()) {
            while ($this->state === State::Pending) {
                $this->loop->tick();
                usleep(1000);
            }
        }

        if ($this->state === State::Resolved) {
            return $this->value;
        }

        if ($this->state === State::Rejected) {
            throw $this->reason;
        }

        throw new AsyncException('Promise resolution timeout');
    }

    private function processHandlers(): void
    {
        $handlers = $this->handlers;
        $this->handlers = [];

        foreach ($handlers as [$onFulfilled, $onRejected, $onFinally, $nextPromise]) {
            $this->queue?->enqueue(function () use ($onFulfilled, $onRejected, $onFinally, $nextPromise) {
                $this->executeHandler($onFulfilled, $onRejected, $onFinally, $nextPromise);
            });
        }
    }

    private function executeHandler(
        ?callable $onFulfilled,
        ?callable $onRejected,
        ?callable $onFinally,
        Promise $nextPromise
    ): void {
        try {
            if ($this->state === State::Resolved) {
                if ($onFulfilled !== null) {
                    $result = $onFulfilled($this->value);

                    if ($result instanceof PromiseInterface) {
                        $result->then(
                            fn($v) => $nextPromise->resolve($v),
                            fn($r) => $nextPromise->reject($r)
                        );
                    } else {
                        $nextPromise->resolve($result);
                    }
                } else {
                    $nextPromise->resolve($this->value);
                }
            }

            if ($this->state === State::Rejected) {
                if ($onRejected !== null) {
                    $result = $onRejected($this->reason);

                    if ($result instanceof PromiseInterface) {
                        $result->then(
                            fn($v) => $nextPromise->resolve($v),
                            fn($r) => $nextPromise->reject($r)
                        );
                    } else {
                        $nextPromise->resolve($result);
                    }
                } else {
                    $nextPromise->reject($this->reason);
                }
            }

        } catch (\Throwable $e) {
            $nextPromise->reject($e);
        }

        if ($onFinally !== null) {
            $onFinally();
        }
    }
	
	public static function all(array $promises, ?EventLoop $loop = null): self
	{
		$promise = new self($loop);

		$count = count($promises);
		$results = [];
		$resolved = 0;

		if ($count === 0) {
			$promise->resolve([]);
			return $promise;
		}

		foreach ($promises as $key => $p) {
			$p->then(
				function ($value) use (&$results, &$resolved, $count, $key, $promise) {
					$results[$key] = $value;
					$resolved++;

					if ($resolved === $count) {
						$promise->resolve($results);
					}
				},
				function (\Throwable $reason) use ($promise) {
					$promise->reject($reason);
				}
			);
		}

		return $promise;
	}
	
	public static function any(array $promises, ?EventLoop $loop = null): self
	{
		$promise = new self($loop);

		$count = count($promises);
		$rejected = 0;

		if ($count === 0) {
			$promise->resolve(null);
			return $promise;
		}

		foreach ($promises as $p) {
			$p->then(
				fn($value) => $promise->resolve($value),
				function (\Throwable $reason) use (&$rejected, $count, $promise) {
					$rejected++;

					if ($rejected === $count) {
						$promise->reject(new AsyncException('All promises rejected'));
					}
				}
			);
		}

		return $promise;
	}
}