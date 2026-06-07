<?php

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use Fynn\Fynn;

echo "=== Fynn TCP Client Example ===\n\n";

Fynn::tcpClient()->connect('time.nist.gov', 13)->then(
    function ($connection) {
        echo "Connected to {$connection->getRemoteAddress()}\n\n";
        
        $connection->read()->then(
            function ($data) {
                echo "Received: {$data}\n";
                Fynn::stop();
            },
            function ($error) {
                echo "Read error: {$error->getMessage()}\n";
                Fynn::stop();
            }
        );
    },
    function ($error) {
        echo "Connection error: {$error->getMessage()}\n";
    }
);

echo "Running event loop...\n";
Fynn::run();
echo "Done!\n";
