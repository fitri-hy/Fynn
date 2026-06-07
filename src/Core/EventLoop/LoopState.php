<?php

declare(strict_types=1);

namespace Fynn\Core\EventLoop;

use Fynn\Promise\Promise;

class LoopState
{
    private bool $running = false;
    private bool $stopped = false;
    private float $startTime;
    
    private array $timers = [];
    
    private array $readStreams = [];
    
    private array $writeStreams = [];
    
    private array $microtasks = [];
    
    private array $futureCallbacks = [];
    
    private int $timerCounter = 0;
    private int $streamIdCounter = 0;
    
    public function __construct()
    {
        $this->startTime = microtime(true);
    }
    
    public function isRunning(): bool
    {
        return $this->running;
    }
    
    public function setRunning(bool $running): void
    {
        $this->running = $running;
    }
    
    public function isStopped(): bool
    {
        return $this->stopped;
    }
    
    public function stop(): void
    {
        $this->stopped = true;
    }
    
    public function resetStopped(): void
    {
        $this->stopped = false;
    }
    
    public function getStartTime(): float
    {
        return $this->startTime;
    }
    
    public function now(): float
    {
        return microtime(true) - $this->startTime;
    }
    
    public function addTimer(float $delay, callable $callback, bool $repeat = false): string
    {
        $timerId = 'timer_' . ++$this->timerCounter;
        
        $this->timers[$timerId] = [
            'callback' => $callback,
            'interval' => $delay,
            'lastExecution' => $this->now(),
            'repeat' => $repeat,
            'delay' => $delay,
        ];
        
        return $timerId;
    }
    
    public function cancelTimer(string $timerId): void
    {
        unset($this->timers[$timerId]);
    }
    
    public function getTimers(): array
    {
        return $this->timers;
    }
    
    public function removeTimer(string $timerId): void
    {
        unset($this->timers[$timerId]);
    }
    
    public function updateTimerExecutionTime(string $timerId): void
    {
        if (isset($this->timers[$timerId])) {
            $this->timers[$timerId]['lastExecution'] = $this->now();
        }
    }
    
    public function addReadStream(mixed $stream, callable $callback): int
    {
        $id = ++$this->streamIdCounter;
        $this->readStreams[$id] = ['stream' => $stream, 'callback' => $callback];
        return $id;
    }
    
    public function addWriteStream(mixed $stream, callable $callback): int
    {
        $id = ++$this->streamIdCounter;
        $this->writeStreams[$id] = ['stream' => $stream, 'callback' => $callback];
        return $id;
    }
    
    public function removeReadStream(mixed $stream): void
    {
        foreach ($this->readStreams as $id => $data) {
            if ($data['stream'] === $stream) {
                unset($this->readStreams[$id]);
            }
        }
    }
    
    public function removeWriteStream(mixed $stream): void
    {
        foreach ($this->writeStreams as $id => $data) {
            if ($data['stream'] === $stream) {
                unset($this->writeStreams[$id]);
            }
        }
    }
    
    public function getReadStreams(): array
    {
        return array_values($this->readStreams);
    }
    
    public function getWriteStreams(): array
    {
        return array_values($this->writeStreams);
    }
    
    public function addMicrotask(callable $callback): void
    {
        $this->microtasks[] = $callback;
    }
    
    public function getMicrotasks(): array
    {
        $tasks = $this->microtasks;
        $this->microtasks = [];
        return $tasks;
    }
    
    public function addFutureCallback(callable $callback): void
    {
        $this->futureCallbacks[] = $callback;
    }
    
    public function getFutureCallbacks(): array
    {
        $callbacks = $this->futureCallbacks;
        $this->futureCallbacks = [];
        return $callbacks;
    }
    
    public function hasPendingOperations(): bool
    {
        return !empty($this->timers) || 
               !empty($this->readStreams) || 
               !empty($this->writeStreams) || 
               !empty($this->microtasks) || 
               !empty($this->futureCallbacks);
    }
    
    public function cleanup(): void
    {
        $this->timers = [];
        $this->readStreams = [];
        $this->writeStreams = [];
        $this->microtasks = [];
        $this->futureCallbacks = [];
    }
}