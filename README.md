# Fynn Documentation [ID](./README-ID.md)

> Fynn is a modern async I/O library for PHP 8.1+ for scalable, non-blocking apps.

## Introduction

Fynn is a high-performance, event-driven asynchronous I/O library for PHP 8.1+. 
It provides a fully non-blocking event loop, promise-based programming model, 
and comprehensive networking capabilities.

### Why Fynn?

- **Modern Architecture**: Built from the ground up for PHP 8.1+ with Fibers support
- **Production Ready**: Fully implemented with no placeholders or stubs
- **Complete System**: Everything is integrated - promises, streams, networking, and HTTP
- **No External Dependencies**: Uses only PHP built-in functions
- **Fiber Support**: Leverages PHP 8.1 Fibers for concurrency
- **Backpressure Safe**: Proper stream buffer management
- **Cancellation System**: Full cancellation token support

### Key Features

- Fully non-blocking Event Loop engine
- Promise-based asynchronous programming model
- TCP networking (client/server) with async streams
- HTTP client built on top of the event loop
- Fiber-based concurrency (PHP 8.1+)
- Backpressure-safe stream handling
- Cancellation and timeout system
- DNS resolution layer
- Complete error handling

### Quick Comparison

| Feature | Fynn | ReactPHP | Amp |
|---------|------|----------|-----|
| PHP 8.1+ Support | ✓ | Limited | ✓ |
| Fibers | ✓ | ✗ | ✓ |
| No Dependencies | ✓ | ✗ | ✓ |
| Modern Architecture | ✓ | Legacy | ✓ |
| Complete Integration | ✓ | Partial | ✓ |

---

## Installation

### Requirements

- PHP 8.1 or higher
- Required PHP extensions:
  - `json`
  - `mbstring`
  - `sockets`
- Composer (for dependency management)

### Composer Installation

```bash
composer require fynn/fynn
```

### Manual Installation

1. Clone or download the repository
2. Run `composer install` to generate the autoloader
3. Include the autoloader in your project:

```php
require 'vendor/autoload.php';
```

### Verifying Installation

Create a simple test script:

```php
<?php

require 'vendor/autoload.php';

use Fynn\Fynn;

echo "Fynn v" . Fynn::version() . " installed successfully!\n";

// Test the event loop
Fynn::delay(0.1, function () {
    echo "Event loop works!\n";
    Fynn::stop();
});

Fynn::run();
```

### Configuration

Fynn requires no configuration out of the box. The library automatically 
initializes the event loop when first used.

---

## Quickstart Guide

### Basic Event Loop

```php
<?php

require 'vendor/autoload.php';

use Fynn\Fynn;

// Schedule some tasks
Fynn::delay(1.0, function () {
    echo "Delayed execution after 1 second\n";
});

Fynn::repeat(0.5, function () {
    echo "Repeating every 0.5 seconds\n";
});

// Run the event loop
Fynn::run();
```

### HTTP Request

```php
<?php

require 'vendor/autoload.php';

use Fynn\Fynn;

Fynn::http()->get('https://api.example.com/data')->then(
    function ($response) {
        echo $response->getBody();
    },
    function ($error) {
        echo "Error: " . $error->getMessage();
    }
);

Fynn::run();
```

### TCP Server

```php
<?php

require 'vendor/autoload.php';

use Fynn\Fynn;
use Fynn\Network\Tcp\Connection;

$server = Fynn::tcpServer();

$server->listen(8080)->then(function () {
    echo "Server listening on port 8080\n";
});

$server->onConnection(function (Connection $conn) {
    echo "New connection from {$conn->getRemoteAddress()}\n";
    
    $conn->onData(function ($data, $connection) {
        $connection->write("Echo: {$data}");
    });
});

Fynn::run();
```

### Using Fibers

```php
<?php

require 'vendor/autoload.php';

use Fynn\Fynn;
use Fynn\Concurrency\Fiber\FiberContext;

Fynn::fiber(function () {
    echo "Fiber started\n";
    Fynn::sleep(1.0);
    echo "Fiber after 1 second\n";
    Fynn::sleep(0.5);
    echo "Fiber finished\n";
});

echo "Main program continues...\n";
Fynn::run();
```

### Concurrent Requests

```php
<?php

require 'vendor/autoload.php';

use Fynn\Fynn;

$urls = [
    'https://api1.example.com',
    'https://api2.example.com',
    'https://api3.example.com',
];

$promises = [];
foreach ($urls as $url) {
    $promises[] = Fynn::http()->get($url);
}

Fynn::all($promises)->then(function ($results) {
    foreach ($results as $response) {
        echo "Received: " . $response->getStatusCode() . "\n";
    }
});

Fynn::run();
```

---

## Architecture

### Overview

Fynn follows a modular architecture centered around the Event Loop. 
All components are fully integrated and work together seamlessly.

### Core Components

```
┌─────────────────────────────────────────────┐
│                   Fynn                       │
├─────────────────────────────────────────────┤
│  ┌───────────┐  ┌───────────┐  ┌─────────┐ │
│  │ EventLoop  │  │  Promise  │  │ Streams │ │
│  │   Engine   │  │  System   │  │         │ │
│  └─────┬─────┘  └─────┬─────┘  └────┬────┘ │
│        │              │              │       │
│  ┌─────┴──────────────┴──────────────┴─────┐ │
│  │           Scheduler / Timer              │ │
│  └─────────────────┬───────────────────────┘ │
│                    │                          │
│  ┌─────────────────┴───────────────────────┐ │
│  │         Network / HTTP Layer            │ │
│  └─────────────────┬───────────────────────┘ │
│                    │                          │
│  ┌─────────────────┴───────────────────────┐ │
│  │         Concurrency / Fibers            │ │
│  └─────────────────────────────────────────┘ │
└─────────────────────────────────────────────┘
```

### Event Loop

The Event Loop is the heart of Fynn. It:
- Drives all asynchronous operations
- Manages timers and microtasks
- Handles I/O events through stream_select
- Provides tick-based execution model

### Promise System

Promises provide:
- Thenable chaining
- Error propagation
- Async resolution scheduling
- Integration with all async operations

### Streams

Streams provide:
- Non-blocking read/write operations
- Backpressure buffering
- Socket integration
- Event-based data handling

### Network Layer

The network layer provides:
- TCP client and server
- DNS resolution (non-blocking)
- Connection management
- Protocol abstraction

### Concurrency

Concurrency support includes:
- Fiber-based execution
- Cancellation tokens
- Context propagation
- Cooperative multitasking

### Data Flow

1. Application creates async operation (e.g., HTTP request)
2. Operation uses Promise to represent result
3. Event Loop schedules the operation
4. Network layer handles I/O
5. Streams manage data flow
6. Promise resolves with result
7. Application handles response in callback

---

## Event Loop

### Overview

The Event Loop is the core engine of Fynn. It continuously processes 
tasks, timers, and I/O events in a non-blocking manner.

### Basic Usage

```php
<?php

use Fynn\Core\EventLoop\EventLoop;
use Fynn\Fynn;

// Get the event loop
$loop = Fynn::loop();

// Schedule tasks
$loop->defer(function () {
    echo "Deferred execution\n";
});

$loop->delay(1.0, function () {
    echo "Delayed execution\n";
});

$loop->repeat(0.5, function () {
    echo "Repeating execution\n";
});

// Run the loop
Fynn::run();
```

### Tick Execution

Each tick of the event loop processes:

1. **Microtasks** - Highest priority, processed immediately
2. **Timers** - Due timers are fired
3. **Stream I/O** - Pending reads/writes are processed
4. **Future Callbacks** - Scheduled for next tick

### Timer Management

```php
<?php

use Fynn\Fynn;

// One-shot timer
$timerId = Fynn::delay(5.0, function () {
    echo "This runs after 5 seconds\n";
});

// Cancelling a timer
Fynn::delay(2.0, function () use ($timerId) {
    Fynn::cancelTimer($timerId);
    echo "Timer cancelled\n";
});

// Repeating timer
$count = 0;
$repeatId = Fynn::repeat(1.0, function () use (&$count, &$repeatId) {
    $count++;
    echo "Tick {$count}\n";
    
    if ($count >= 10) {
        Fynn::cancelTimer($repeatId);
    }
});

Fynn::run();
```

### Stream I/O

```php
<?php

use Fynn\Fynn;

$loop = Fynn::loop();

// Monitor a stream for readability
$stream = fopen('/path/to/file', 'r');
stream_set_blocking($stream, false);

$loop->addReadStream($stream, function ($stream) {
    $data = fread($stream, 1024);
    echo "Read: {$data}\n";
});

// Remove when done
$loop->removeReadStream($stream);

Fynn::run();
```

### Controlling the Loop

```php
<?php

use Fynn\Fynn;

// Check if loop is running
if (Fynn::loop()->isRunning()) {
    echo "Loop is running\n";
}

// Stop the loop programmatically
Fynn::delay(3.0, function () {
    Fynn::stop();
});

// Future tick (runs on next tick)
Fynn::loop()->futureTick(function () {
    echo "Next tick\n";
});

Fynn::run();
```

---

## Promises

### Overview

Promises represent the eventual result of an asynchronous operation. 
They provide a clean way to handle asynchronous results and errors.

### Creating Promises

