<?php

declare(strict_types=1);

namespace Fynn\Core\Scheduler;

use Fynn\Core\EventLoop\EventLoop;

class TaskScheduler
{
    private EventLoop $loop;
    private MicrotaskQueue $microtaskQueue;
    
    private array $timers = [];
    
    public function __construct(EventLoop $loop)
    {
        $this->loop = $loop;
        $this->microtaskQueue = new MicrotaskQueue($loop);
    }
    
    public function schedule(callable $task, int $priority = 10): void
    {
        $this->microtaskQueue->enqueue($task, $priority);
    }
    
    public function scheduleDelayed(float $delay, callable $task): Timer
    {
        $timer = new Timer($this->loop, $delay, $task, false);
        $this->timers[$timer->getId()] = $timer;
        return $timer;
    }
    
    public function scheduleRepeating(float $interval, callable $task): Timer
    {
        $timer = new Timer($this->loop, $interval, $task, true);
        $this->timers[$timer->getId()] = $timer;
        return $timer;
    }
    
    public function cancelTimer(Timer $timer): void
    {
        $timer->cancel();
        unset($this->timers[$timer->getId()]);
    }
    
    public function cancelAllTimers(): void
    {
        foreach ($this->timers as $timer) {
            $timer->cancel();
        }
        $this->timers = [];
    }
    
    public function getMicrotaskQueue(): MicrotaskQueue
    {
        return $this->microtaskQueue;
    }
    
    public function getLoop(): EventLoop
    {
        return $this->loop;
    }
}