<?php

declare(strict_types=1);

namespace Fynn\Network\Tcp;

use Fynn\Core\EventLoop\EventLoop;
use Fynn\Promise\Promise;
use Fynn\Promise\Deferred;
use Fynn\Stream\StreamFactory;
use Fynn\Network\NetworkException;

class TcpServer
{
    private EventLoop $loop;
    private StreamFactory $streamFactory;
    
    private $serverSocket = null;
    private bool $listening = false;
    private int $port;
    private string $host;
    
    private array $connections = [];
    
    private array $connectionCallbacks = [];
    
    private array $errorCallbacks = [];
    
    public function __construct(EventLoop $loop, StreamFactory $streamFactory)
    {
        $this->loop = $loop;
        $this->streamFactory = $streamFactory;
    }
    
    public function listen(int $port, string $host = '0.0.0.0'): Promise
    {
        $deferred = new Deferred($this->loop);
        
        $this->loop->futureTick(function () use ($deferred, $port, $host) {
            try {
                $this->serverSocket = stream_socket_server(
                    "tcp://{$host}:{$port}",
                    $errno,
                    $errstr,
                    STREAM_SERVER_BIND | STREAM_SERVER_LISTEN
                );
                
                if (!$this->serverSocket) {
                    $deferred->reject(new NetworkException(
                        "Failed to listen on {$host}:{$port}: {$errstr} ({$errno})",
                        0,
                        null,
                        $host,
                        $port
                    ));
                    return;
                }
                
                stream_set_blocking($this->serverSocket, false);
                
                $this->port = $port;
                $this->host = $host;
                $this->listening = true;
                
                $this->loop->addReadStream($this->serverSocket, function ($socket) {
                    $this->acceptConnection($socket);
                });
                
                $deferred->resolve($this->port);
            } catch (\Throwable $e) {
                $deferred->reject(new NetworkException(
                    "Failed to start server: {$e->getMessage()}",
                    0,
                    $e,
                    $host,
                    $port
                ));
            }
        });
        
        return $deferred->promise();
    }
    
    private function acceptConnection($socket): void
    {
        if (!$this->listening || !is_resource($socket)) {
            return;
        }
        
        $clientSocket = @stream_socket_accept($socket, 0);
        
        if (!$clientSocket) {
            return;
        }
        
        stream_set_blocking($clientSocket, false);
        
        $stream = $this->streamFactory->createSocketStream($clientSocket);
        $connection = new Connection($this->loop, $stream);
        
        $connection->onClose(function () use ($connection) {
            $this->removeConnection($connection);
        });
        
        $connectionId = spl_object_id($connection);
        $this->connections[$connectionId] = $connection;
        
        foreach ($this->connectionCallbacks as $callback) {
            $callback($connection);
        }
    }
    
    private function removeConnection(Connection $connection): void
    {
        $connectionId = spl_object_id($connection);
        unset($this->connections[$connectionId]);
    }
    
    public function onConnection(callable $callback): void
    {
        $this->connectionCallbacks[] = $callback;
    }
    
    public function onError(callable $callback): void
    {
        $this->errorCallbacks[] = $callback;
    }
    
    public function close(): void
    {
        if (!$this->listening) {
            return;
        }
        
        $this->listening = false;
        
        if (is_resource($this->serverSocket)) {
            $this->loop->removeReadStream($this->serverSocket);
            fclose($this->serverSocket);
            $this->serverSocket = null;
        }
        
        foreach ($this->connections as $connection) {
            $connection->close();
        }
        
        $this->connections = [];
    }
    
    public function isListening(): bool
    {
        return $this->listening;
    }
    
    public function getPort(): int
    {
        return $this->port;
    }
    
    public function getHost(): string
    {
        return $this->host;
    }
    
    public function getConnections(): array
    {
        return array_values($this->connections);
    }
    
    public function getConnectionCount(): int
    {
        return count($this->connections);
    }
}