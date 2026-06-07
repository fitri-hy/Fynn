<?php

declare(strict_types=1);

namespace Fynn\Core;

use Fynn\Core\EventLoop\EventLoop;
use Fynn\Core\Scheduler\TaskScheduler;
use Fynn\Promise\Promise;
use Fynn\Stream\StreamFactory;
use Fynn\Network\Tcp\Connector;
use Fynn\Network\Dns\DnsResolver;
use Fynn\Http\Client\HttpClient;
use Fynn\Concurrency\Fiber\FiberScheduler;
use Fynn\Concurrency\Cancellation\CancellationToken;

class Bootstrap
{
    private static ?Bootstrap $instance = null;
    
    private EventLoop $eventLoop;
    private TaskScheduler $scheduler;
    private StreamFactory $streamFactory;
    private Connector $connector;
    private DnsResolver $dnsResolver;
    private ?HttpClient $httpClient = null;
    private ?FiberScheduler $fiberScheduler = null;
    
    public function __construct()
    {
        $this->eventLoop = EventLoop::create();
        $this->scheduler = new TaskScheduler($this->eventLoop);
        $this->streamFactory = new StreamFactory($this->eventLoop);
        $this->connector = new Connector($this->eventLoop, $this->streamFactory);
        $this->dnsResolver = new DnsResolver($this->eventLoop);
    }
    
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public static function reset(): void
    {
        self::$instance = null;
        EventLoop::reset();
    }
    
    public function getEventLoop(): EventLoop
    {
        return $this->eventLoop;
    }
    
    public function getScheduler(): TaskScheduler
    {
        return $this->scheduler;
    }
    
    public function getStreamFactory(): StreamFactory
    {
        return $this->streamFactory;
    }
    
    public function getConnector(): Connector
    {
        return $this->connector;
    }
    
    public function getDnsResolver(): DnsResolver
    {
        return $this->dnsResolver;
    }
    
    public function getHttpClient(): HttpClient
    {
        if ($this->httpClient === null) {
            $this->httpClient = new HttpClient(
                $this->eventLoop,
                $this->connector,
                $this->streamFactory
            );
        }
        return $this->httpClient;
    }
    
    public function getFiberScheduler(): FiberScheduler
    {
        if ($this->fiberScheduler === null) {
            $this->fiberScheduler = new FiberScheduler($this->eventLoop);
        }
        return $this->fiberScheduler;
    }
    
    public function run(): void
    {
        $this->eventLoop->run();
    }
    
    public function stop(): void
    {
        $this->eventLoop->stop();
    }

    public function createCancellationToken(): CancellationToken
    {
        return new CancellationToken();
    }
}