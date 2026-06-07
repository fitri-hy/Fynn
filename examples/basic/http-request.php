<?php

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use Fynn\Fynn;

echo "=== Fynn HTTP Client Example ===\n\n";

$promise = Fynn::http()->get('https://httpbin.org/get');

$promise->then(
    function ($response) {
        echo "Status: {$response->getStatusCode()} {$response->getStatusReason()}\n";
        echo "Headers:\n";
        foreach ($response->getHeaders() as $name => $value) {
            echo "  {$name}: {$value}\n";
        }
        echo "\nBody:\n{$response->getBody()}\n";
    },
    function ($error) {
        echo "Error: {$error->getMessage()}\n";
    }
);

echo "Running event loop...\n";
Fynn::run();
echo "Done!\n";
