<?php

declare(strict_types=1);

namespace Fynn\Stream\Socket;

use Fynn\Core\EventLoop\EventLoop;
use Fynn\Promise\Promise;
use Fynn\Promise\Deferred;
use Fynn\Exception\StreamException;
use Fynn\Stream\Contract\StreamInterface;

class ReadStream
{
    private EventLoop $loop;
    private $resource;
    private bool $closed = false;
    private bool $reading = false;
    
    private array $pendingReads = [];
    
    private string $buffer = '';
    
    private array $closeCallbacks = [];
    
    private array $errorCallbacks = [];
    
    private array $dataCallbacks = [];
    
    public function __construct(EventLoop $loop, $resource)
    {
        $this->loop = $loop;
        $this->resource = $resource;
        
        $this->startReading();
    }
    
    private function startReading(): void
    {
        if ($this->closed || !is_resource($this->resource)) {
            return;
        }
        
        $this->reading = true;
        
        $this->loop->addReadStream($this->resource, function ($stream) {
            $this->handleData($stream);
        });
    }
    
    private function handleData($stream): void
    {
        if ($this->closed || !is_resource($stream)) {
            return;
        }
        
        $data = @fread($stream, 8192);
        
        if ($data === false || $data === '') {
            if (feof($stream)) {
                $this->close();
            }
            return;
        }
        
        $this->buffer .= $data;
        
        while (!empty($this->pendingReads) && strlen($this->buffer) > 0) {
            $deferred = array_shift($this->pendingReads);
            $chunk = $this->buffer;
            $this->buffer = '';
            $deferred->resolve($chunk);
        }
        
        foreach ($this->dataCallbacks as $callback) {
            $callback($data);
        }
    }
    
    public function read(int $length = 8192): Promise
    {
        if ($this->closed) {
            return Promise::reject(new StreamException('Cannot read from closed stream'), $this->loop);
        }
        
        $deferred = new Deferred($this->loop);
        
        if (strlen($this->buffer) > 0) {
            $chunk = substr($this->buffer, 0, $length);
            $this->buffer = substr($this->buffer, $length);
            $deferred->resolve($chunk);
        } else {
            $this->pendingReads[] = $deferred;
        }
        
        return $deferred->promise();
    }
    
    public function onData(callable $callback): void
    {
        $this->dataCallbacks[] = $callback;
    }
    
    public function close(): void
    {
        if ($this->closed) {
            return;
        }
        
        $this->closed = true;
        $this->reading = false;
        
        if (is_resource($this->resource)) {
            $this->loop->removeReadStream($this->resource);
        }
        
        foreach ($this->pendingReads as $deferred) {
            $deferred->reject(new StreamException('Stream closed'));
        }
        $this->pendingReads = [];
        
        foreach ($this->closeCallbacks as $callback) {
            $callback();
        }
    }
    
    public function isReadable(): bool
    {
        return !$this->closed && is_resource($this->resource);
    }
    
    public function isClosed(): bool
    {
        return $this->closed;
    }
    
    public function onClose(callable $callback): void
    {
        $this->closeCallbacks[] = $callback;
    }
    
    public function onError(callable $callback): void
    {
        $this->errorCallbacks[] = $callback;
    }
    
    public function getBuffer(): string
    {
        return $this->buffer;
    }
    
    public function getResource()
    {
        return $this->resource;
    }
}