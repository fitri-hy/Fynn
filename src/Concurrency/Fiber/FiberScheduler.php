<?php

declare(strict_types=1);

namespace Fynn\Concurrency\Fiber;

use Fynn\Core\EventLoop\EventLoop;
use Fynn\Concurrency\Context;
use Fynn\Concurrency\Cancellation\CancellationToken;

class FiberScheduler
{
    private EventLoop $loop;
    
    private array $fibers = [];
    
    private int $maxConcurrent = 100;
    
    public function __construct(EventLoop $loop)
    {
        $this->loop = $loop;
    }
    
    public function execute(\Closure $closure, ?Context $context = null): FiberContext
    {
        if (count($this->fibers) >= $this->maxConcurrent) {
            throw new \OverflowException('Maximum number of concurrent fibers reached');
        }
        
        $fiberContext = new FiberContext($this->loop, $closure, $context);
        
        $fiberId = spl_object_id($fiberContext);
        $this->fibers[$fiberId] = $fiberContext;
        
        $fiberContext->onComplete(function () use ($fiberId) {
            unset($this->fibers[$fiberId]);
        });
        
        $fiberContext->onError(function () use ($fiberId) {
            unset($this->fibers[$fiberId]);
        });
        
        $fiberContext->start();
        
        return $fiberContext;
    }
    
    public function await(\Fiber $fiber): mixed
    {
        if (!$fiber->isStarted()) {
            $fiber->start();
        }
        
        while (!$fiber->isTerminated()) {
            if ($fiber->isSuspended()) {
                $this->loop->tick();
                $fiber->resume();
            }
        }
        
        return $fiber->getReturn();
    }
    
    public function sleep(float $seconds): void
    {
        $fiber = \Fiber::getCurrent();
        
        if ($fiber === null) {
            usleep((int) ($seconds * 1000000));
            return;
        }
        
        $this->loop->delay($seconds, function () use ($fiber) {
            if (!$fiber->isTerminated()) {
                $fiber->resume();
            }
        });
        
        \Fiber::suspend();
    }
    
    public function cancelAll(): void
    {
        foreach ($this->fibers as $fiber) {
            $fiber->cancel();
        }
        
        $this->fibers = [];
    }
    
    public function getActiveCount(): int
    {
        return count($this->fibers);
    }
    
    public function setMaxConcurrent(int $max): void
    {
        $this->maxConcurrent = $max;
    }
    
    public function waitAll(): void
    {
        while (!empty($this->fibers)) {
            $this->loop->tick();
            usleep(1000);
        }
    }
}