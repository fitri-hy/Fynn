<?php

declare(strict_types=1);

namespace Fynn\Http\Client;

use Fynn\Core\EventLoop\EventLoop;
use Fynn\Promise\Promise;
use Fynn\Promise\Deferred;
use Fynn\Stream\StreamFactory;
use Fynn\Network\Tcp\Connector;
use Fynn\Http\HttpException;

class HttpClient
{
    private EventLoop $loop;
    private Connector $connector;
    private StreamFactory $streamFactory;
    
    private array $connections = [];
    
    private int $maxConnections = 10;
    private float $keepAliveTimeout = 30.0;
    
    public function __construct(EventLoop $loop, Connector $connector, StreamFactory $streamFactory)
    {
        $this->loop = $loop;
        $this->connector = $connector;
        $this->streamFactory = $streamFactory;
    }
    
    public function get(string $url, array $headers = [], float $timeout = 30.0): Promise
    {
        $request = new Request('GET', $url, $headers, null, $timeout);
        return $this->send($request);
    }
    
    public function post(string $url, array $headers = [], ?string $body = null, float $timeout = 30.0): Promise
    {
        $request = new Request('POST', $url, $headers, $body, $timeout);
        return $this->send($request);
    }
    
    public function put(string $url, array $headers = [], ?string $body = null, float $timeout = 30.0): Promise
    {
        $request = new Request('PUT', $url, $headers, $body, $timeout);
        return $this->send($request);
    }
    
    public function delete(string $url, array $headers = [], float $timeout = 30.0): Promise
    {
        $request = new Request('DELETE', $url, $headers, null, $timeout);
        return $this->send($request);
    }
    
    public function head(string $url, array $headers = [], float $timeout = 30.0): Promise
    {
        $request = new Request('HEAD', $url, $headers, null, $timeout);
        return $this->send($request);
    }
    
    public function send(Request $request): Promise
    {
        $deferred = new Deferred($this->loop);
        
        $this->getConnection($request)->then(
            function ($stream) use ($request, $deferred) {
                $pending = new PendingRequest($this->loop, $request, $stream);
                
                $pending->getPromise()->then(
                    function (Response $response) use ($deferred, $stream, $request) {
                        $this->releaseConnection($request->getHost(), $request->getPort(), $stream);
                        $deferred->resolve($response);
                    },
                    function (\Throwable $error) use ($deferred) {
                        $deferred->reject($error);
                    }
                );
            },
            function (\Throwable $error) use ($deferred) {
                $deferred->reject(new HttpException(
                    'Failed to create HTTP connection: ' . $error->getMessage(),
                    0,
                    $error
                ));
            }
        );
        
        return $deferred->promise();
    }
    
    private function getConnection(Request $request): Promise
    {
        $connectionKey = $request->getHost() . ':' . $request->getPort();
        
        if (isset($this->connections[$connectionKey])) {
            $connection = $this->connections[$connectionKey];
            
            if (time() - $connection['lastUsed'] < $this->keepAliveTimeout) {
                return Promise::resolve($connection['stream'], $this->loop);
            }
            
            $connection['stream']->close();
            unset($this->connections[$connectionKey]);
        }
        
        $deferred = new Deferred($this->loop);
        
        if (count($this->connections) >= $this->maxConnections) {
            $oldestKey = null;
            $oldestTime = PHP_FLOAT_MAX;
            
            foreach ($this->connections as $key => $conn) {
                if ($conn['lastUsed'] < $oldestTime) {
                    $oldestTime = $conn['lastUsed'];
                    $oldestKey = $key;
                }
            }
            
            if ($oldestKey !== null) {
                $this->connections[$oldestKey]['stream']->close();
                unset($this->connections[$oldestKey]);
            }
        }
        
        $this->connector->connect($request->getHost(), $request->getPort())->then(
            function ($stream) use ($deferred, $connectionKey, $request) {
                $this->connections[$connectionKey] = [
                    'stream' => $stream,
                    'lastUsed' => time(),
                ];
                $deferred->resolve($stream);
            },
            function (\Throwable $error) use ($deferred) {
                $deferred->reject($error);
            }
        );
        
        return $deferred->promise();
    }
    
    private function releaseConnection(string $host, int $port, $stream): void
    {
        $connectionKey = $host . ':' . $port;
        
        if (isset($this->connections[$connectionKey])) {
            $this->connections[$connectionKey]['lastUsed'] = time();
        }
    }
    
    public function setMaxConnections(int $max): void
    {
        $this->maxConnections = $max;
    }
    
    public function setKeepAliveTimeout(float $timeout): void
    {
        $this->keepAliveTimeout = $timeout;
    }
    
    public function closeAll(): void
    {
        foreach ($this->connections as $connection) {
            $connection['stream']->close();
        }
        
        $this->connections = [];
    }
}