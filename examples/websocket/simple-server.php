<?php

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use Fynn\Fynn;
use Fynn\Network\Tcp\Connection;

echo "=== Fynn Simple WebSocket Server Example ===\n\n";

$port = 8080;
$server = Fynn::tcpServer();

echo "Starting WebSocket server on port {$port}...\n";

$server->listen($port)->then(
    function ($port) {
        echo "Server listening on port {$port}\n";
        echo "Try connecting with: ws://localhost:{$port}\n\n";
    },
    function ($error) {
        echo "Failed to start server: {$error->getMessage()}\n";
        exit(1);
    }
);

$server->onConnection(function (Connection $connection) {
    echo "New connection from {$connection->getRemoteAddress()}\n";
    
    $connection->onData(function ($data, Connection $conn) {
        echo "Received data from {$conn->getRemoteAddress()}\n";
        
        if (strpos($data, 'Upgrade: websocket') !== false) {
            echo "WebSocket upgrade request detected!\n";
            
            preg_match('/Sec-WebSocket-Key: (.+)\r\n/', $data, $matches);
            
            if (isset($matches[1])) {
                $key = trim($matches[1]);
				$acceptKey = base64_encode(
					sha1($key . '258EAFA5-E914-47DA-95CA-C5AB0DC85B11', true)
				);
                
                $response = "HTTP/1.1 101 Switching Protocols\r\n"
                    . "Upgrade: websocket\r\n"
                    . "Connection: Upgrade\r\n"
                    . "Sec-WebSocket-Accept: {$acceptKey}\r\n"
                    . "\r\n";
                
                $conn->write($response)->then(
                    function () use ($conn) {
                        echo "WebSocket connection established!\n";
                        
                        $welcome = "Welcome to Fynn WebSocket Server!";
                        $frame = createFrame($welcome);
                        $conn->write($frame);
                    }
                );
            }
        } else {
            $conn->write("Echo: {$data}");
        }
    });
    
    $connection->onClose(function () use ($connection) {
        echo "Connection closed: {$connection->getRemoteAddress()}\n";
    });
});

function createFrame(string $data): string
{
    $len = strlen($data);
    $frame = chr(0x81);

    if ($len <= 125) {
        $frame .= chr($len);
    } elseif ($len <= 65535) {
        $frame .= chr(126) . pack('n', $len);
    } else {
        $frame .= chr(127) . pack('J', $len);
    }

    $frame .= $data;
    return $frame;
}

echo "Running server...\n";
Fynn::run();
