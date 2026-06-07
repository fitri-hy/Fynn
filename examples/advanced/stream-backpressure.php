<?php

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use Fynn\Fynn;
use Fynn\Stream\Buffer\BackpressureBuffer;

echo "=== Fynn Stream Backpressure Example ===\n\n";

$buffer = new BackpressureBuffer(1024, 512);

echo "Buffer created with high water mark: 1024 bytes, low water mark: 512 bytes\n\n";

echo "Pushing data to buffer...\n";
for ($i = 0; $i < 10; $i++) {
    $data = str_repeat('x', 200);
    try {
        $buffer->push($data);
        echo "  Pushed 200 bytes (buffer size: {$buffer->getSize()})\n";
        echo "  Backpressure active: " . ($buffer->isBackpressureActive() ? 'yes' : 'no') . "\n";
    } catch (\OverflowException $e) {
        echo "  Buffer overflow!\n";
        break;
    }
}

echo "\nReading data from buffer...\n";
while (!$buffer->isEmpty()) {
    $chunk = $buffer->shift(256);
    if ($chunk !== null) {
        echo "  Read " . strlen($chunk) . " bytes (remaining: {$buffer->getSize()})\n";
    }
}

echo "\nBackpressure handling complete!\n";
