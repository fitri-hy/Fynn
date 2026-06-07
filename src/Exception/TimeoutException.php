<?php

declare(strict_types=1);

namespace Fynn\Exception;

class TimeoutException extends AsyncException
{
    private float $timeout;
    
    public function __construct(string $message = 'Operation timed out', float $timeout = 0.0, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
        $this->timeout = $timeout;
    }
    
    public function getTimeout(): float
    {
        return $this->timeout;
    }
}