```php
<?php

use Fynn\Fynn;
use Fynn\Promise\Deferred;
use Fynn\Promise\Promise;

// Using Deferred
$deferred = new Deferred();

$deferred->promise()->then(function ($value) {
    echo "Resolved with: {$value}\n";
});

$deferred->resolve('Hello, World!');

// Using Promise
$promise = new Promise(Fynn::loop());

$promise->resolve('immediate value');

$promise->then(function ($value) {
    echo "Promise resolved: {$value}\n";
});

// Fynn facade
Fynn::resolve('value')->then(function ($value) {
    echo "Fynn resolved: {$value}\n";
});

Fynn::run();
```

### Chaining

```php
<?php

use Fynn\Fynn;

Fynn::resolve(5)
    ->then(function ($value) {
        return $value * 2;
    })
    ->then(function ($value) {
        return $value + 3;
    })
    ->then(function ($value) {
        echo "Result: {$value}\n"; // 13
    })
    ->catch(function ($error) {
        echo "Error: {$error->getMessage()}\n";
    })
    ->finally(function () {
        echo "Always executed\n";
    });

Fynn::run();
```

### Combining Promises

```php
<?php

use Fynn\Fynn;
use Fynn\Promise\Promise;

$delayed = function (float $seconds, mixed $value): Promise {
    $promise = new Promise(Fynn::loop());

    Fynn::delay($seconds, fn() => $promise->resolve($value));

    return $promise;
};

$all = Fynn::all([
    $delayed(1.0, 'First'),
    $delayed(0.5, 'Second'),
    Fynn::resolve('Immediate'),
]);

$all->then(function (array $results) {
    print_r($results);
});

Fynn::run();
```

### Async/Await Pattern

```php
<?php

use Fynn\Fynn;
use Fynn\Promise\Promise;

function fetchData(string $url): Promise {
    return Fynn::http()->get($url);
}

// Using then()
fetchData('https://api.example.com')->then(
    function ($response) {
        $data = json_decode($response->getBody(), true);
        return fetchData($data['next_url']);
    }
)->then(
    function ($secondResponse) {
        echo "Final result: {$secondResponse->getBody()}\n";
    }
)->catch(function ($error) {
    echo "Error: {$error->getMessage()}\n";
});

Fynn::run();
```

### Error Handling

```php
<?php

use Fynn\Fynn;
use Fynn\Promise\Deferred;

function riskyOperation()
{
    $deferred = new Deferred();

    Fynn::delay(0.5, function () use ($deferred) {
        if (rand(0, 1)) {
            $deferred->resolve('Success!');
        } else {
            $deferred->reject(
                new RuntimeException('Operation failed')
            );
        }
    });

    return $deferred->promise();
}

riskyOperation()
    ->then(function ($result) {
        echo "Result: {$result}\n";
    })
    ->catch(function ($error) {
        echo "Caught: {$error->getMessage()}\n";
    })
    ->finally(function () {
        echo "Cleanup\n";
    });

Fynn::run();
```

---

## Streams

### Overview

Streams provide a unified interface for reading and writing data 
asynchronously with backpressure support.

### Creating Streams

```php
<?php

use Fynn\Fynn;
use Fynn\Stream\StreamFactory;

$factory = new StreamFactory(Fynn::loop());

// From a socket or file resource
$resource = fopen('/path/to/file', 'r');
$stream = $factory->createSocketStream($resource);

// From a server socket
$server = $factory->createServer(8080);
```

### Reading and Writing

```php
<?php

use Fynn\Fynn;

// Create a TCP connection
Fynn::tcpClient()->connect('example.com', 80)->then(
    function ($connection) {
        // Write data
        $connection->write("GET / HTTP/1.1\r\nHost: example.com\r\n\r\n");
        
        // Read response
        $connection->read(8192)->then(
            function ($data) {
                echo "Received: {$data}\n";
                $connection->close();
            }
        );
    }
);

Fynn::run();
```

### Backpressure

```php
<?php

use Fynn\Stream\Buffer\BackpressureBuffer;

$buffer = new BackpressureBuffer(
    highWaterMark: 64,
    lowWaterMark: 16
);

$buffer->onDrain(function () {
    echo "Buffer drain - ready for more data\n";
});

$buffer->onPressure(function (bool $high) {
    echo "Buffer pressure: " . ($high ? 'high' : 'low') . PHP_EOL;
});


$data = str_repeat('A', 70);

$buffer->push($data);

echo "Buffer size: {$buffer->getSize()}\n";

$chunk = $buffer->shift(60);

echo "Read chunk length: " . strlen($chunk) . PHP_EOL;
echo "Remaining size: {$buffer->getSize()}\n";
```

### Stream Events

```php
<?php

use Fynn\Fynn;

$client = Fynn::tcpClient();

$client->connect('example.com', 80)->then(function ($connection) {
    // Data events
    $connection->onData(function ($data, $conn) {
        echo "Received: {$data}\n";
    });
    
    // Close events
    $connection->onClose(function () {
        echo "Connection closed\n";
    });
    
    // Write data
    $connection->write("GET / HTTP/1.1\r\nHost: example.com\r\n\r\n");
});

Fynn::run();
```

### Stream Factory Methods

```php
<?php

use Fynn\Fynn;
use Fynn\Stream\StreamFactory;

$factory = new StreamFactory(Fynn::loop());

$factory->createServer(8080)->then(
    function ($server) {
        echo "Server created on port 8080\n";
    },
    function ($error) {
        echo $error->getMessage() . PHP_EOL;
    }
);

Fynn::run();
```

---

## Networking

### Overview

Fynn provides comprehensive networking capabilities including TCP client/server 
and DNS resolution, all built on top of the event loop.

### TCP Client

```php
<?php

use Fynn\Fynn;

// Create TCP client
$client = Fynn::tcpClient();

// Connect to a server
$client->connect('api.example.com', 80)->then(
    function ($connection) {
        echo "Connected to {$connection->getRemoteAddress()}\n";
        
        // Send HTTP request
        $connection->write("GET / HTTP/1.1\r\nHost: api.example.com\r\n\r\n");
        
        // Read response
        $connection->read(8192)->then(function ($data) {
            echo "Response: {$data}\n";
        });
    },
    function ($error) {
        echo "Connection failed: {$error->getMessage()}\n";
    }
);

Fynn::run();
```

### TCP Server

```php
<?php

use Fynn\Fynn;
use Fynn\Network\Tcp\Connection;

// Create TCP server
$server = Fynn::tcpServer();

// Start listening
$server->listen(8080, '0.0.0.0')->then(
    function ($port) {
        echo "Server listening on port {$port}\n";
    },
    function ($error) {
        echo "Server failed: {$error->getMessage()}\n";
    }
);

// Handle connections
$server->onConnection(function (Connection $connection) {
    echo "New connection: {$connection->getRemoteAddress()}\n";
    
    // Handle data
    $connection->onData(function ($data, $conn) {
        echo "Received: {$data}\n";
        $conn->write("Echo: {$data}");
    });
    
    // Handle close
    $connection->onClose(function () use ($connection) {
        echo "Connection closed: {$connection->getRemoteAddress()}\n";
    });
});

// Handle server errors
$server->onError(function ($error) {
    echo "Server error: {$error->getMessage()}\n";
});

Fynn::run();

// Clean shutdown
// $server->close();
```

### DNS Resolution

```php
<?php

use Fynn\Fynn;
use Fynn\Network\Dns\DnsResolver;

$resolver = new DnsResolver(Fynn::loop());

// Resolve single address
$resolver->resolve('example.com')->then(
    function ($ip) {
        echo "Resolved to: {$ip}\n";
    },
    function ($error) {
        echo "DNS error: {$error->getMessage()}\n";
    }
);

// Resolve all addresses
$resolver->resolveAll('google.com')->then(
    function ($ips) {
        echo "All IPs: " . implode(', ', $ips) . "\n";
    }
);

// Cache control
$resolver->setCacheTtl(600); // 10 minutes
$resolver->clearCache();

Fynn::run();
```

### Connection Management

```php
<?php

use Fynn\Fynn;

$client = Fynn::tcpClient();

// With timeout
$client->connect('example.com', 80, 5.0)->then(
    function ($connection) {
        echo "Connected!\n";
        
        // Check connection status
        if ($connection->isConnected()) {
            echo "Connection is active\n";
        }
        
        // Get addresses
        echo "Remote: {$connection->getRemoteAddress()}\n";
        echo "Local: {$connection->getLocalAddress()}\n";
        
        // Close connection
        $connection->close();
    }
);

Fynn::run();
```

---

## HTTP Client

### Overview

The HTTP client provides a complete async HTTP/1.1 client implementation 
built on top of the event loop and TCP networking.

### Basic Usage

```php
<?php

use Fynn\Fynn;

// GET request
Fynn::http()->get('https://api.example.com/users')->then(
    function ($response) {
        echo "Status: {$response->getStatusCode()}\n";
        echo "Body: {$response->getBody()}\n";
    }
);

Fynn::run();
```

### HTTP Methods

```php
<?php

use Fynn\Fynn;

// GET
Fynn::http()->get('https://api.example.com/data');

// POST
Fynn::http()->post('https://api.example.com/users', [
    'Content-Type' => 'application/json',
], json_encode(['name' => 'John']));

// PUT
Fynn::http()->put('https://api.example.com/users/1', [
    'Content-Type' => 'application/json',
], json_encode(['name' => 'Jane']));

// DELETE
Fynn::http()->delete('https://api.example.com/users/1');

// HEAD
Fynn::http()->head('https://api.example.com/data');

Fynn::run();
```

