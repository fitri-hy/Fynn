<?php

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use Fynn\Fynn;

echo "=== Fynn Concurrent HTTP Requests Example ===\n\n";

$urls = [
    'https://httpbin.org/delay/1',
    'https://httpbin.org/delay/2',
    'https://httpbin.org/delay/3',
    'https://httpbin.org/get',
    'https://httpbin.org/ip',
];

$start = microtime(true);

echo "Starting " . count($urls) . " concurrent requests...\n\n";

$promises = [];

foreach ($urls as $i => $url) {
    $promises[] = Fynn::http()->get($url)->then(
        function ($response) use ($i, $url) {
            echo "[Request #{$i}] {$url}\n";
            echo "  Status: {$response->getStatusCode()}\n";
            echo "  Ready!\n";
            return $response;
        },
        function ($error) use ($i, $url) {
            echo "[Request #{$i}] {$url} failed: {$error->getMessage()}\n";
            return null;
        }
    );
}

Fynn::all($promises)->then(
    function ($results) use ($start) {

        $elapsed = microtime(true) - $start;

        $total = count($results);
        $success = count(array_filter($results));

        echo "\nAll requests completed in {$elapsed} seconds!\n";
        echo "Total successful: {$success}/{$total}\n";

        Fynn::stop();
    }
);

Fynn::run();

echo "Done!\n";