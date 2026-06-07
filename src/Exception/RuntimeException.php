<?php

declare(strict_types=1);

namespace Fynn\Exception;

class RuntimeException extends AsyncException
{
    public function __construct(string $message = 'Runtime error', int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