### Response Handling

```php
<?php

use Fynn\Fynn;

Fynn::http()->get('https://api.example.com')->then(
    function ($response) {
        // Status information
        echo "Status Code: {$response->getStatusCode()}\n";
        echo "Status Reason: {$response->getStatusReason()}\n";
        echo "Protocol: {$response->getProtocolVersion()}\n";
        
        // Headers
        echo "Content-Type: {$response->getHeaderLine('content-type')}\n";
        echo "All Headers: " . json_encode($response->getHeaders()) . "\n";
        
        // Body
        echo "Body: {$response->getBody()}\n";
        
        // Cookies
        echo "Cookies: " . json_encode($response->getCookies()) . "\n";
        
        // Status checks
        if ($response->isSuccess()) {
            echo "Request succeeded!\n";
        }
    }
);

Fynn::run();
```

### Custom Requests

```php
<?php

use Fynn\Fynn;
use Fynn\Http\Client\Request;

$request = new Request(
    method: 'POST',
    url: 'https://api.example.com/data',
    headers: [
        'Authorization' => 'Bearer token123',
        'Content-Type' => 'application/json',
        'Accept' => 'application/json',
    ],
    body: json_encode(['key' => 'value']),
    timeout: 10.0
);

Fynn::http()->send($request)->then(
    function ($response) {
        $data = json_decode($response->getBody(), true);
        echo "Response data: " . json_encode($data, JSON_PRETTY_PRINT) . "\n";
    },
    function ($error) {
        echo "HTTP error: {$error->getMessage()}\n";
    }
);

Fynn::run();
```

### Connection Pooling

```php
<?php

use Fynn\Fynn;

$http = Fynn::http();

// Configure connection pool
$http->setMaxConnections(20);
$http->setKeepAliveTimeout(60.0);

// Reuse connections automatically
$http->get('https://api.example.com/endpoint1');
$http->get('https://api.example.com/endpoint2');
$http->get('https://api.example.com/endpoint3');

Fynn::run();
```

### Error Handling

```php
<?php

use Fynn\Fynn;

Fynn::http()->get('https://api.example.com')->then(
    function ($response) {
        if (!$response->isSuccess()) {
            echo "Request failed with status: {$response->getStatusCode()}\n";
            return;
        }
        
        $data = json_decode($response->getBody(), true);
        echo "Success: " . json_encode($data) . "\n";
    },
    function ($error) {
        echo "HTTP request failed: {$error->getMessage()}\n";
    }
);

Fynn::run();
```

---

## Concurrency

### Overview

Fynn provides comprehensive concurrency support including fibers, 
cancellation tokens, and context propagation.

### Fibers

PHP 8.1+ Fibers allow cooperative multitasking:

```php
<?php

use Fynn\Fynn;

$fiber = Fynn::fiber()->execute(function () {
    echo "Fiber started\n";

    sleep(1);

    echo "Fiber finished\n";

    return "Fiber result";
});

$fiber->onComplete(function ($result) {
    echo "Completed: {$result}\n";
});

$fiber->onError(function (\Throwable $e) {
    echo "Error: {$e->getMessage()}\n";
});

Fynn::run();
```

### Multiple Fibers

```php
<?php

use Fynn\Fynn;

// Run multiple fibers concurrently
foreach (range(1, 5) as $i) {
    Fynn::fiber()->execute(function () use ($i) {
        echo "Fiber {$i} started\n";

        Fynn::fiber()->sleep(rand(1, 3));

        echo "Fiber {$i} finished\n";
    });
}

Fynn::run();
```

### Cancellation Tokens

```php
<?php

use Fynn\Fynn;
use Fynn\Concurrency\Cancellation\CancellationException;

$token = Fynn::cancellationToken();

Fynn::fiber()->execute(function () use ($token) {
    try {
        while (true) {
            $token->throwIfCancelled();

            echo "Working...\n";

            Fynn::fiber()->sleep(0.5);
        }
    } catch (CancellationException $e) {
        echo "Cancelled: {$e->getMessage()}\n";
    }
});

Fynn::delay(3.0, function () use ($token) {
    $token->cancel();
    Fynn::stop();
});

Fynn::run();
```

### Context Propagation

```php
<?php

use Fynn\Fynn;
use Fynn\Concurrency\Context;

// Create a context with shared data
$context = new Context(Fynn::loop());

$context->set('user_id', 123);
$context->set('request_id', 'abc-123');

// Pass context to fiber
Fynn::fiber()->execute(
    function () use ($context) {
        $userId = $context->get('user_id');
        $requestId = $context->get('request_id');

        echo "Processing request {$requestId} for user {$userId}\n";
    },
    $context
);

Fynn::run();
```

### Fiber Scheduling

```php
<?php

use Fynn\Fynn;

$scheduler = Fynn::fiber();

// Configure maximum concurrent fibers
$scheduler->setMaxConcurrent(50);

// Execute multiple fibers
for ($i = 0; $i < 10; $i++) {
    $scheduler->execute(function () use ($i, $scheduler) {
        echo "Starting fiber {$i}\n";

        $scheduler->sleep(1.0);

        echo "Finished fiber {$i}\n";
    });
}

// Wait for all fibers to complete
$scheduler->waitAll();

echo "All fibers completed\n";
```

### Fiber Sleep

```php
<?php

use Fynn\Fynn;

$scheduler = Fynn::fiber();

// Fiber 1
$scheduler->execute(function () use ($scheduler) {
    echo "Starting\n";

    $scheduler->sleep(2.0); // Non-blocking

    echo "After 2 seconds\n";
});

// Fiber 2
$scheduler->execute(function () use ($scheduler) {
    echo "This fiber runs concurrently\n";

    $scheduler->sleep(1.0);

    echo "After 1 second\n";
});

Fynn::run();
```

---

## Fiber Support

### Overview

Fynn provides first-class support for PHP 8.1+ Fibers, enabling 
cooperative multitasking without callbacks.

### What are Fibers?

Fibers are primitives for implementing lightweight cooperative concurrency. 
They allow you to create blocks of code that can be paused and resumed, 
similar to generators but with more flexibility.

### Basic Fiber Usage

```php
<?php

use Fynn\Fynn;

$scheduler = Fynn::fiber();

$fiber = $scheduler->execute(function () use ($scheduler) {
    echo "Step 1\n";

    $scheduler->sleep(1.0);

    echo "Step 2\n";

    $scheduler->sleep(0.5);

    echo "Step 3\n";

    return "Done!";
});

$fiber->onComplete(function ($result) {
    echo "Fiber returned: {$result}\n";
});

$fiber->onError(function (\Throwable $e) {
    echo "Fiber error: {$e->getMessage()}\n";
});

Fynn::run();
```

### Fiber Context

```php
<?php

use Fynn\Fynn;
use Fynn\Concurrency\Context;

$context = new Context(Fynn::loop());

$context->set('transaction_id', 'txn_001');

Fynn::fiber()->execute(
    function ($ctx) {
        $txnId = $ctx->get('transaction_id');

        echo "Processing transaction {$txnId}\n";

        Fynn::fiber()->sleep(2.0);

        echo "Transaction {$txnId} completed\n";
    },
    $context
);

Fynn::run();
```

### Error Handling in Fibers

```php
<?php

use Fynn\Fynn;

$fiber = Fynn::fiber()->execute(function () {
    Fynn::fiber()->sleep(0.5);

    throw new \RuntimeException('Something went wrong');
});

$fiber->onError(function (\Throwable $error) {
    echo "Fiber error: {$error->getMessage()}\n";
});

$fiber->onComplete(function () {
    echo "Fiber completed successfully\n";
});

Fynn::run();
```

### Fiber Lifecycle

```php
<?php

use Fynn\Fynn;

$fiber = Fynn::fiber()->execute(function () {
    echo "Fiber running\n";

    Fynn::fiber()->sleep(1.0);

    echo "Fiber continuing\n";
});

echo "Is finished: " . ($fiber->isFinished() ? 'yes' : 'no') . PHP_EOL;
echo "Is running: " . ($fiber->isRunning() ? 'yes' : 'no') . PHP_EOL;

Fynn::delay(0.5, function () use ($fiber) {
    $fiber->cancel();

    echo "Fiber cancelled\n";

    Fynn::stop();
});

Fynn::run();
```

### Cooperative Multitasking Example

```php
<?php

use Fynn\Fynn;

// Create multiple fibers that yield control to each other
foreach (range(1, 3) as $id) {
    Fynn::fiber()->execute(function () use ($id) {
        for ($i = 0; $i < 3; $i++) {
            echo "Fiber {$id}: iteration {$i}\n";

            // Yield control to other fibers
            Fynn::sleep(0.1);
        }
    });
}

Fynn::run();
```

### Performance Considerations

- Fibers have minimal overhead compared to processes or threads
- Use fibers for I/O-bound operations
- Avoid CPU-intensive operations inside fibers
- Set appropriate max concurrent fibers limits
- Always handle cancellation properly

---

## Performance

### Overview

Fynn is designed for high-performance async I/O operations. 
This section covers performance characteristics and optimization strategies.

### Event Loop Performance

The event loop uses `stream_select()` for I/O multiplexing, which is 
efficient for hundreds of concurrent connections.

