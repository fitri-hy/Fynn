<?php

declare(strict_types=1);

namespace Fynn\Exception;

class StreamException extends AsyncException
{
    public function __construct(string $message = 'Stream error', int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
