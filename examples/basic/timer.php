<?php

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use Fynn\Fynn;

echo "=== Fynn Timer Example ===\n\n";

echo "Starting timers...\n";

Fynn::delay(1.0, function () {
    echo "1 second timer fired!\n";
});

$count = 0;
$timerId = Fynn::repeat(0.5, function () use (&$count, &$timerId) {
    $count++;
    echo "Repeat timer #{$count}\n";
    
    if ($count >= 5) {
        echo "Cancelling repeating timer after 5 iterations\n";
        Fynn::cancelTimer($timerId);
        Fynn::stop();
    }
});

echo "Running event loop for a few seconds...\n";
Fynn::run();
echo "Done!\n";
