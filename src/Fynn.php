<?php

declare(strict_types=1);

namespace Fynn;

use Fynn\Core\Bootstrap;
use Fynn\Core\EventLoop\EventLoop;
use Fynn\Promise\Promise;
use Fynn\Http\Client\HttpClient;
use Fynn\Network\Tcp\TcpClient;
use Fynn\Network\Tcp\TcpServer;
use Fynn\Concurrency\Fiber\FiberScheduler;
use Fynn\Concurrency\Cancellation\CancellationToken;

class Fynn
{
    private static ?Fynn $instance = null;
    private Bootstrap $bootstrap;
    
    public function __construct()
    {
        $this->bootstrap = Bootstrap::getInstance();
    }
    
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public static function init(): self
    {
        return self::getInstance();
    }
    
    public static function loop(): EventLoop
    {
        return self::getInstance()->bootstrap->getEventLoop();
    }
    
    public static function run(): void
    {
        self::loop()->run();
    }
    
    public static function stop(): void
    {
        self::loop()->stop();
    }
    
    public static function promise(): Promise
    {
        return new Promise(self::loop());
    }
    
	public static function resolve(mixed $value = null): Promise
	{
		$promise = new Promise(self::loop());
		$promise->resolve($value);
		return $promise;
	}

	public static function reject(\Throwable $reason): Promise
	{
		$promise = new Promise(self::loop());
		$promise->reject($reason);
		return $promise;
	}
    
	public static function all(array $promises): Promise
	{
		return Promise::all($promises, self::loop());
	}

	public static function any(array $promises): Promise
	{
		return Promise::any($promises, self::loop());
	}
    
    public static function http(): HttpClient
    {
        return self::getInstance()->bootstrap->getHttpClient();
    }
    
    public static function tcpClient(): TcpClient
    {
        return new TcpClient(
            self::loop(),
            self::getInstance()->bootstrap->getStreamFactory()
        );
    }
    
    public static function tcpServer(): TcpServer
    {
        return new TcpServer(
            self::loop(),
            self::getInstance()->bootstrap->getStreamFactory()
        );
    }
    
    public static function fiber(): FiberScheduler
    {
        return self::getInstance()->bootstrap->getFiberScheduler();
    }
    
    public static function cancellationToken(): CancellationToken
    {
        return new CancellationToken();
    }
    
    public static function defer(callable $callback): void
    {
        self::loop()->defer($callback);
    }
    
    public static function delay(float $seconds, callable $callback): string
    {
        return self::loop()->delay($seconds, $callback);
    }
    
    public static function repeat(float $interval, callable $callback): string
    {
        return self::loop()->repeat($interval, $callback);
    }
    
    public static function cancelTimer(string $timerId): void
    {
        self::loop()->cancelTimer($timerId);
    }
    
    public static function version(): string
    {
        return '1.0.0';
    }
    
    public static function reset(): void
    {
        self::$instance = null;
        Bootstrap::reset();
        EventLoop::reset();
    }
}