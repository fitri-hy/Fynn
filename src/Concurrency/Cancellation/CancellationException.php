<?php

declare(strict_types=1);

namespace Fynn\Concurrency\Cancellation;

use Fynn\Exception\AsyncException;

class CancellationException extends AsyncException
{
    public function __construct(string $message = 'Operation was cancelled', int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}