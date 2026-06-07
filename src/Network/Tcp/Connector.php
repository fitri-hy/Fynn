<?php

declare(strict_types=1);

namespace Fynn\Network\Tcp;

use Fynn\Core\EventLoop\EventLoop;
use Fynn\Promise\Promise;
use Fynn\Promise\Deferred;
use Fynn\Stream\StreamFactory;
use Fynn\Stream\Contract\StreamInterface;
use Fynn\Network\NetworkException;
use Fynn\Network\Dns\DnsResolver;

class Connector
{
    private EventLoop $loop;
    private StreamFactory $streamFactory;
    private DnsResolver $dnsResolver;
    
    public function __construct(EventLoop $loop, StreamFactory $streamFactory)
    {
        $this->loop = $loop;
        $this->streamFactory = $streamFactory;
        $this->dnsResolver = new DnsResolver($loop);
    }
    
    public function connect(string $host, int $port, float $timeout = 30.0): Promise
    {
        $deferred = new Deferred($this->loop);
        
        $this->dnsResolver->resolve($host)->then(
            function (string $ip) use ($deferred, $host, $port, $timeout) {
                $this->doConnect($ip, $port, $timeout, $deferred);
            },
            function (\Throwable $error) use ($deferred, $host, $port) {
                $deferred->reject(new NetworkException(
                    "DNS resolution failed for {$host}:{$port}",
                    0,
                    $error,
                    $host,
                    $port
                ));
            }
        );
        
        return $deferred->promise();
    }
    
    private function doConnect(string $ip, int $port, float $timeout, Deferred $deferred): void
    {
        $socket = @stream_socket_client(
            "tcp://{$ip}:{$port}",
            $errno,
            $errstr,
            $timeout,
            STREAM_CLIENT_CONNECT | STREAM_CLIENT_ASYNC_CONNECT
        );
        
        if (!$socket) {
            $deferred->reject(new NetworkException(
                "Connection failed to {$ip}:{$port}: {$errstr} ({$errno})",
                0,
                null,
                $ip,
                $port
            ));
            return;
        }
        
        stream_set_blocking($socket, false);
        
		$timerId = $this->loop->addWriteStream(
			$socket,
			function ($stream) use ($deferred, $socket, $ip, $port) {

				$this->loop->removeWriteStream($socket);

				if (!is_resource($stream)) {
					$deferred->reject(new NetworkException(
						"Connection failed to {$ip}:{$port}"
					));
					return;
				}

				$meta = stream_get_meta_data($socket);

				if (!empty($meta['timed_out']) || !empty($meta['eof']) || !$meta['stream_type']) {
					$deferred->reject(new NetworkException(
						"Connection failed to {$ip}:{$port}"
					));
					return;
				}

				$stream = $this->streamFactory->createSocketStream($socket);
				$deferred->resolve($stream);
			}
		);
        
        $this->loop->delay($timeout, function () use ($deferred, $socket, $timerId, $ip, $port) {
            if ($deferred->isPending()) {
                $this->loop->removeWriteStream($socket);
                $deferred->reject(new NetworkException(
                    "Connection timeout to {$ip}:{$port}",
                    0,
                    null,
                    $ip,
                    $port
                ));
            }
        });
    }
}