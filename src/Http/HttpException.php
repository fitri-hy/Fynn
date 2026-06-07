<?php

declare(strict_types=1);

namespace Fynn\Http;

use Fynn\Exception\AsyncException;

class HttpException extends AsyncException
{
    private int $statusCode = 0;
    
    public function __construct(
        string $message = '',
        int $code = 0,
        ?\Throwable $previous = null,
        int $statusCode = 0
    ) {
        parent::__construct($message, $code, $previous);
        $this->statusCode = $statusCode;
    }
    
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
}