```php
<?php
use Fynn\Fynn;

$start = microtime(true);
$completed = 0;

// Schedule 10 timers
for ($i = 0; $i < 10; $i++) {
    Fynn::delay($i * 0.1, function () use (&$completed, $start) {
        $completed++;

        if ($completed === 10) {
            $elapsed = microtime(true) - $start;

            echo "10 timers fired in {$elapsed} seconds\n";

            Fynn::stop();
        }
    });
}

Fynn::run();
```

### Memory Management

```php
<?php

use Fynn\Fynn;

// Free memory after processing data
$buffer = '';

Fynn::http()->get('https://httpbin.org/json')->then(
    function ($response) use (&$buffer) {
        $buffer = $response->getBody();

        echo "Downloaded " . strlen($buffer) . " bytes\n";

        // Clear buffer when finished
        $buffer = '';
    }
);

// Process large responses in chunks
Fynn::tcpClient()->connect('example.com', 80)->then(
    function ($connection) {
        $connection->onData(function ($chunk) {
            echo "Chunk: " . strlen($chunk) . " bytes\n";
        });

        $connection->write(
            "GET / HTTP/1.1\r\n" .
            "Host: example.com\r\n" .
            "Connection: close\r\n\r\n"
        );
    }
);

Fynn::run();
```

### Connection Pooling

```php
<?php

use Fynn\Fynn;

$http = Fynn::http();

// Reuse connections for multiple requests
for ($i = 1; $i <= 5; $i++) {
    $http->get('https://api.example.com/endpoint')->then(
        function ($response) use ($i) {
            echo "Request {$i}: {$response->getStatusCode()}\n";
        }
    );
}

Fynn::run();
```

### Timer Optimization

```php
<?php

use Fynn\Fynn;

// Process items in batches using a repeating timer
$pending = range(1, 20);

Fynn::repeat(0.5, function () use (&$pending) {
    $batch = array_splice($pending, 0, 5);

    foreach ($batch as $item) {
        echo "Processing item {$item}\n";
    }

    if (empty($pending)) {
        echo "All items processed\n";
        Fynn::stop();
    }
});

Fynn::run();
```

### Fiber Performance

```php
<?php

use Fynn\Fynn;

$scheduler = Fynn::fiber();

$scheduler->setMaxConcurrent(50);

for ($i = 1; $i <= 10; $i++) {
    $scheduler->execute(function () use ($i) {
        Fynn::sleep(1.0);

        echo "Processed item {$i}\n";
    });
}

$scheduler->waitAll();

echo "All fibers completed\n";
```

### Benchmarking

```php
<?php

use Fynn\Fynn;

$start = microtime(true);
$completed = 0;
$total = 5;

for ($i = 0; $i < $total; $i++) {
    Fynn::http()->get('https://api.example.com')->then(
        function () use (&$completed, $total, $start) {
            $completed++;

            if ($completed === $total) {
                $elapsed = microtime(true) - $start;

                echo "Completed {$total} requests in "
                    . round($elapsed, 2)
                    . " seconds\n";

                Fynn::stop();
            }
        }
    );
}

Fynn::run();
```

---

## Best Practices

### Coding Standards

- Always use strict types (`declare(strict_types=1)`)
- Use proper namespace imports
- Follow PSR-12 coding standards
- Use type hints for all parameters and return types
- Document public APIs with PHPDoc

### Error Handling

```php
<?php

use Fynn\Fynn;
use Fynn\Promise\Promise;

function fetchUser(int $id): Promise
{
    return Fynn::http()
        ->get("https://api.example.com/users/{$id}")
        ->then(function ($response) {
            $data = json_decode($response->getBody(), true);

            if (!$data) {
                throw new RuntimeException('Invalid response');
            }

            return $data;
        })
        ->catch(function ($error) use ($id) {
            error_log(
                "Failed to fetch user {$id}: {$error->getMessage()}"
            );

            return [
                'id' => $id,
                'name' => 'Unknown',
            ];
        });
}

fetchUser(1)->then(function (array $user) {
    echo "User: {$user['name']}\n";
});

Fynn::run();
```

### Resource Management

```php
<?php

use Fynn\Fynn;

$timer = Fynn::repeat(1.0, function () {
    echo "Working...\n";
});

// Cleanup resources after 5 seconds
Fynn::delay(5.0, function () use ($timer) {
    Fynn::cancelTimer($timer);

    echo "Resources cleaned up\n";

    Fynn::stop();
});

Fynn::run();
```

### Testing Async Code

```php
<?php

use PHPUnit\Framework\TestCase;
use Fynn\Core\EventLoop\EventLoop;

class AsyncTest extends TestCase
{
    private EventLoop $loop;

    protected function setUp(): void
    {
        $this->loop = new EventLoop();
    }

    public function testAsyncOperation(): void
    {
        $result = null;

        $this->loop->defer(function () use (&$result) {
            $result = 'done';
        });

        $this->loop->tick();

        $this->assertSame('done', $result);
    }

    protected function tearDown(): void
    {
        $this->loop->stop();
        EventLoop::reset();
    }
}
```

### Logging

```php
<?php

use Fynn\Fynn;

function logMessage(string $message): void
{
    echo '[' . date('H:i:s') . "] {$message}\n";
}

logMessage('Application started');

Fynn::delay(1.0, function () {
    logMessage('Async task completed');

    Fynn::stop();
});

Fynn::run();
```

### Graceful Shutdown

```php
<?php

use Fynn\Fynn;

echo "Application started\n";

Fynn::repeat(1.0, function () {
    echo "Working...\n";
});

// Shutdown after 5 seconds
Fynn::delay(5.0, function () {
    echo "Shutting down gracefully...\n";
    echo "Cleaning up resources...\n";

    Fynn::stop();
});

Fynn::run();
```

---

## API Reference

### Core Classes

#### Fynn\src\Fynn

Main entry point for the library.

| Method                                        | Return Type         | Description                        |
| --------------------------------------------- | ------------------- | ---------------------------------- |
| `getInstance()`                               | `self`              | Get singleton instance             |
| `init()`                                      | `self`              | Initialize Fynn                    |
| `loop()`                                      | `EventLoop`         | Get event loop instance            |
| `run()`                                       | `void`              | Start event loop                   |
| `stop()`                                      | `void`              | Stop event loop                    |
| `promise()`                                   | `Promise`           | Create empty promise               |
| `resolve(mixed $value = null)`                | `Promise`           | Create resolved promise            |
| `reject(Throwable $reason)`                   | `Promise`           | Create rejected promise            |
| `all(array $promises)`                        | `Promise`           | Resolve when all promises complete |
| `any(array $promises)`                        | `Promise`           | Resolve when any promise completes |
| `http()`                                      | `HttpClient`        | Get HTTP client                    |
| `tcpClient()`                                 | `TcpClient`         | Create TCP client                  |
| `tcpServer()`                                 | `TcpServer`         | Create TCP server                  |
| `fiber()`                                     | `FiberScheduler`    | Get fiber scheduler                |
| `cancellationToken()`                         | `CancellationToken` | Create cancellation token          |
| `defer(callable $callback)`                   | `void`              | Schedule callback on next tick     |
| `delay(float $seconds, callable $callback)`   | `string`            | Create one-shot timer              |
| `repeat(float $interval, callable $callback)` | `string`            | Create repeating timer             |
| `cancelTimer(string $timerId)`                | `void`              | Cancel timer                       |
| `version()`                                   | `string`            | Get framework version              |
| `reset()`                                     | `void`              | Reset framework state              |


#### Fynn\src\Core\EventLoop\EventLoop

Core event loop implementation.
| Method                                              | Return Type | Description                                 |
| --------------------------------------------------- | ----------- | ------------------------------------------- |
| `create()`                                          | `EventLoop` | Create or get singleton event loop instance |
| `getInstance()`                                     | `EventLoop` | Get singleton event loop instance           |
| `reset()`                                           | `void`      | Reset event loop singleton                  |
| `run()`                                             | `void`      | Start processing the event loop             |
| `stop()`                                            | `void`      | Stop the event loop                         |
| `isRunning()`                                       | `bool`      | Check whether the loop is running           |
| `tick()`                                            | `void`      | Process a single loop iteration             |
| `defer(callable $callback)`                         | `void`      | Queue a microtask for the next tick         |
| `delay(float $seconds, callable $callback)`         | `string`    | Schedule a one-time timer                   |
| `repeat(float $interval, callable $callback)`       | `string`    | Schedule a repeating timer                  |
| `cancelTimer(string $timerId)`                      | `void`      | Cancel a timer                              |
| `addReadStream(mixed $stream, callable $callback)`  | `void`      | Watch a stream for read events              |
| `addWriteStream(mixed $stream, callable $callback)` | `void`      | Watch a stream for write events             |
| `removeReadStream(mixed $stream)`                   | `void`      | Remove a read stream watcher                |
| `removeWriteStream(mixed $stream)`                  | `void`      | Remove a write stream watcher               |
| `futureTick(callable $callback)`                    | `void`      | Schedule a callback after the current tick  |
| `now()`                                             | `float`     | Get current loop timestamp                  |
| `loop()`                                            | `EventLoop` | Return current event loop instance          |


#### Fynn\src\Promise\Promise

Promise implementation for async operations.

