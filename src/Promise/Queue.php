<?php

declare(strict_types=1);

namespace Fynn\Promise;

use Fynn\Core\EventLoop\EventLoop;

class Queue
{
    private static ?Queue $instance = null;
    
    private array $queue = [];
    
    private bool $processing = false;
    private ?EventLoop $loop = null;
    
    public function __construct(?EventLoop $loop = null)
    {
        $this->loop = $loop;
    }
    
    public static function getInstance(?EventLoop $loop = null): self
    {
        if (self::$instance === null) {
            self::$instance = new self($loop);
        }
        return self::$instance;
    }
    
    public function enqueue(callable $callback, array $args = []): void
    {
        $this->queue[] = [$callback, $args];
        
        if (!$this->processing) {
            $this->processing = true;
            
            if ($this->loop) {
                $this->loop->defer(function () {
                    $this->process();
                });
            } else {
                $this->process();
            }
        }
    }
    
    private function process(): void
    {
        while (!empty($this->queue)) {
            [$callback, $args] = array_shift($this->queue);
            
            try {
                ($callback)(...$args);
            } catch (\Throwable $e) {
                error_log('Promise Queue Error: ' . $e->getMessage());
            }
        }
        
        $this->processing = false;
    }
    
    public function clear(): void
    {
        $this->queue = [];
        $this->processing = false;
    }
}