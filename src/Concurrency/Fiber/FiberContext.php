<?php

declare(strict_types=1);

namespace Fynn\Concurrency\Fiber;

use Fynn\Core\EventLoop\EventLoop;
use Fynn\Concurrency\Context;
use Fynn\Concurrency\Cancellation\CancellationToken;

class FiberContext
{
    private EventLoop $loop;
    private \Fiber $fiber;
    private Context $context;
    private bool $started = false;
    private bool $finished = false;
    private mixed $result = null;
    private ?\Throwable $exception = null;
    private array $completionCallbacks = [];
    private array $errorCallbacks = [];
    
    public function __construct(
        EventLoop $loop,
        \Closure $closure,
        ?Context $context = null
    ) {
        $this->loop = $loop;
        $this->fiber = new \Fiber($closure);
        $this->context = $context ?? new Context($loop);
    }
    
	public function start(mixed ...$args): void
	{
		if ($this->started) {
			throw new \RuntimeException('Fiber has already been started');
		}

		$this->started = true;

		$this->loop->defer(function () use ($args) {
			try {
				$this->fiber->start($this->context, ...$args);

				if ($this->fiber->isTerminated()) {
					$this->result = $this->fiber->getReturn();
					$this->finish();
				} else {
					$this->resumeWhenReady();
				}
			} catch (\Throwable $e) {
				$this->exception = $e;
				$this->finish();
			}
		});
	}

	private function resumeWhenReady(): void
	{
		$this->loop->defer(function () {
			if ($this->finished || $this->context->isCancelled()) {
				return;
			}

			try {
				if ($this->fiber->isSuspended()) {
					$this->fiber->resume();

					if ($this->fiber->isTerminated()) {
						$this->result = $this->fiber->getReturn();
						$this->finish();
					} else {
						$this->resumeWhenReady();
					}
				}
			} catch (\Throwable $e) {
				$this->exception = $e;
				$this->finish();
			}
		});
	}
    
    private function finish(): void
    {
        $this->finished = true;
        
        if ($this->exception !== null) {
            $this->notifyError($this->exception);
        } else {
            $this->notifyCompletion($this->result);
        }
    }
    
    private function notifyCompletion(mixed $result): void
    {
        foreach ($this->completionCallbacks as $callback) {
            $callback($result);
        }
    }
    
    private function notifyError(\Throwable $error): void
    {
        foreach ($this->errorCallbacks as $callback) {
            $callback($error);
        }
    }
    
    public function onComplete(callable $callback): void
    {
        if ($this->finished) {
            $callback($this->result);
            return;
        }
        
        $this->completionCallbacks[] = $callback;
    }
    
    public function onError(callable $callback): void
    {
        if ($this->finished && $this->exception !== null) {
            $callback($this->exception);
            return;
        }
        
        $this->errorCallbacks[] = $callback;
    }
    
    public function isFinished(): bool
    {
        return $this->finished;
    }
    
    public function isRunning(): bool
    {
        return $this->started && !$this->finished;
    }
    
    public function getResult(): mixed
    {
        return $this->result;
    }
    
    public function getException(): ?\Throwable
    {
        return $this->exception;
    }
    
    public function getContext(): Context
    {
        return $this->context;
    }
    
    public function cancel(): void
    {
        if (!$this->finished) {
            $this->context->getCancellationToken()->cancel();
            $this->fiber->throw(new \Fynn\Concurrency\Cancellation\CancellationException('Fiber cancelled'));
            $this->finish();
        }
    }
}