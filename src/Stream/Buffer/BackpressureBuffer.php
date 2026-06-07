<?php

declare(strict_types=1);

namespace Fynn\Stream\Buffer;

class BackpressureBuffer extends Buffer
{
    private int $highWaterMark;
    private int $lowWaterMark;
    
    private array $drainCallbacks = [];
    
    private array $pressureCallbacks = [];
    
    private bool $isPaused = false;
    
    public function __construct(int $highWaterMark = 65536, int $lowWaterMark = 16384)
    {
        parent::__construct($highWaterMark * 2);
        $this->highWaterMark = $highWaterMark;
        $this->lowWaterMark = $lowWaterMark;
    }
    
    public function push(string $data): void
    {
        parent::push($data);
        
        if ($this->getSize() >= $this->highWaterMark && !$this->isPaused) {
            $this->isPaused = true;
            $this->notifyPressure(true);
        }
    }
    
    public function shift(int $length = null): ?string
    {
        $data = parent::shift($length);
        
        if ($this->isPaused && $this->getSize() <= $this->lowWaterMark) {
            $this->isPaused = false;
            $this->notifyDrain();
        }
        
        return $data;
    }
    
    public function isWritable(): bool
    {
        return !$this->isPaused;
    }
    
    public function isBackpressureActive(): bool
    {
        return $this->isPaused;
    }
    
    public function onDrain(callable $callback): void
    {
        $this->drainCallbacks[] = $callback;
    }
    
    public function onPressure(callable $callback): void
    {
        $this->pressureCallbacks[] = $callback;
    }
    
    private function notifyDrain(): void
    {
        foreach ($this->drainCallbacks as $callback) {
            $callback();
        }
    }
    
    private function notifyPressure(bool $high): void
    {
        foreach ($this->pressureCallbacks as $callback) {
            $callback($high);
        }
    }
    
    public function getHighWaterMark(): int
    {
        return $this->highWaterMark;
    }
    
    public function getLowWaterMark(): int
    {
        return $this->lowWaterMark;
    }
    
    public function setWaterMarks(int $high, int $low): void
    {
        $this->highWaterMark = $high;
        $this->lowWaterMark = $low;
        parent::setCapacity($high * 2);
    }
}