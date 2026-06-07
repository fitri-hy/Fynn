<?php

declare(strict_types=1);

use Fynn\Core\Bootstrap;
use Fynn\Core\EventLoop\EventLoop;
use Fynn\Promise\Promise;
use Fynn\Promise\Deferred;
use Fynn\Concurrency\Fiber\FiberScheduler;

if (!function_exists('fynn_event_loop')) {
    function fynn_event_loop(): EventLoop
    {
        return Bootstrap::getInstance()->getEventLoop();
    }
}

if (!function_exists('fynn_scheduler')) {
    function fynn_scheduler(): \Fynn\Core\Scheduler\TaskScheduler
    {
        return Bootstrap::getInstance()->getScheduler();
    }
}

if (!function_exists('fynn_run')) {
    function fynn_run(): void
    {
        Bootstrap::getInstance()->run();
    }
}

if (!function_exists('fynn_stop')) {
    function fynn_stop(): void
    {
        Bootstrap::getInstance()->stop();
    }
}

if (!function_exists('fynn_delay')) {
    function fynn_delay(float $seconds, callable $callback): string
    {
        return fynn_event_loop()->delay($seconds, $callback);
    }
}

if (!function_exists('fynn_repeat')) {
    function fynn_repeat(float $interval, callable $callback): string
    {
        return fynn_event_loop()->repeat($interval, $callback);
    }
}

if (!function_exists('fynn_cancel_timer')) {
    function fynn_cancel_timer(string $timerId): void
    {
        fynn_event_loop()->cancelTimer($timerId);
    }
}

if (!function_exists('fynn_defer')) {
    function fynn_defer(callable $callback): void
    {
        fynn_event_loop()->defer($callback);
    }
}

if (!function_exists('fynn_future_tick')) {
    function fynn_future_tick(callable $callback): void
    {
        fynn_event_loop()->futureTick($callback);
    }
}

if (!function_exists('fynn_resolve')) {
    function fynn_resolve(mixed $value = null): Promise
    {
        return Promise::resolve($value, fynn_event_loop());
    }
}

if (!function_exists('fynn_reject')) {
    function fynn_reject(\Throwable $reason): Promise
    {
        return Promise::reject($reason, fynn_event_loop());
    }
}

if (!function_exists('fynn_all')) {
    function fynn_all(array $promises): Promise
    {
        return Promise::all($promises, fynn_event_loop());
    }
}

if (!function_exists('fynn_any')) {
    function fynn_any(array $promises): Promise
    {
        return Promise::any($promises, fynn_event_loop());
    }
}

if (!function_exists('fynn_sleep')) {
    function fynn_sleep(float $seconds): void
    {
        $fiberScheduler = Bootstrap::getInstance()->getFiberScheduler();
        $fiberScheduler->sleep($seconds);
    }
}

if (!function_exists('fynn_http_get')) {
    function fynn_http_get(string $url, array $headers = [], float $timeout = 30.0): Promise
    {
        return Bootstrap::getInstance()->getHttpClient()->get($url, $headers, $timeout);
    }
}

if (!function_exists('fynn_http_post')) {
    function fynn_http_post(string $url, array $headers = [], ?string $body = null, float $timeout = 30.0): Promise
    {
        return Bootstrap::getInstance()->getHttpClient()->post($url, $headers, $body, $timeout);
    }
}

if (!function_exists('fynn_tcp_connect')) {
    function fynn_tcp_connect(string $host, int $port, float $timeout = 30.0): Promise
    {
        return Bootstrap::getInstance()->getConnector()->connect($host, $port, $timeout);
    }
}

if (!function_exists('fynn_fiber')) {
    function fynn_fiber(\Closure $closure, ?\Fynn\Concurrency\Context $context = null): \Fynn\Concurrency\Fiber\FiberContext
    {
        return Bootstrap::getInstance()->getFiberScheduler()->execute($closure, $context);
    }
}