<?php

declare(strict_types=1);

namespace Fynn\Stream\Socket;

use Fynn\Core\EventLoop\EventLoop;
use Fynn\Promise\Promise;
use Fynn\Promise\Deferred;
use Fynn\Stream\Contract\StreamInterface;
use Fynn\Exception\StreamException;

class SocketStream implements StreamInterface
{
    private EventLoop $loop;
    private $resource;
    private ReadStream $reader;
    private WriteStream $writer;
    private bool $closed = false;
    
    private array $closeCallbacks = [];
    
    private array $errorCallbacks = [];
    
    public function __construct(EventLoop $loop, $resource)
    {
        $this->loop = $loop;
        $this->resource = $resource;
        $this->reader = new ReadStream($loop, $resource);
        $this->writer = new WriteStream($loop, $resource);
        
        $this->reader->onClose(function () {
            $this->handleClose();
        });
        
        $this->writer->onClose(function () {
            $this->handleClose();
        });
    }
    
    public function read(int $length = 8192): Promise
    {
        return $this->reader->read($length);
    }
    
    public function write(string $data): Promise
    {
        return $this->writer->write($data);
    }
    
    public function end(): Promise
    {
        return $this->writer->end();
    }
    
    public function close(): void
    {
        if ($this->closed) {
            return;
        }
        
        $this->closed = true;
        $this->reader->close();
        $this->writer->close();
        
        if (is_resource($this->resource)) {
            fclose($this->resource);
        }
        
        $this->handleClose();
    }
    
    private function handleClose(): void
    {
        if ($this->closed) {
            return;
        }
        
        $this->closed = true;
        
        foreach ($this->closeCallbacks as $callback) {
            $callback();
        }
    }
    
    public function isReadable(): bool
    {
        return $this->reader->isReadable();
    }
    
    public function isWritable(): bool
    {
        return $this->writer->isWritable();
    }
    
    public function isClosed(): bool
    {
        return $this->closed || $this->reader->isClosed() || $this->writer->isClosed();
    }
    
    public function onClose(callable $callback): void
    {
        $this->closeCallbacks[] = $callback;
    }
    
    public function onError(callable $callback): void
    {
        $this->errorCallbacks[] = $callback;
        $this->reader->onError($callback);
        $this->writer->onError($callback);
    }
    
    public function onDrain(callable $callback): void
    {
        $this->writer->onDrain($callback);
    }
    
    public function onData(callable $callback): void
    {
        $this->reader->onData($callback);
    }
    
    public function getBuffer(): string
    {
        return $this->reader->getBuffer();
    }
    
    public function getWriteBuffer()
    {
        return $this->writer->getBuffer();
    }
    
    public function getReader(): ReadStream
    {
        return $this->reader;
    }
    
    public function getWriter(): WriteStream
    {
        return $this->writer;
    }
    
    public function getResource()
    {
        return $this->resource;
    }
    
    public function getRemoteAddress(): ?string
    {
        if (!is_resource($this->resource)) {
            return null;
        }
        
        $name = @stream_socket_get_name($this->resource, true);
        return $name !== false ? $name : null;
    }
    
    public function getLocalAddress(): ?string
    {
        if (!is_resource($this->resource)) {
            return null;
        }
        
        $name = @stream_socket_get_name($this->resource, false);
        return $name !== false ? $name : null;
    }
}