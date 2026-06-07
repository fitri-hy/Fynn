<?php

declare(strict_types=1);

namespace Fynn\Stream;

use Fynn\Core\EventLoop\EventLoop;
use Fynn\Stream\Socket\SocketStream;
use Fynn\Stream\Socket\ReadStream;
use Fynn\Stream\Socket\WriteStream;
use Fynn\Promise\Promise;
use Fynn\Promise\Deferred;
use Fynn\Exception\StreamException;

class StreamFactory
{
    private EventLoop $loop;
    
    public function __construct(EventLoop $loop)
    {
        $this->loop = $loop;
    }
    
    public function createSocketStream($resource): SocketStream
    {
        if (!is_resource($resource)) {
            throw new StreamException('Invalid resource provided for socket stream');
        }
        
        stream_set_blocking($resource, false);
        stream_set_read_buffer($resource, 0);
        stream_set_write_buffer($resource, 0);
        
        return new SocketStream($this->loop, $resource);
    }
    
    public function createReadStream($resource): ReadStream
    {
        if (!is_resource($resource)) {
            throw new StreamException('Invalid resource provided for read stream');
        }
        
        stream_set_blocking($resource, false);
        
        return new ReadStream($this->loop, $resource);
    }
    
    public function createWriteStream($resource): WriteStream
    {
        if (!is_resource($resource)) {
            throw new StreamException('Invalid resource provided for write stream');
        }
        
        stream_set_blocking($resource, false);
        
        return new WriteStream($this->loop, $resource);
    }
    
    public function createServer(int $port, string $host = '0.0.0.0'): Promise
    {
        $deferred = new Deferred($this->loop);
        
        $this->loop->futureTick(function () use ($deferred, $port, $host) {
            try {
                $server = stream_socket_server(
                    "tcp://{$host}:{$port}",
                    $errno,
                    $errstr,
                    STREAM_SERVER_BIND | STREAM_SERVER_LISTEN
                );
                
                if (!$server) {
                    $deferred->reject(new StreamException("Failed to create server: {$errstr} ({$errno})"));
                    return;
                }
                
                stream_set_blocking($server, false);
                
                $deferred->resolve($server);
            } catch (\Throwable $e) {
                $deferred->reject(new StreamException('Failed to create server: ' . $e->getMessage(), 0, $e));
            }
        });
        
        return $deferred->promise();
    }
}