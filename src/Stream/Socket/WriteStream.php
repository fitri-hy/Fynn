<?php

declare(strict_types=1);

namespace Fynn\Stream\Socket;

use Fynn\Core\EventLoop\EventLoop;
use Fynn\Promise\Promise;
use Fynn\Promise\Deferred;
use Fynn\Exception\StreamException;
use Fynn\Stream\Buffer\BackpressureBuffer;

class WriteStream
{
    private EventLoop $loop;
    private $resource;
    private bool $closed = false;
    private bool $writing = false;
    
    private BackpressureBuffer $buffer;
    
    private array $pendingWrites = [];
    
    private array $drainCallbacks = [];
    
    private array $closeCallbacks = [];
    
    private array $errorCallbacks = [];
    
    private int $highWaterMark = 65536; // 64KB
    private int $lowWaterMark = 16384; // 16KB
    
    public function __construct(EventLoop $loop, $resource)
    {
        $this->loop = $loop;
        $this->resource = $resource;
        $this->buffer = new BackpressureBuffer($this->highWaterMark, $this->lowWaterMark);
    }
    
    public function write(string $data): Promise
    {
        if ($this->closed) {
            return Promise::reject(new StreamException('Cannot write to closed stream'), $this->loop);
        }
        
        $deferred = new Deferred($this->loop);
        
        $this->buffer->push($data);
        $this->pendingWrites[] = $deferred;
        
        if (!$this->writing) {
            $this->startWriting();
        }
        
        return $deferred->promise();
    }
    
    private function startWriting(): void
    {
        if ($this->closed || !is_resource($this->resource)) {
            return;
        }
        
        $this->writing = true;
        
        $this->loop->addWriteStream($this->resource, function ($stream) {
            $this->handleWrite($stream);
        });
    }
    
    private function handleWrite($stream): void
    {
        if ($this->closed || !is_resource($stream)) {
            return;
        }
        
        $data = $this->buffer->shift();
        
        if ($data === null) {
            if ($this->buffer->isEmpty()) {
                $this->loop->removeWriteStream($stream);
                $this->writing = false;
                
                $this->handleDrain();
            }
            return;
        }
        
        $written = @fwrite($stream, $data);
        
        if ($written === false) {
            $this->handleError(new StreamException('Write failed'));
            return;
        }
        
        if ($written < strlen($data)) {
            $remaining = substr($data, $written);
            $this->buffer->unshift($remaining);
        }
        
        if (!empty($this->pendingWrites)) {
            $deferred = array_shift($this->pendingWrites);
            $deferred->resolve($written);
        }
        
        if ($this->buffer->getSize() < $this->lowWaterMark) {
            $this->handleDrain();
        }
    }
    
    private function handleDrain(): void
    {
        $callbacks = $this->drainCallbacks;
        $this->drainCallbacks = [];
        
        foreach ($callbacks as $callback) {
            $callback();
        }
    }
    
    public function end(): Promise
    {
        $deferred = new Deferred($this->loop);
        
        if (!$this->closed) {
            $this->close();
        }
        
        $deferred->resolve(null);
        return $deferred->promise();
    }
    
    public function close(): void
    {
        if ($this->closed) {
            return;
        }
        
        $this->closed = true;
        $this->writing = false;
        
        if (is_resource($this->resource)) {
            $this->loop->removeWriteStream($this->resource);
        }
        
        foreach ($this->pendingWrites as $deferred) {
            $deferred->reject(new StreamException('Stream closed'));
        }
        $this->pendingWrites = [];
        
        $this->buffer->clear();
        
        foreach ($this->closeCallbacks as $callback) {
            $callback();
        }
    }
    
    public function isWritable(): bool
    {
        return !$this->closed && is_resource($this->resource);
    }
    
    public function isClosed(): bool
    {
        return $this->closed;
    }
    
    public function onDrain(callable $callback): void
    {
        $this->drainCallbacks[] = $callback;
    }
    
    public function onClose(callable $callback): void
    {
        $this->closeCallbacks[] = $callback;
    }
    
    public function onError(callable $callback): void
    {
        $this->errorCallbacks[] = $callback;
    }
    
    public function getBuffer(): BackpressureBuffer
    {
        return $this->buffer;
    }
    
    public function getResource()
    {
        return $this->resource;
    }
    
    public function setWaterMarks(int $high, int $low): void
    {
        $this->highWaterMark = $high;
        $this->lowWaterMark = $low;
        $this->buffer->setWaterMarks($high, $low);
    }
    
    private function handleError(\Throwable $error): void
    {
        foreach ($this->errorCallbacks as $callback) {
            $callback($error);
        }
    }
}