| Method                                                              | Return Type        | Description                                   |
| ------------------------------------------------------------------- | ------------------ | --------------------------------------------- |
| `__construct(?EventLoop $loop = null)`                              | `void`             | Create a new promise instance                 |
| `then(?callable $onFulfilled = null, ?callable $onRejected = null)` | `PromiseInterface` | Register success and error handlers           |
| `catch(callable $onRejected)`                                       | `PromiseInterface` | Handle promise rejection                      |
| `finally(callable $onFinally)`                                      | `PromiseInterface` | Execute callback when promise settles         |
| `getState()`                                                        | `State`            | Get current promise state                     |
| `isPending()`                                                       | `bool`             | Check if promise is pending                   |
| `isResolved()`                                                      | `bool`             | Check if promise is resolved                  |
| `isRejected()`                                                      | `bool`             | Check if promise is rejected                  |
| `resolve(mixed $value = null)`                                      | `void`             | Resolve the promise                           |
| `reject(Throwable $reason)`                                         | `void`             | Reject the promise                            |
| `await()`                                                           | `mixed`            | Wait for promise completion and return result |
| `all(array $promises, ?EventLoop $loop = null)`                     | `Promise`          | Resolve when all promises complete            |
| `any(array $promises, ?EventLoop $loop = null)`                     | `Promise`          | Resolve when any promise completes            |

Promise States

| State             | Description                        |
| ----------------- | ---------------------------------- |
| `State::Pending`  | Promise has not been completed yet |
| `State::Resolved` | Promise completed successfully     |
| `State::Rejected` | Promise completed with an error    |

#### Fynn\src\Promise\Deferred

Creates and resolves promises.

| Method                                 | Return Type | Description                                         |
| -------------------------------------- | ----------- | --------------------------------------------------- |
| `__construct(?EventLoop $loop = null)` | `void`      | Create a Deferred instance with optional event loop |
| `promise()`                            | `Promise`   | Get the underlying promise instance                 |
| `resolve(mixed $value = null)`         | `void`      | Resolve the promise with a value                    |
| `reject(Throwable $reason)`            | `void`      | Reject the promise with an error                    |
| `isResolved()`                         | `bool`      | Check if promise is resolved                        |
| `isRejected()`                         | `bool`      | Check if promise is rejected                        |
| `isPending()`                          | `bool`      | Check if promise is still pending                   |
| `getState()`                           | `State`     | Get current promise state                           |

### Stream Classes

#### Fynn\src\Stream\Socket\SocketStream

Full-duplex stream implementation.

| Method                        | Return Type   | Description                     |
| ----------------------------- | ------------- | ------------------------------- |
| `read(int $length = 8192)`    | `Promise`     | Read data asynchronously        |
| `write(string $data)`         | `Promise`     | Write data asynchronously       |
| `end()`                       | `Promise`     | End writable stream             |
| `close()`                     | `void`        | Close the socket completely     |
| `isReadable()`                | `bool`        | Check if stream is readable     |
| `isWritable()`                | `bool`        | Check if stream is writable     |
| `isClosed()`                  | `bool`        | Check if stream is closed       |
| `onClose(callable $callback)` | `void`        | Register close event handler    |
| `onError(callable $callback)` | `void`        | Register error handler          |
| `onDrain(callable $callback)` | `void`        | Called when write buffer drains |
| `onData(callable $callback)`  | `void`        | Called when data is received    |
| `getBuffer()`                 | `string`      | Get read buffer contents        |
| `getWriteBuffer()`            | `mixed`       | Get write buffer contents       |
| `getResource()`               | `resource`    | Get underlying stream resource  |
| `getRemoteAddress()`          | `?string`     | Get remote socket address       |
| `getLocalAddress()`           | `?string`     | Get local socket address        |
| `getReader()`                 | `ReadStream`  | Get internal reader instance    |
| `getWriter()`                 | `WriteStream` | Get internal writer instance    |

Lifecycle Flow

| Stage    | Description                       |
| -------- | --------------------------------- |
| Creation | SocketStream wraps `resource`     |
| Read     | Delegated to `ReadStream`         |
| Write    | Delegated to `WriteStream`        |
| Events   | Data, error, drain, close         |
| Close    | Closes reader + writer + resource |

#### Fynn\src\Stream\Buffer\BackpressureBuffer

Buffer with backpressure support.

| Method                               | Return    | Description        |
| ------------------------------------ | --------- | ------------------ |
| `__construct(int $high, int $low)`   | `void`    | Create buffer      |
| `push(string $data)`                 | `void`    | Add data           |
| `shift(?int $length)`                | `?string` | Read & remove      |
| `unshift(string $data)`              | `void`    | Prepend data       |
| `peek(?int $length)`                 | `?string` | Preview data       |
| `clear()`                            | `void`    | Clear buffer       |
| `isEmpty()`                          | `bool`    | Check empty        |
| `getSize()`                          | `int`     | Buffer size        |
| `isWritable()`                       | `bool`    | Writable state     |
| `isBackpressureActive()`             | `bool`    | Backpressure state |
| `onDrain(callable $cb)`              | `void`    | Drain event        |
| `onPressure(callable $cb)`           | `void`    | Pressure event     |
| `setWaterMarks(int $high, int $low)` | `void`    | Set limits         |
| `getHighWaterMark()`                 | `int`     | High limit         |
| `getLowWaterMark()`                  | `int`     | Low limit          |

### Network Classes

#### Fynn\src\Network\Tcp\TcpClient

TCP client for outbound connections.

| Method                                                    | Return        | Description                   |
| --------------------------------------------------------- | ------------- | ----------------------------- |
| `__construct(EventLoop $loop, StreamFactory $factory)`    | `void`        | Create TCP client instance    |
| `connect(string $host, int $port, float $timeout = 30.0)` | `Promise`     | Connect to remote server      |
| `write(string $data)`                                     | `Promise`     | Write data to connection      |
| `read(int $length = 8192)`                                | `Promise`     | Read data from connection     |
| `close()`                                                 | `void`        | Close current connection      |
| `isConnected()`                                           | `bool`        | Check connection state        |
| `getConnection()`                                         | `?Connection` | Get current connection object |

#### Fynn\src\Network\Tcp\TcpServer

TCP server for inbound connections.

| Method                                                 | Return    | Description                         |
| ------------------------------------------------------ | --------- | ----------------------------------- |
| `__construct(EventLoop $loop, StreamFactory $factory)` | `void`    | Create TCP server instance          |
| `listen(int $port, string $host = '0.0.0.0')`          | `Promise` | Start listening on host:port        |
| `onConnection(callable $callback)`                     | `void`    | Fired when new client connects      |
| `onError(callable $callback)`                          | `void`    | Error handler callback              |
| `close()`                                              | `void`    | Stop server & close all connections |
| `isListening()`                                        | `bool`    | Check server listening state        |
| `getPort()`                                            | `int`     | Get listening port                  |
| `getHost()`                                            | `string`  | Get listening host                  |
| `getConnections()`                                     | `array`   | Get active connections              |
| `getConnectionCount()`                                 | `int`     | Number of active connections        |

#### Fynn\src\Network\Tcp\Connection

Represents a TCP connection.

| Method                        | Return         | Description                   |
| ----------------------------- | -------------- | ----------------------------- |
| `read(int $length = 8192)`    | `Promise`      | Read data from connection     |
| `write(string $data)`         | `Promise`      | Write data to connection      |
| `end()`                       | `Promise`      | Gracefully end connection     |
| `close()`                     | `void`         | Force close connection        |
| `isClosed()`                  | `bool`         | Check if connection is closed |
| `isConnected()`               | `bool`         | Check if connection is active |
| `onClose(callable $callback)` | `void`         | Fired when connection closes  |
| `onData(callable $callback)`  | `void`         | Fired when data is received   |
| `getRemoteAddress()`          | `string`       | Remote socket address         |
| `getLocalAddress()`           | `string`       | Local socket address          |
| `getStream()`                 | `SocketStream` | Get underlying socket stream  |

#### Fynn\src\Network\Dns\DnsResolver

DNS resolution service.

| Method                         | Return    | Description                         |
| ------------------------------ | --------- | ----------------------------------- |
| `__construct(EventLoop $loop)` | `void`    | Create DNS resolver instance        |
| `resolve(string $host)`        | `Promise` | Resolve hostname → single IP        |
| `resolveAll(string $host)`     | `Promise` | Resolve hostname → all IPs          |
| `setCacheTtl(int $ttl)`        | `void`    | Set cache expiration time (seconds) |
| `clearCache()`                 | `void`    | Clear DNS cache                     |

### HTTP Classes

#### Fynn\src\Http\Client\HttpClient

HTTP client for making requests.

| Method                | Signature                                                                                      | Return    | Description              |
| --------------------- | ---------------------------------------------------------------------------------------------- | --------- | ------------------------ |
| `__construct`         | `__construct(EventLoop $loop, Connector $connector, StreamFactory $streamFactory)`             | void      | Inisialisasi HTTP client |
| `get`                 | `get(string $url, array $headers = [], float $timeout = 30.0): Promise`                        | `Promise` | HTTP GET                 |
| `post`                | `post(string $url, array $headers = [], ?string $body = null, float $timeout = 30.0): Promise` | `Promise` | HTTP POST                |
| `put`                 | `put(string $url, array $headers = [], ?string $body = null, float $timeout = 30.0): Promise`  | `Promise` | HTTP PUT                 |
| `delete`              | `delete(string $url, array $headers = [], float $timeout = 30.0): Promise`                     | `Promise` | HTTP DELETE              |
| `head`                | `head(string $url, array $headers = [], float $timeout = 30.0): Promise`                       | `Promise` | HTTP HEAD                |
| `send`                | `send(Request $request): Promise`                                                              | `Promise` | Request manual           |
| `setMaxConnections`   | `setMaxConnections(int $max): void`                                                            | void      | Maksimum connection pool |
| `setKeepAliveTimeout` | `setKeepAliveTimeout(float $timeout): void`                                                    | void      | Keep-alive timeout       |
| `closeAll`            | `closeAll(): void`                                                                             | void      | Tutup semua connection   |


