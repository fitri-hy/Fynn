<?php

declare(strict_types=1);

namespace Fynn\Core\EventLoop;

use Fynn\Promise\Promise;
use Fynn\Exception\AsyncException;
use Fynn\Exception\TimeoutException;

class EventLoop implements EventLoopInterface
{
    private static ?EventLoop $instance = null;
    
    private LoopState $state;
    private Selector $selector;
    private bool $running = false;
    
    public function __construct()
    {
        $this->state = new LoopState();
        $this->selector = new Selector();
    }
    
    public static function create(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public static function reset(): void
    {
        self::$instance = null;
    }
    
    public function run(): void
    {
        if ($this->running) {
            throw new AsyncException('Event loop is already running');
        }
        
        $this->running = true;
        $this->state->setRunning(true);
        $this->state->resetStopped();
        
        while ($this->running && !$this->state->isStopped()) {
            $this->tick();
        }
        
        $this->running = false;
        $this->state->setRunning(false);
    }
    
    public function stop(): void
    {
        $this->running = false;
        $this->state->stop();
    }
    
    public function isRunning(): bool
    {
        return $this->running;
    }
    
    public function tick(): void
    {
        $this->processMicrotasks();
        
        $this->processTimers();
        
        $this->processStreams();
        
        $this->processFutureCallbacks();
        
        if (!$this->state->hasPendingOperations() && $this->running) {
            usleep(10000);
        }
    }
    
    private function processMicrotasks(): void
    {
        $microtasks = $this->state->getMicrotasks();
        foreach ($microtasks as $callback) {
            try {
                $callback();
            } catch (\Throwable $e) {
                $this->handleException($e);
            }
        }
    }
    
    private function processTimers(): void
    {
        $now = $this->state->now();
        $timers = $this->state->getTimers();
        
        foreach ($timers as $timerId => $timerData) {
            $timeElapsed = $now - $timerData['lastExecution'];
            
            if ($timeElapsed >= $timerData['delay']) {
                try {
                    ($timerData['callback'])();
                } catch (\Throwable $e) {
                    $this->handleException($e);
                }
                
                if (isset($timerData['repeat']) && $timerData['repeat']) {
                    $this->state->updateTimerExecutionTime($timerId);
                } else {
                    $this->state->removeTimer($timerId);
                }
            }
        }
    }
    
    private function processStreams(): void
    {
        $readStreams = $this->state->getReadStreams();
        $writeStreams = $this->state->getWriteStreams();
        
        if (empty($readStreams) && empty($writeStreams)) {
            return;
        }
        
        try {
            $result = $this->selector->select($readStreams, $writeStreams, 0.0);
            
            foreach ($result['read'] as $stream) {
                $this->state->addMicrotask(function () use ($stream) {
                    $this->handleStreamEvent($stream, 'read');
                });
            }
            
            foreach ($result['write'] as $stream) {
                $this->state->addMicrotask(function () use ($stream) {
                    $this->handleStreamEvent($stream, 'write');
                });
            }
        } catch (AsyncException $e) {
            $this->handleException($e);
        }
    }
    
    private function handleStreamEvent(mixed $stream, string $type): void
    {
        if ($type === 'read') {
            foreach ($this->state->getReadStreams() as $data) {
                if (isset($data['stream']) && $data['stream'] === $stream) {
                    try {
                        ($data['callback'])($stream);
                    } catch (\Throwable $e) {
                        $this->handleException($e);
                    }
                    break;
                }
            }
        } else {
            foreach ($this->state->getWriteStreams() as $data) {
                if (isset($data['stream']) && $data['stream'] === $stream) {
                    try {
                        ($data['callback'])($stream);
                    } catch (\Throwable $e) {
                        $this->handleException($e);
                    }
                    break;
                }
            }
        }
    }
    
    private function processFutureCallbacks(): void
    {
        $callbacks = $this->state->getFutureCallbacks();
        foreach ($callbacks as $callback) {
            try {
                ($callback)();
            } catch (\Throwable $e) {
                $this->handleException($e);
            }
        }
    }
    
    private function handleException(\Throwable $e): void
    {
        error_log('Fynn EventLoop Error: ' . $e->getMessage());
    }
    
    public function defer(callable $callback): void
    {
        $this->state->addMicrotask($callback);
    }
    
    public function delay(float $seconds, callable $callback): string
    {
        return $this->state->addTimer($seconds, $callback, false);
    }
    
    public function repeat(float $interval, callable $callback): string
    {
        return $this->state->addTimer($interval, $callback, true);
    }
    
    public function cancelTimer(string $timerId): void
    {
        $this->state->cancelTimer($timerId);
    }
    
    public function addReadStream(mixed $stream, callable $callback): void
    {
        $this->state->addReadStream($stream, $callback);
    }
    
    public function addWriteStream(mixed $stream, callable $callback): void
    {
        $this->state->addWriteStream($stream, $callback);
    }
    
    public function removeReadStream(mixed $stream): void
    {
        $this->state->removeReadStream($stream);
    }
    
    public function removeWriteStream(mixed $stream): void
    {
        $this->state->removeWriteStream($stream);
    }
    
    public function futureTick(callable $callback): void
    {
        $this->state->addFutureCallback($callback);
    }
    
    public function now(): float
    {
        return $this->state->now();
    }
    
    public function loop(): self
    {
        return $this;
    }
}