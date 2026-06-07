<?php

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use Fynn\Fynn;
use Fynn\Concurrency\Cancellation\CancellationToken;
use Fynn\Concurrency\Cancellation\CancellationException;

echo "=== Fynn Cancellation Example ===\n\n";

$token = Fynn::cancellationToken();
$start = time();

$token->onCancelled(function ($reason) {
    echo "Operation cancelled: {$reason->getMessage()}\n";
});

echo "Starting a long operation...\n";

$timerId = Fynn::repeat(0.5, function () use ($token, &$start) {
    $elapsed = time() - $start;
    
    try {
        $token->throwIfCancelled();
        echo "  Working... ({$elapsed}s elapsed)\n";
    } catch (CancellationException $e) {
        echo "  Operation stopped: {$e->getMessage()}\n";
        Fynn::stop();
    }
});

Fynn::delay(3.0, function () use ($token, $timerId) {
    echo "\nCancelling operation after 3 seconds...\n";
    $token->cancel(new CancellationException('User requested cancellation'));
    Fynn::cancelTimer($timerId);
});

echo "Running event loop...\n";
Fynn::run();
echo "Done!\n";