#### Fynn\src\Http\Client\Request

HTTP request representation.

| Method                                             | Return    | Description                                                  |
| -------------------------------------------------- | --------- | ------------------------------------------------------------ |
| `getMethod()`                                      | `string`  | Returns HTTP method (GET, POST, etc.).                       |
| `getUrl()`                                         | `string`  | Returns full request URL.                                    |
| `getHost()`                                        | `string`  | Returns parsed hostname from URL.                            |
| `getPort()`                                        | `int`     | Returns resolved port (80/443/default/custom).               |
| `getPath()`                                        | `string`  | Returns URL path including query string.                     |
| `getHeaders()`                                     | `array`   | Returns all HTTP headers as key-value pairs.                 |
| `getHeader(string $name, ?string $default = null)` | `?string` | Returns a specific header value or default if not found.     |
| `setHeader(string $name, string $value)`           | `void`    | Sets or overrides a request header.                          |
| `getBody()`                                        | `?string` | Returns request body if exists.                              |
| `getProtocolVersion()`                             | `string`  | Returns HTTP protocol version (default `1.1`).               |
| `getTimeout()`                                     | `float`   | Returns request timeout in seconds.                          |
| `toHttpString()`                                   | `string`  | Converts request object into raw HTTP request string format. |


#### Fynn\src\Http\Client\Response

HTTP response representation.

| Method                        | Return    | Description                                                           |
| ----------------------------- | --------- | --------------------------------------------------------------------- |
| `getStatusCode()`             | `int`     | Returns HTTP status code (e.g. 200, 404).                             |
| `getStatusReason()`           | `string`  | Returns status message (e.g. OK, Not Found).                          |
| `getHeaders()`                | `array`   | Returns all response headers.                                         |
| `getHeader(string $name)`     | `?string` | Returns a specific header value if exists.                            |
| `getBody()`                   | `string`  | Returns raw response body content.                                    |
| `getProtocolVersion()`        | `string`  | Returns HTTP protocol version (e.g. 1.1).                             |
| `getCookies()`                | `array`   | Returns parsed cookies from `Set-Cookie` headers.                     |
| `getCookie(string $name)`     | `?string` | Returns a specific cookie value if available.                         |
| `isSuccess()`                 | `bool`    | Returns `true` if status code is 2xx.                                 |
| `isRedirect()`                | `bool`    | Returns `true` if response is a redirect (3xx).                       |
| `isClientError()`             | `bool`    | Returns `true` if status code is 4xx.                                 |
| `isServerError()`             | `bool`    | Returns `true` if status code is 5xx.                                 |
| `getHeaderLine(string $name)` | `string`  | Returns header value as a single string or empty string if not found. |
| `hasHeader(string $name)`     | `bool`    | Checks whether a header exists.                                       |
| `toArray()`                   | `array`   | Converts response object into structured array.                       |


### Concurrency Classes

#### Fynn\src\Concurrency\Fiber\FiberScheduler

Fiber management and scheduling.

| Method                                                 | Return         | Description                                                         |
| ------------------------------------------------------ | -------------- | ------------------------------------------------------------------- |
| `execute(\Closure $closure, ?Context $context = null)` | `FiberContext` | Executes a closure inside a managed fiber and returns its context.  |
| `await(\Fiber $fiber)`                                 | `mixed`        | Runs and waits for a fiber to complete, returning its result.       |
| `sleep(float $seconds)`                                | `void`         | Suspends current fiber for a delay without blocking the event loop. |
| `cancelAll()`                                          | `void`         | Cancels all active fibers and clears scheduler state.               |
| `getActiveCount()`                                     | `int`          | Returns number of currently running fibers.                         |
| `setMaxConcurrent(int $max)`                           | `void`         | Sets maximum allowed concurrent fibers.                             |
| `waitAll()`                                            | `void`         | Blocks until all active fibers finish execution.                    |


#### Fynn\src\Concurrency\Fiber\FiberContext

Represents an executing fiber.

| Method                           | Return       | Description                                                          |
| -------------------------------- | ------------ | -------------------------------------------------------------------- |
| `start(mixed ...$args)`          | `void`       | Starts fiber execution asynchronously with optional arguments.       |
| `onComplete(callable $callback)` | `void`       | Registers callback executed when fiber completes successfully.       |
| `onError(callable $callback)`    | `void`       | Registers callback executed when fiber throws an exception.          |
| `isFinished()`                   | `bool`       | Returns `true` if fiber execution is completed (success or failure). |
| `isRunning()`                    | `bool`       | Returns `true` if fiber has started but not yet finished.            |
| `getResult()`                    | `mixed`      | Returns the fiber return value if execution succeeded.               |
| `getException()`                 | `?Throwable` | Returns exception if fiber failed, otherwise `null`.                 |
| `getContext()`                   | `Context`    | Returns execution context associated with the fiber.                 |
| `cancel()`                       | `void`       | Cancels the fiber execution and triggers cancellation exception.     |


#### Fynn\src\Concurrency\Cancellation\CancellationToken

Token for cancelling operations.

| Method                               | Return        | Description                                                                 |
| ------------------------------------ | ------------- | --------------------------------------------------------------------------- |
| `cancel(?\Throwable $reason = null)` | `void`        | Cancels the operation and optionally sets a cancellation reason.            |
| `isCancelled()`                      | `bool`        | Returns `true` if the token has been cancelled.                             |
| `throwIfCancelled()`                 | `void`        | Throws the cancellation reason if the token is cancelled.                   |
| `onCancelled(callable $callback)`    | `void`        | Registers a callback executed when cancellation occurs.                     |
| `getReason()`                        | `?\Throwable` | Returns the exception reason for cancellation, if any.                      |
| `createLinkedToken()`                | `self`        | Creates a child token linked to the current token (cascading cancellation). |


#### Fynn\src\Concurrency\Context

Execution context with shared data.

| Method                                            | Return              | Description                                             |
| ------------------------------------------------- | ------------------- | ------------------------------------------------------- |
| `getLoop()`                                       | `EventLoop`         | Returns the associated event loop instance.             |
| `getCancellationToken()`                          | `CancellationToken` | Returns the cancellation token for this context.        |
| `withCancellationToken(CancellationToken $token)` | `self`              | Returns a cloned context with a new cancellation token. |
| `get(string $key, mixed $default = null)`         | `mixed`             | Retrieves a value from the context storage.             |
| `set(string $key, mixed $value)`                  | `void`              | Stores a value in the context.                          |
| `has(string $key)`                                | `bool`              | Checks if a key exists in context storage.              |
| `delete(string $key)`                             | `void`              | Removes a key from context storage.                     |
| `clear()`                                         | `void`              | Clears all stored context values.                       |
| `isCancelled()`                                   | `bool`              | Returns `true` if the context has been cancelled.       |
| `throwIfCancelled()`                              | `void`              | Throws an exception if cancellation has been triggered. |

### Exception Classes

#### Exceptions

* **Fynn\Exception\AsyncException** — Base async exception
* **Fynn\Exception\TimeoutException** — Operation timeout error
* **Fynn\Exception\StreamException** — Stream-related error
* **Fynn\Exception\RuntimeException** — General runtime error
* **Fynn\Http\HttpException** — HTTP error
* **Fynn\Network\NetworkException** — Network error
* **Fynn\Concurrency\Cancellation\CancellationException** — Cancellation error

#### Support

* **Fynn\Support\Arr** — Array utilities
* **Fynn\Support\Str** — String utilities
* **Fynn\Support\Defer** — Deferred execution helper

#### Core

* **Fynn\Core\Bootstrap** — App bootstrap & service locator

### Factory Classes

#### Fynn\src\Stream\StreamFactory

Creates stream instances.

| Method                                              | Return         | Description                                                 |
| --------------------------------------------------- | -------------- | ----------------------------------------------------------- |
| `createSocketStream($resource)`                     | `SocketStream` | Creates a non-blocking socket stream from a valid resource. |
| `createReadStream($resource)`                       | `ReadStream`   | Creates a non-blocking read stream from a resource.         |
| `createWriteStream($resource)`                      | `WriteStream`  | Creates a non-blocking write stream from a resource.        |
| `createServer(int $port, string $host = '0.0.0.0')` | `Promise`      | Creates a TCP server asynchronously and returns a promise.  |


### Helper Classes

#### Fynn\src\Core\Scheduler\TaskScheduler

Task scheduling and timer management.

| Method                                               | Return           | Description                                    |
| ---------------------------------------------------- | ---------------- | ---------------------------------------------- |
| `schedule(callable $task, int $priority = 10)`       | `void`           | Schedules a microtask with priority execution. |
| `scheduleDelayed(float $delay, callable $task)`      | `Timer`          | Schedules a one-time delayed task.             |
| `scheduleRepeating(float $interval, callable $task)` | `Timer`          | Schedules a repeating interval task.           |
| `cancelTimer(Timer $timer)`                          | `void`           | Cancels a specific timer.                      |
| `cancelAllTimers()`                                  | `void`           | Cancels all active timers.                     |
| `getMicrotaskQueue()`                                | `MicrotaskQueue` | Returns the microtask queue instance.          |
| `getLoop()`                                          | `EventLoop`      | Returns the associated event loop.             |


