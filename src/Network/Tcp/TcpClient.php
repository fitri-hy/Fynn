<?php

declare(strict_types=1);

namespace Fynn\Network\Tcp;

use Fynn\Core\EventLoop\EventLoop;
use Fynn\Promise\Promise;
use Fynn\Promise\Deferred;
use Fynn\Stream\StreamFactory;
use Fynn\Concurrency\Cancellation\CancellationToken;

class TcpClient
{
    private EventLoop $loop;
    private Connector $connector;
    private ?Connection $connection = null;
    
    public function __construct(EventLoop $loop, StreamFactory $streamFactory)
    {
        $this->loop = $loop;
        $this->connector = new Connector($loop, $streamFactory);
    }
    
    public function connect(string $host, int $port, float $timeout = 30.0): Promise
    {
        $deferred = new Deferred($this->loop);
        
        $this->connector->connect($host, $port, $timeout)->then(
            function (Connection $connection) use ($deferred) {
                $this->connection = $connection;
                $deferred->resolve($connection);
            },
            function (\Throwable $error) use ($deferred) {
                $deferred->reject($error);
            }
        );
        
        return $deferred->promise();
    }
    
    public function write(string $data): Promise
    {
        if ($this->connection === null || $this->connection->isClosed()) {
            return Promise::reject(new \RuntimeException('Not connected'));
        }
        
        return $this->connection->write($data);
    }
    
    public function read(int $length = 8192): Promise
    {
        if ($this->connection === null || $this->connection->isClosed()) {
            return Promise::reject(new \RuntimeException('Not connected'));
        }
        
        return $this->connection->read($length);
    }
    
    public function close(): void
    {
        if ($this->connection !== null) {
            $this->connection->close();
            $this->connection = null;
        }
    }
    
    public function isConnected(): bool
    {
        return $this->connection !== null && $this->connection->isConnected();
    }
    
    public function getConnection(): ?Connection
    {
        return $this->connection;
    }
}