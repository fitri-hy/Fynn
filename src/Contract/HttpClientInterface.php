<?php

declare(strict_types=1);

namespace Fynn\Contract;

use Fynn\Promise\Promise;

interface HttpClientInterface
{
    public function get(string $url, array $headers = [], float $timeout = 30.0): Promise;
    public function post(string $url, array $headers = [], ?string $body = null, float $timeout = 30.0): Promise;
    public function put(string $url, array $headers = [], ?string $body = null, float $timeout = 30.0): Promise;
    public function delete(string $url, array $headers = [], float $timeout = 30.0): Promise;
    public function head(string $url, array $headers = [], float $timeout = 30.0): Promise;
}