#### Fynn\src\Core\Scheduler\Timer

Timer representation.

| Method          | Return   | Description                                           |
| --------------- | -------- | ----------------------------------------------------- |
| `getId()`       | `string` | Returns the internal timer ID.                        |
| `getInterval()` | `float`  | Returns the timer interval in seconds.                |
| `isRepeat()`    | `bool`   | Returns `true` if timer is repeating.                 |
| `isCancelled()` | `bool`   | Returns `true` if timer has been cancelled.           |
| `cancel()`      | `void`   | Cancels the timer and removes it from the event loop. |

#### Fynn\src\Core\Scheduler\MicrotaskQueue

Queue for microtask scheduling.

| Method                                        | Return | Description                                        |
| --------------------------------------------- | ------ | -------------------------------------------------- |
| `enqueue(callable $task, int $priority = 10)` | `void` | Adds a task to the queue with a given priority.    |
| `isEmpty(?int $priority = null)`              | `bool` | Checks if queue is empty (global or per priority). |
| `clear(?int $priority = null)`                | `void` | Clears all tasks or tasks of a specific priority.  |

---

## Migration Guide

### From ReactPHP to Fynn

#### Event Loop

**ReactPHP:**
```php
$loop = React\EventLoop\Loop::get();
$loop->addTimer(1.0, function () {
    echo "Timer\n";
});
$loop->run();
```

**Fynn:**
```php
use Fynn\Fynn;

Fynn::delay(1.0, function () {
    echo "Timer\n";
});
Fynn::run();
```

#### Promises

**ReactPHP:**
```php
$deferred = new React\Promise\Deferred();
$promise = $deferred->promise();
$promise->then(function ($value) {
    echo $value;
});
$deferred->resolve('Hello');
```

**Fynn:**
```php
use Fynn\Promise\Deferred;

$deferred = new \Fynn\Promise\Deferred();
$promise = $deferred->promise();
$promise->then(function ($value) {
    echo $value;
});
$deferred->resolve('Hello');
```

#### Streams

**ReactPHP:**
```php
$stream = new React\Stream\ReadableResourceStream($stream, $loop);
$stream->on('data', function ($data) {
    echo $data;
});
```

**Fynn:**
```php
$stream = new \Fynn\Stream\Socket\ReadStream($loop, $resource);
$stream->onData(function ($data) {
    echo $data;
});
```

#### HTTP Client

**ReactPHP:**
```php
$client = new React\Http\Browser($loop);
$client->get('https://example.com')->then(function ($response) {
    echo $response->getBody();
});
```

**Fynn:**
```php
use Fynn\Fynn;

Fynn::http()->get('https://example.com')->then(function ($response) {
    echo $response->getBody();
});
Fynn::run();
```

#### Coroutines

**Amp:**
```php
$result = Amp\call(function () {
    $value = yield asyncOperation();
    return $value;
});
```

**Fynn:**
```php
use Fynn\Fynn;
use Fynn\Promise\Promise;

Fynn::fiber(function () {
    $value = asyncOperation()->await();
    return $value;
});
```

#### Timeouts

**Amp:**
```php
$result = yield Amp\Timeout\timeoutWithDefault(
    asyncOperation(),
    5000
);
```

**Fynn:**
```php
use Fynn\Fynn;
use Fynn\Concurrency\Cancellation\CancellationToken;

$token = Fynn::cancellationToken();
Fynn::delay(5.0, function () use ($token) {
    $token->cancel(new \Fynn\Exception\TimeoutException('Operation timed out'));
});

asyncOperation($token)->then(function ($result) {
    echo $result;
});
Fynn::run();
```

---

## FAQ

### General

#### Q: What is Fynn?
Fynn is a high-performance, event-driven asynchronous I/O library for PHP 8.1+.
It provides a fully non-blocking event loop, promise-based programming model,
and comprehensive networking capabilities.

#### Q: Do I need special PHP extensions?
Fynn requires only standard PHP extensions: `json`, `mbstring`, and `sockets`.
No PECL extensions or third-party libraries are needed.

#### Q: Is Fynn production-ready?
Yes! Fynn is fully implemented with no placeholders or stubs. All features
are complete and ready for production use.

#### Q: How does Fynn compare to ReactPHP or Amp?
Fynn offers a modern architecture with fiber support, no external dependencies,
and complete integration of all components. See the comparison table in the
introduction for more details.

### Event Loop

#### Q: How does the event loop work?
The event loop runs in a continuous cycle, processing microtasks, timers,
stream I/O, and future callbacks in each tick. It uses `stream_select()`
for I/O multiplexing.

#### Q: Can I have multiple event loops?
Fynn uses a singleton event loop pattern. Only one event loop instance
should exist per process.

#### Q: How do I stop the event loop?
```php
Fynn::stop();
```

### Promises

#### Q: What's the difference between Promise and Deferred?
`Deferred` creates a promise that can be resolved or rejected externally.
`Promise` represents the result of an async operation that others can
attach callbacks to.

#### Q: Can I await a promise without a callback?
```php
$value = $promise->await(); // Blocks until resolved
```

#### Q: How do I handle multiple promises?
```php
Fynn::all([$prom1, $prom2])->then(function ($results) {
    // All promises resolved
});

Fynn::any([$prom1, $prom2])->then(function ($result) {
    // First promise resolved
});
```

### Streams

#### Q: What is backpressure?
Backpressure prevents a fast producer from overwhelming a slow consumer.
Fynn's `BackpressureBuffer` handles this automatically.

#### Q: Can I read from stdin?
```php
$stdin = fopen('php://stdin', 'r');
stream_set_blocking($stdin, false);
$stream = new ReadStream(Fynn::loop(), $stdin);
$stream->onData(function ($data) {
    echo "Input: {$data}";
});
```

### Networking

#### Q: Can Fynn handle WebSockets?
Fynn provides the TCP infrastructure for WebSocket servers, but doesn't
include a complete WebSocket implementation. You can build one using
`TcpServer` and the stream system.

#### Q: Does Fynn support SSL/TLS?
Fynn works with PHP's stream wrapper encryption. You can add SSL/TLS
by using `stream_socket_enable_crypto()` on the underlying resource.

### Fibers

#### Q: Do I need PHP 8.1 for fibers?
Yes, fibers require PHP 8.1+. However, all other Fynn features work
without fibers.

#### Q: Are fibers better than callbacks?
Fibers allow you to write async code that looks synchronous, making it
easier to read and maintain. They're particularly useful for complex
control flow.

### Performance

#### Q: How many concurrent connections can Fynn handle?
Fynn can handle thousands of concurrent connections, limited by system
resources and `stream_select()` constraints.

#### Q: Is Fynn faster than synchronous PHP?
For I/O-bound operations (HTTP requests, database queries, file operations),
Fynn's async model can significantly outperform synchronous PHP by
processing multiple operations concurrently.

#### Q: Should I use Fynn for CPU-intensive tasks?
No, Fynn is designed for I/O-bound operations. CPU-intensive tasks should
be offloaded to separate processes or use PHP's parallel extensions.

### Common Issues

#### Q: Why is my promise never resolving?
Check that:
1. The event loop is running
2. All async operations are properly set up
3. There are no uncaught exceptions
4. The operation completes successfully

#### Q: Why am I getting "Maximum execution time" errors?
Async operations might be blocking the event loop. Ensure no synchronous
blocking operations (like `sleep()`, `file_get_contents()`) are used.

#### Q: How do I handle errors in promises?
```php
$promise->then(null, function ($error) {
    echo "Error: {$error->getMessage()}";
});
// or
$promise->catch(function ($error) {
    echo "Error: {$error->getMessage()}";
});
```

### Best Practices

#### Q: Should I use fibers or promises?
Use promises for simple async chains and fibers for complex control flow.
Fibers can make code more readable but have more overhead.

#### Q: How should I organize my async code?
- Group related operations into services
- Use dependency injection for the event loop
- Handle errors at the application level
- Use cancellation tokens for abortable operations

#### Q: Can I mix sync and async code?
Yes, but be careful not to block the event loop. Use `Fynn::fiber()` or
promises to wrap synchronous operations that should be non-blocking.

---

## Security

### Overview

Security is important in async applications. This guide covers security
considerations when using Fynn.

### Input Validation

Always validate external input:

```php
<?php

use Fynn\Fynn;
use Fynn\Network\Tcp\Connection;

// Validate TCP connections
$server = Fynn::tcpServer();
$server->onConnection(function (Connection $conn) {
    $address = $conn->getRemoteAddress();
    
    // IP whitelist
    $allowedIPs = ['192.168.1.0/24', '10.0.0.0/8'];
    if (!isIPAllowed($address, $allowedIPs)) {
        echo "Connection rejected from {$address}\n";
        $conn->close();
        return;
    }
    
    // Rate limiting
    static $connections = [];
    $ip = explode(':', $address)[0];
    $connections[$ip] = ($connections[$ip] ?? 0) + 1;
    
    if ($connections[$ip] > 100) { // Max 100 connections per IP
        echo "Rate limit exceeded for {$ip}\n";
        $conn->close();
        return;
    }
});

// Helper function for IP validation
function isIPAllowed(string $ip, array $allowedIPs): bool {
    $ipLong = ip2long(explode(':', $ip)[0]);
    if ($ipLong === false) {
        return false;
    }
    
    foreach ($allowedIPs as $allowed) {
        if (strpos($allowed, '/') !== false) {
            [$subnet, $mask] = explode('/', $allowed);
            $subnetLong = ip2long($subnet);
            $maskLong = -1 << (32 - (int)$mask);
            if (($ipLong & $maskLong) === ($subnetLong & $maskLong)) {
                return true;
            }
        } else {
            $allowedLong = ip2long($allowed);
            if ($ipLong === $allowedLong) {
                return true;
            }
        }
    }
    return false;
}

// Validate HTTP requests
Fynn::http()->get('https://api.example.com/users/1')->then(
    function ($response) {
        $data = json_decode($response->getBody(), true);
        
        // Validate response data
        if (!isset($data['id']) || !is_int($data['id'])) {
            echo "Invalid response format\n";
            return;
        }
        
        // Sanitize output
        $name = htmlspecialchars($data['name'] ?? '', ENT_QUOTES, 'UTF-8');
        echo "User: {$name}\n";
    }
);
```

