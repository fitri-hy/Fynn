<?php

declare(strict_types=1);

namespace Fynn\Core\Scheduler;

use Fynn\Core\EventLoop\EventLoop;

class Timer
{
    private string $id;
    private float $interval;
    private bool $repeat;
    private bool $cancelled = false;
    private \Closure $callback;
    private EventLoop $loop;
    
    public function __construct(
        EventLoop $loop,
        float $interval,
        callable $callback,
        bool $repeat = false
    ) {
        $this->loop = $loop;
        $this->interval = $interval;
        $this->repeat = $repeat;
        $this->callback = \Closure::fromCallable($callback);
        
        if ($repeat) {
            $this->id = $loop->repeat($interval, function () use ($callback) {
                if (!$this->cancelled) {
                    ($callback)();
                }
            });
        } else {
            $this->id = $loop->delay($interval, function () use ($callback) {
                if (!$this->cancelled) {
                    ($callback)();
                }
            });
        }
    }
    
    public function getId(): string
    {
        return $this->id;
    }
    
    public function getInterval(): float
    {
        return $this->interval;
    }
    
    public function isRepeat(): bool
    {
        return $this->repeat;
    }
    
    public function isCancelled(): bool
    {
        return $this->cancelled;
    }
    
    public function cancel(): void
    {
        $this->cancelled = true;
        $this->loop->cancelTimer($this->id);
    }
    
    public function __destruct()
    {
        if (!$this->cancelled) {
            $this->cancel();
        }
    }
}