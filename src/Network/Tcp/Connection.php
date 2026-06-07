<?php

declare(strict_types=1);

namespace Fynn\Network\Tcp;

use Fynn\Core\EventLoop\EventLoop;
use Fynn\Promise\Promise;
use Fynn\Promise\Deferred;
use Fynn\Stream\Socket\SocketStream;
use Fynn\Stream\Contract\StreamInterface;
use Fynn\Concurrency\Cancellation\CancellationToken;

class Connection
{
    private SocketStream $stream;
    private EventLoop $loop;
    private bool $closed = false;
    private string $remoteAddress;
    private string $localAddress;
    
    private array $closeCallbacks = [];
    
    private array $dataCallbacks = [];
    
    public function __construct(EventLoop $loop, SocketStream $stream)
    {
        $this->loop = $loop;
        $this->stream = $stream;
        
        $this->remoteAddress = $stream->getRemoteAddress() ?? 'unknown';
        $this->localAddress = $stream->getLocalAddress() ?? 'unknown';
        
        $this->stream->onData(function ($data) {
            foreach ($this->dataCallbacks as $callback) {
                $callback($data, $this);
            }
        });
        
        $this->stream->onClose(function () {
            $this->handleClose();
        });
    }
    
    public function read(int $length = 8192): Promise
    {
        return $this->stream->read($length);
    }
    
    public function write(string $data): Promise
    {
        return $this->stream->write($data);
    }
    
    public function end(): Promise
    {
        return $this->stream->end();
    }
    
    public function close(): void
    {
        if ($this->closed) {
            return;
        }
        
        $this->closed = true;
        $this->stream->close();
        $this->handleClose();
    }
    
    private function handleClose(): void
    {
        $this->closed = true;
        
        foreach ($this->closeCallbacks as $callback) {
            $callback($this);
        }
    }
    
    public function isClosed(): bool
    {
        return $this->closed || $this->stream->isClosed();
    }
    
    public function isConnected(): bool
    {
        return !$this->closed && $this->stream->isReadable();
    }
    
    public function onClose(callable $callback): void
    {
        $this->closeCallbacks[] = $callback;
    }
    
    public function onData(callable $callback): void
    {
        $this->dataCallbacks[] = $callback;
    }
    
    public function getRemoteAddress(): string
    {
        return $this->remoteAddress;
    }
    
    public function getLocalAddress(): string
    {
        return $this->localAddress;
    }
    
    public function getStream(): SocketStream
    {
        return $this->stream;
    }
}