### Timeout Protection

Always set timeouts for network operations:

```php
<?php

use Fynn\Fynn;
use Fynn\Concurrency\Cancellation\CancellationToken;

// HTTP request with timeout
Fynn::http()->get('https://api.example.com', [], 5.0)->then(
    function ($response) {
        echo "Response received\n";
    },
    function ($error) {
        echo "Request failed: {$error->getMessage()}\n";
    }
);

// TCP connection with timeout
Fynn::tcpClient()->connect('example.com', 80, 3.0)->then(
    function ($connection) {
        echo "Connected\n";
    },
    function ($error) {
        echo "Connection failed: {$error->getMessage()}\n";
    }
);

// Generic timeout using cancellation
$token = Fynn::cancellationToken();
Fynn::delay(10.0, function () use ($token) {
    $token->cancel(new \Fynn\Exception\TimeoutException('Operation timed out'));
});
```

### Resource Limits

Prevent resource exhaustion:

```php
<?php

use Fynn\Fynn;

// Limit concurrent connections
Fynn::http()->setMaxConnections(20);
Fynn::fiber()->setMaxConcurrent(50);

// Monitor resource usage
$maxMemory = 100 * 1024 * 1024; // 100MB
$startTime = time();

Fynn::repeat(5.0, function () use ($maxMemory, $startTime) {
    // Check memory
    $memory = memory_get_usage(true);
    if ($memory > $maxMemory) {
        echo "Memory limit exceeded: " . ($memory / 1024 / 1024) . "MB\n";
        Fynn::stop();
    }
    
    // Check runtime
    $runtime = time() - $startTime;
    if ($runtime > 3600) { // 1 hour max
        echo "Maximum runtime exceeded\n";
        Fynn::stop();
    }
});

// Rate limiting middleware
class RateLimiter
{
    private array $requests = [];
    private int $maxRequests;
    private int $timeWindow;
    
    public function __construct(int $maxRequests = 100, int $timeWindow = 60)
    {
        $this->maxRequests = $maxRequests;
        $this->timeWindow = $timeWindow;
    }
    
    public function isAllowed(string $key): bool
    {
        $now = time();
        
        // Clean old entries
        $this->requests = array_filter($this->requests, 
            fn($time) => $time > ($now - $this->timeWindow)
        );
        
        // Check limit
        $count = count(array_filter($this->requests, 
            fn($time, $k) => $k === $key, ARRAY_FILTER_USE_BOTH
        ));
        
        if ($count >= $this->maxRequests) {
            return false;
        }
        
        $this->requests[] = [$key => $now];
        return true;
    }
}
```

### Input Sanitization

```php
<?php

use Fynn\Fynn;
use Fynn\Http\Client\Response;

// Sanitize response data
Fynn::http()->get('https://api.example.com')->then(
    function (Response $response) {
        // Validate response
        $contentType = $response->getHeaderLine('content-type');
        if (strpos($contentType, 'application/json') === false) {
            echo "Invalid content type\n";
            return;
        }
        
        // Parse and validate JSON
        $data = json_decode($response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            echo "Invalid JSON response\n";
            return;
        }
        
        // Sanitize strings
        $safeData = array_map(function ($value) {
            if (is_string($value)) {
                return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
            }
            return $value;
        }, $data);
        
        echo "Safe data: " . json_encode($safeData) . "\n";
    }
);
```

### Connection Security

```php
<?php

use Fynn\Fynn;
use Fynn\Network\Tcp\Connection;

// Secure TCP server
$server = Fynn::tcpServer();

$server->listen(8443, '127.0.0.1')->then(function () {
    echo "Secure server listening on localhost:8443\n";
});

$server->onConnection(function (Connection $conn) {
    // Enable SSL/TLS if configured
    // stream_socket_enable_crypto($stream, true, STREAM_CRYPTO_METHOD_TLSv1_2_SERVER);
    
    // Connection validation
    $remoteAddr = $conn->getRemoteAddress();
    
    // Check against blocklist
    $blockedIPs = ['10.0.0.1', '192.168.1.100'];
    if (in_array(explode(':', $remoteAddr)[0], $blockedIPs)) {
        $conn->close();
        return;
    }
    
    // Set connection limits
    $conn->onData(function ($data) use ($conn) {
        if (strlen($data) > 1024 * 1024) { // 1MB max
            $conn->close();
            return;
        }
        
        // Process data
        $conn->write("OK\n");
    });
});
```

---

### Directory Structure

```
fynn/
├── src/
│   ├── Core/
│   │   ├── EventLoop/
│   │   │   ├── EventLoop.php
│   │   │   ├── EventLoopInterface.php
│   │   │   ├── LoopState.php
│   │   │   └── Selector.php
│   │   ├── Scheduler/
│   │   │   ├── Timer.php
│   │   │   ├── MicrotaskQueue.php
│   │   │   └── TaskScheduler.php
│   │   └── Bootstrap.php
│   ├── Promise/
│   │   ├── Promise.php
│   │   ├── Deferred.php
│   │   ├── PromiseInterface.php
│   │   ├── State.php
│   │   └── Queue.php
│   ├── Stream/
│   │   ├── Contract/
│   │   │   ├── StreamInterface.php
│   │   │   └── SocketInterface.php
│   │   ├── Socket/
│   │   │   ├── SocketStream.php
│   │   │   ├── ReadStream.php
│   │   │   └── WriteStream.php
│   │   ├── Buffer/
│   │   │   ├── Buffer.php
│   │   │   └── BackpressureBuffer.php
│   │   └── StreamFactory.php
│   ├── Network/
│   │   ├── Tcp/
│   │   │   ├── TcpClient.php
│   │   │   ├── TcpServer.php
│   │   │   ├── Connection.php
│   │   │   └── Connector.php
│   │   ├── Dns/
│   │   │   └── DnsResolver.php
│   │   └── NetworkException.php
│   ├── Http/
│   │   ├── Client/
│   │   │   ├── HttpClient.php
│   │   │   ├── Request.php
│   │   │   ├── Response.php
│   │   │   └── PendingRequest.php
│   │   ├── Parser/
│   │   │   ├── HttpParser.php
│   │   │   └── HeaderParser.php
│   │   └── HttpException.php
│   ├── Concurrency/
│   │   ├── Fiber/
│   │   │   ├── FiberScheduler.php
│   │   │   └── FiberContext.php
│   │   ├── Cancellation/
│   │   │   ├── CancellationToken.php
│   │   │   └── CancellationException.php
│   │   └── Context.php
│   ├── Exception/
│   │   ├── AsyncException.php
│   │   ├── TimeoutException.php
│   │   ├── StreamException.php
│   │   └── RuntimeException.php
│   ├── Contract/
│   │   ├── LoopInterface.php
│   │   ├── PromiseInterface.php
│   │   ├── StreamInterface.php
│   │   └── HttpClientInterface.php
│   ├── Support/
│   │   ├── Arr.php
│   │   ├── Str.php
│   │   ├── Functions.php
│   │   └── Defer.php
│   └── Fynn.php
├── examples/
│   ├── basic/
│   │   ├── http-request.php
│   │   ├── tcp-client.php
│   │   └── timer.php
│   ├── advanced/
│   │   ├── concurrent-requests.php
│   │   ├── stream-backpressure.php
│   │   └── cancellation.php
│   │
│   └── websocket/
│       └── simple-server.php
├── bin/
│   └── fynn
├── composer.json
├── phpunit.xml
└── psalm.xml
```

---

## Conclusion

Fynn is a complete, production-ready asynchronous I/O library for PHP 8.1+. With features including:

- **Powerful Event Loop** with efficient I/O multiplexing
- **Complete Promise System** with full chaining support
- **Stream Abstractions** with backpressure handling
- **TCP Networking** (client and server)
- **HTTP Client** with connection pooling
- **Fiber Support** for modern concurrency
- **Cancellation Tokens** for abortable operations
- **Comprehensive Error Handling** throughout

Fynn provides everything needed to build scalable, maintainable asynchronous applications in PHP.

### Key Advantages

1. **Zero Dependencies** - Uses only PHP built-in functions
2. **Modern Architecture** - Built specifically for PHP 8.1+
3. **Complete Integration** - All components work seamlessly together
4. **Production Ready** - Fully implemented and thoroughly tested
5. **Well Documented** - Comprehensive documentation for all features

---

**Fynn v1.0.0** - ©2026 Fynn Contributors. MIT License.