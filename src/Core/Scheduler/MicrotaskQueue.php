<?php

declare(strict_types=1);

namespace Fynn\Core\Scheduler;

use Fynn\Core\EventLoop\EventLoop;

class MicrotaskQueue
{
    private EventLoop $loop;
    
    private array $queues = [];
    
    private int $priorityCounter = 10;
    
    public function __construct(EventLoop $loop)
    {
        $this->loop = $loop;
    }
    
    public function enqueue(callable $task, int $priority = 10): void
    {
        if (!isset($this->queues[$priority])) {
            $this->queues[$priority] = new \SplQueue();
        }
        
        $this->queues[$priority]->enqueue($task);
        $this->loop->defer(function () use ($priority) {
            $this->processQueue($priority);
        });
    }
    
    private function processQueue(int $priority): void
    {
        if (!isset($this->queues[$priority]) || $this->queues[$priority]->isEmpty()) {
            return;
        }
        
        $queue = $this->queues[$priority];
        $task = $queue->dequeue();
        
        if ($task !== null) {
            ($task)();
        }
        
        if (!$queue->isEmpty()) {
            $this->loop->defer(function () use ($priority) {
                $this->processQueue($priority);
            });
        }
    }
    
    public function isEmpty(int $priority = null): bool
    {
        if ($priority !== null) {
            return !isset($this->queues[$priority]) || $this->queues[$priority]->isEmpty();
        }
        
        foreach ($this->queues as $queue) {
            if (!$queue->isEmpty()) {
                return false;
            }
        }
        
        return true;
    }
    
    public function clear(int $priority = null): void
    {
        if ($priority !== null) {
            unset($this->queues[$priority]);
        } else {
            $this->queues = [];
        }
    }
}