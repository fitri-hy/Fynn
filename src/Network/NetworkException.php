<?php

declare(strict_types=1);

namespace Fynn\Network;

use Fynn\Exception\AsyncException;

class NetworkException extends AsyncException
{
    private string $host;
    private int $port;
    
    public function __construct(
        string $message = '',
        int $code = 0,
        ?\Throwable $previous = null,
        string $host = '',
        int $port = 0
    ) {
        parent::__construct($message, $code, $previous);
        $this->host = $host;
        $this->port = $port;
    }
    
    public function getHost(): string
    {
        return $this->host;
    }
    
    public function getPort(): int
    {
        return $this->port;
    }
}