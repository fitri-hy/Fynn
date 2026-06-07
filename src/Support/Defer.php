<?php

declare(strict_types=1);

namespace Fynn\Support;

use Fynn\Core\EventLoop\EventLoop;
use Fynn\Core\Bootstrap;

class Defer
{
    private static ?EventLoop $loop = null;
    
    public static function init(?EventLoop $loop = null): void
    {
        self::$loop = $loop ?? Bootstrap::getInstance()->getEventLoop();
    }
    
    public static function defer(callable $callback): void
    {
        self::ensureLoop();
        self::$loop->defer($callback);
    }
    
    public static function delay(float $seconds, callable $callback): string
    {
        self::ensureLoop();
        return self::$loop->delay($seconds, $callback);
    }
    
    public static function repeat(float $interval, callable $callback): string
    {
        self::ensureLoop();
        return self::$loop->repeat($interval, $callback);
    }
	
    public static function cancelTimer(string $timerId): void
    {
        self::ensureLoop();
        self::$loop->cancelTimer($timerId);
    }
    
    public static function futureTick(callable $callback): void
    {
        self::ensureLoop();
        self::$loop->futureTick($callback);
    }
    
    private static function ensureLoop(): void
    {
        if (self::$loop === null) {
            self::$loop = Bootstrap::getInstance()->getEventLoop();
        }
    }
    
    public static function reset(): void
    {
        self::$loop = null;
    }
}