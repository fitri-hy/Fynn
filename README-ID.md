# Dokumentasi Fynn [EN](./README.md)

> Fynn adalah pustaka I/O asinkron modern untuk PHP 8.1+ untuk aplikasi non-blocking yang skalabel.

## Pendahuluan

Fynn adalah pustaka I/O asinkron berkinerja tinggi berbasis event-driven untuk PHP 8.1+. Pustaka ini menyediakan event loop yang sepenuhnya non-blocking, model pemrograman berbasis promise, dan kemampuan jaringan yang komprehensif.

### Mengapa Fynn?

- **Arsitektur Modern**: Dibangun dari awal untuk PHP 8.1+ dengan dukungan Fibers
- **Siap Produksi**: Diimplementasikan sepenuhnya tanpa placeholder atau stub
- **Sistem Lengkap**: Semua terintegrasi — promise, stream, jaringan, dan HTTP
- **Tanpa Ketergantungan Eksternal**: Hanya menggunakan fungsi bawaan PHP
- **Dukungan Fiber**: Memanfaatkan PHP 8.1 Fibers untuk konkurensi
- **Backpressure Aman**: Manajemen buffer stream yang tepat
- **Sistem Pembatalan**: Dukungan cancellation token penuh

### Fitur Utama

- Mesin Event Loop yang sepenuhnya non-blocking
- Model pemrograman asinkron berbasis promise
- Jaringan TCP (klien/server) dengan stream asinkron
- Klien HTTP yang dibangun di atas event loop
- Konkurensi berbasis Fiber (PHP 8.1+)
- Penanganan stream dengan backpressure aman
- Sistem pembatalan dan timeout
- Lapisan resolusi DNS
- Penanganan error yang lengkap

### Perbandingan Cepat

| Fitur | Fynn | ReactPHP | Amp |
|-------|------|----------|-----|
| Dukungan PHP 8.1+ | ✓ | Terbatas | ✓ |
| Fibers | ✓ | ✗ | ✓ |
| Tanpa Dependensi | ✓ | ✗ | ✓ |
| Arsitektur Modern | ✓ | Legacy | ✓ |
| Integrasi Lengkap | ✓ | Sebagian | ✓ |

---

## Instalasi

### Persyaratan

- PHP 8.1 atau lebih tinggi
- Ekstensi PHP yang diperlukan:
  - `json`
  - `mbstring`
  - `sockets`
- Composer (untuk manajemen dependensi)

### Instalasi via Composer

```bash
composer require fynn/fynn
```

### Instalasi Manual

1. Clone atau unduh repositori
2. Jalankan `composer install` untuk menghasilkan autoloader
3. Sertakan autoloader di proyek Anda:

```php
require 'vendor/autoload.php';
```

### Memverifikasi Instalasi

Buat skrip uji sederhana:

```php
<?php

require 'vendor/autoload.php';

use Fynn\Fynn;

echo "Fynn v" . Fynn::version() . " berhasil diinstal!\n";

// Uji event loop
Fynn::delay(0.1, function () {
    echo "Event loop berfungsi!\n";
    Fynn::stop();
});

Fynn::run();
```

### Konfigurasi

Fynn tidak memerlukan konfigurasi apa pun secara bawaan. Pustaka secara otomatis menginisialisasi event loop saat pertama kali digunakan.

---

## Panduan Mulai Cepat

### Event Loop Dasar

```php
<?php

require 'vendor/autoload.php';

use Fynn\Fynn;

// Jadwalkan beberapa tugas
Fynn::delay(1.0, function () {
    echo "Eksekusi tertunda setelah 1 detik\n";
});

Fynn::repeat(0.5, function () {
    echo "Berulang setiap 0.5 detik\n";
});

// Jalankan event loop
Fynn::run();
```

### Permintaan HTTP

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

### Server TCP

```php
<?php

require 'vendor/autoload.php';

use Fynn\Fynn;
use Fynn\Network\Tcp\Connection;

$server = Fynn::tcpServer();

$server->listen(8080)->then(function () {
    echo "Server mendengarkan di port 8080\n";
});

$server->onConnection(function (Connection $conn) {
    echo "Koneksi baru dari {$conn->getRemoteAddress()}\n";
    
    $conn->onData(function ($data, $connection) {
        $connection->write("Echo: {$data}");
    });
});

Fynn::run();
```

### Menggunakan Fibers

```php
<?php

require 'vendor/autoload.php';

use Fynn\Fynn;
use Fynn\Concurrency\Fiber\FiberContext;

Fynn::fiber(function () {
    echo "Fiber dimulai\n";
    Fynn::sleep(1.0);
    echo "Fiber setelah 1 detik\n";
    Fynn::sleep(0.5);
    echo "Fiber selesai\n";
});

echo "Program utama berlanjut...\n";
Fynn::run();
```

### Permintaan Konkuren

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
        echo "Diterima: " . $response->getStatusCode() . "\n";
    }
});

Fynn::run();
```

---

## Arsitektur

### Gambaran Umum

Fynn mengikuti arsitektur modular yang berpusat pada Event Loop. Semua komponen terintegrasi sepenuhnya dan bekerja bersama secara mulus.

### Komponen Inti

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

Event Loop adalah jantung dari Fynn. Ia:
- Menggerakkan semua operasi asinkron
- Mengelola timer dan microtask
- Menangani event I/O melalui stream_select
- Menyediakan model eksekusi berbasis tick

### Sistem Promise

Promise menyediakan:
- Rantai thenable
- Propagasi error
- Penjadwalan resolusi asinkron
- Integrasi dengan semua operasi asinkron

### Streams

Stream menyediakan:
- Operasi baca/tulis non-blocking
- Buffering backpressure
- Integrasi soket
- Penanganan data berbasis event

### Lapisan Jaringan

Lapisan jaringan menyediakan:
- Klien dan server TCP
- Resolusi DNS (non-blocking)
- Manajemen koneksi
- Abstraksi protokol

### Konkurensi

Dukungan konkurensi meliputi:
- Eksekusi berbasis Fiber
- Token pembatalan
- Propagasi konteks
- Multitasking kooperatif

### Alur Data

1. Aplikasi membuat operasi asinkron (misalnya, permintaan HTTP)
2. Operasi menggunakan Promise untuk merepresentasikan hasil
3. Event Loop menjadwalkan operasi
4. Lapisan jaringan menangani I/O
5. Stream mengelola aliran data
6. Promise selesai dengan hasil
7. Aplikasi menangani respons di callback

---

## Event Loop

### Gambaran Umum

Event Loop adalah mesin inti dari Fynn. Ia terus memproses tugas, timer, dan event I/O secara non-blocking.

### Penggunaan Dasar

```php
<?php

use Fynn\Core\EventLoop\EventLoop;
use Fynn\Fynn;

// Dapatkan event loop
$loop = Fynn::loop();

// Jadwalkan tugas
$loop->defer(function () {
    echo "Eksekusi ditunda\n";
});

$loop->delay(1.0, function () {
    echo "Eksekusi tertunda\n";
});

$loop->repeat(0.5, function () {
    echo "Eksekusi berulang\n";
});

// Jalankan loop
Fynn::run();
```

### Eksekusi Tick

Setiap tick dari event loop memproses:

1. **Microtasks** - Prioritas tertinggi, diproses segera
2. **Timers** - Timer yang jatuh tempo dijalankan
3. **Stream I/O** - Baca/tulis yang tertunda diproses
4. **Future Callbacks** - Dijadwalkan untuk tick berikutnya

### Manajemen Timer

```php
<?php

use Fynn\Fynn;

// Timer satu kali
$timerId = Fynn::delay(5.0, function () {
    echo "Ini berjalan setelah 5 detik\n";
});

// Membatalkan timer
Fynn::delay(2.0, function () use ($timerId) {
    Fynn::cancelTimer($timerId);
    echo "Timer dibatalkan\n";
});

// Timer berulang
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

### I/O Stream

```php
<?php

use Fynn\Fynn;

$loop = Fynn::loop();

// Pantau stream untuk keterbacaan
$stream = fopen('/path/to/file', 'r');
stream_set_blocking($stream, false);

$loop->addReadStream($stream, function ($stream) {
    $data = fread($stream, 1024);
    echo "Dibaca: {$data}\n";
});

// Hapus setelah selesai
$loop->removeReadStream($stream);

Fynn::run();
```

### Mengontrol Loop

```php
<?php

use Fynn\Fynn;

// Periksa apakah loop berjalan
if (Fynn::loop()->isRunning()) {
    echo "Loop sedang berjalan\n";
}

// Hentikan loop secara programatis
Fynn::delay(3.0, function () {
    Fynn::stop();
});

// Future tick (berjalan pada tick berikutnya)
Fynn::loop()->futureTick(function () {
    echo "Tick berikutnya\n";
});

Fynn::run();
```

---

## Promises

### Gambaran Umum

Promise merepresentasikan hasil akhir dari operasi asinkron. Mereka menyediakan cara yang bersih untuk menangani hasil dan error asinkron.

### Membuat Promise

```php
<?php

use Fynn\Fynn;
use Fynn\Promise\Deferred;
use Fynn\Promise\Promise;

// Menggunakan Deferred
$deferred = new Deferred();

$deferred->promise()->then(function ($value) {
    echo "Diselesaikan dengan: {$value}\n";
});

$deferred->resolve('Halo, Dunia!');

// Menggunakan Promise
$promise = new Promise(Fynn::loop());

$promise->resolve('nilai segera');

$promise->then(function ($value) {
    echo "Promise selesai: {$value}\n";
});

// Fynn facade
Fynn::resolve('value')->then(function ($value) {
    echo "Fynn selesai: {$value}\n";
});

Fynn::run();
```

### Rantai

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
        echo "Hasil: {$value}\n"; // 13
    })
    ->catch(function ($error) {
        echo "Error: {$error->getMessage()}\n";
    })
    ->finally(function () {
        echo "Selalu dijalankan\n";
    });

Fynn::run();
```

### Menggabungkan Promise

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
    $delayed(1.0, 'Pertama'),
    $delayed(0.5, 'Kedua'),
    Fynn::resolve('Segera'),
]);

$all->then(function (array $results) {
    print_r($results);
});

Fynn::run();
```

### Pola Async/Await

```php
<?php

use Fynn\Fynn;
use Fynn\Promise\Promise;

function fetchData(string $url): Promise {
    return Fynn::http()->get($url);
}

// Menggunakan then()
fetchData('https://api.example.com')->then(
    function ($response) {
        $data = json_decode($response->getBody(), true);
        return fetchData($data['next_url']);
    }
)->then(
    function ($secondResponse) {
        echo "Hasil akhir: {$secondResponse->getBody()}\n";
    }
)->catch(function ($error) {
    echo "Error: {$error->getMessage()}\n";
});

Fynn::run();
```

### Penanganan Error

```php
<?php

use Fynn\Fynn;
use Fynn\Promise\Deferred;

function riskyOperation()
{
    $deferred = new Deferred();

    Fynn::delay(0.5, function () use ($deferred) {
        if (rand(0, 1)) {
            $deferred->resolve('Berhasil!');
        } else {
            $deferred->reject(
                new RuntimeException('Operasi gagal')
            );
        }
    });

    return $deferred->promise();
}

riskyOperation()
    ->then(function ($result) {
        echo "Hasil: {$result}\n";
    })
    ->catch(function ($error) {
        echo "Tertangkap: {$error->getMessage()}\n";
    })
    ->finally(function () {
        echo "Pembersihan\n";
    });

Fynn::run();
```

---

## Streams

### Gambaran Umum

Stream menyediakan antarmuka terpadu untuk membaca dan menulis data secara asinkron dengan dukungan backpressure.

### Membuat Stream

```php
<?php

use Fynn\Fynn;
use Fynn\Stream\StreamFactory;

$factory = new StreamFactory(Fynn::loop());

// Dari sumber daya soket atau file
$resource = fopen('/path/to/file', 'r');
$stream = $factory->createSocketStream($resource);

// Dari soket server
$server = $factory->createServer(8080);
```

### Membaca dan Menulis

```php
<?php

use Fynn\Fynn;

// Buat koneksi TCP
Fynn::tcpClient()->connect('example.com', 80)->then(
    function ($connection) {
        // Tulis data
        $connection->write("GET / HTTP/1.1\r\nHost: example.com\r\n\r\n");
        
        // Baca respons
        $connection->read(8192)->then(
            function ($data) {
                echo "Diterima: {$data}\n";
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
    echo "Buffer terkuras - siap untuk data lebih banyak\n";
});

$buffer->onPressure(function (bool $high) {
    echo "Tekanan buffer: " . ($high ? 'tinggi' : 'rendah') . PHP_EOL;
});

$data = str_repeat('A', 70);

$buffer->push($data);

echo "Ukuran buffer: {$buffer->getSize()}\n";

$chunk = $buffer->shift(60);

echo "Panjang chunk yang dibaca: " . strlen($chunk) . PHP_EOL;
echo "Sisa ukuran: {$buffer->getSize()}\n";
```

### Event Stream

```php
<?php

use Fynn\Fynn;

$client = Fynn::tcpClient();

$client->connect('example.com', 80)->then(function ($connection) {
    // Event data
    $connection->onData(function ($data, $conn) {
        echo "Diterima: {$data}\n";
    });
    
    // Event tutup
    $connection->onClose(function () {
        echo "Koneksi ditutup\n";
    });
    
    // Tulis data
    $connection->write("GET / HTTP/1.1\r\nHost: example.com\r\n\r\n");
});

Fynn::run();
```

### Metode Stream Factory

```php
<?php

use Fynn\Fynn;
use Fynn\Stream\StreamFactory;

$factory = new StreamFactory(Fynn::loop());

$factory->createServer(8080)->then(
    function ($server) {
        echo "Server dibuat di port 8080\n";
    },
    function ($error) {
        echo $error->getMessage() . PHP_EOL;
    }
);

Fynn::run();
```

---

## Jaringan

### Gambaran Umum

Fynn menyediakan kemampuan jaringan yang komprehensif termasuk klien/server TCP dan resolusi DNS, semua dibangun di atas event loop.

### Klien TCP

```php
<?php

use Fynn\Fynn;

// Buat klien TCP
$client = Fynn::tcpClient();

// Hubungkan ke server
$client->connect('api.example.com', 80)->then(
    function ($connection) {
        echo "Terhubung ke {$connection->getRemoteAddress()}\n";
        
        // Kirim permintaan HTTP
        $connection->write("GET / HTTP/1.1\r\nHost: api.example.com\r\n\r\n");
        
        // Baca respons
        $connection->read(8192)->then(function ($data) {
            echo "Respons: {$data}\n";
        });
    },
    function ($error) {
        echo "Koneksi gagal: {$error->getMessage()}\n";
    }
);

Fynn::run();
```

### Server TCP

```php
<?php

use Fynn\Fynn;
use Fynn\Network\Tcp\Connection;

// Buat server TCP
$server = Fynn::tcpServer();

// Mulai mendengarkan
$server->listen(8080, '0.0.0.0')->then(
    function ($port) {
        echo "Server mendengarkan di port {$port}\n";
    },
    function ($error) {
        echo "Server gagal: {$error->getMessage()}\n";
    }
);

// Tangani koneksi
$server->onConnection(function (Connection $connection) {
    echo "Koneksi baru: {$connection->getRemoteAddress()}\n";
    
    // Tangani data
    $connection->onData(function ($data, $conn) {
        echo "Diterima: {$data}\n";
        $conn->write("Echo: {$data}");
    });
    
    // Tangani penutupan
    $connection->onClose(function () use ($connection) {
        echo "Koneksi ditutup: {$connection->getRemoteAddress()}\n";
    });
});

// Tangani error server
$server->onError(function ($error) {
    echo "Error server: {$error->getMessage()}\n";
});

Fynn::run();

// Matikan dengan bersih
// $server->close();
```

### Resolusi DNS

```php
<?php

use Fynn\Fynn;
use Fynn\Network\Dns\DnsResolver;

$resolver = new DnsResolver(Fynn::loop());

// Selesaikan satu alamat
$resolver->resolve('example.com')->then(
    function ($ip) {
        echo "Diselesaikan ke: {$ip}\n";
    },
    function ($error) {
        echo "Error DNS: {$error->getMessage()}\n";
    }
);

// Selesaikan semua alamat
$resolver->resolveAll('google.com')->then(
    function ($ips) {
        echo "Semua IP: " . implode(', ', $ips) . "\n";
    }
);

// Kontrol cache
$resolver->setCacheTtl(600); // 10 menit
$resolver->clearCache();

Fynn::run();
```

### Manajemen Koneksi

```php
<?php

use Fynn\Fynn;

$client = Fynn::tcpClient();

// Dengan timeout
$client->connect('example.com', 80, 5.0)->then(
    function ($connection) {
        echo "Terhubung!\n";
        
        // Periksa status koneksi
        if ($connection->isConnected()) {
            echo "Koneksi aktif\n";
        }
        
        // Dapatkan alamat
        echo "Remote: {$connection->getRemoteAddress()}\n";
        echo "Lokal: {$connection->getLocalAddress()}\n";
        
        // Tutup koneksi
        $connection->close();
    }
);

Fynn::run();
```

---

## Klien HTTP

### Gambaran Umum

Klien HTTP menyediakan implementasi klien HTTP/1.1 asinkron lengkap yang dibangun di atas event loop dan jaringan TCP.

### Penggunaan Dasar

```php
<?php

use Fynn\Fynn;

// Permintaan GET
Fynn::http()->get('https://api.example.com/users')->then(
    function ($response) {
        echo "Status: {$response->getStatusCode()}\n";
        echo "Body: {$response->getBody()}\n";
    }
);

Fynn::run();
```

### Metode HTTP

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

### Penanganan Respons

```php
<?php

use Fynn\Fynn;

Fynn::http()->get('https://api.example.com')->then(
    function ($response) {
        // Informasi status
        echo "Kode Status: {$response->getStatusCode()}\n";
        echo "Alasan Status: {$response->getStatusReason()}\n";
        echo "Protokol: {$response->getProtocolVersion()}\n";
        
        // Header
        echo "Content-Type: {$response->getHeaderLine('content-type')}\n";
        echo "Semua Header: " . json_encode($response->getHeaders()) . "\n";
        
        // Body
        echo "Body: {$response->getBody()}\n";
        
        // Cookie
        echo "Cookie: " . json_encode($response->getCookies()) . "\n";
        
        // Pemeriksaan status
        if ($response->isSuccess()) {
            echo "Permintaan berhasil!\n";
        }
    }
);

Fynn::run();
```

### Permintaan Kustom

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
        echo "Data respons: " . json_encode($data, JSON_PRETTY_PRINT) . "\n";
    },
    function ($error) {
        echo "Error HTTP: {$error->getMessage()}\n";
    }
);

Fynn::run();
```

### Connection Pooling

```php
<?php

use Fynn\Fynn;

$http = Fynn::http();

// Konfigurasi connection pool
$http->setMaxConnections(20);
$http->setKeepAliveTimeout(60.0);

// Gunakan kembali koneksi secara otomatis
$http->get('https://api.example.com/endpoint1');
$http->get('https://api.example.com/endpoint2');
$http->get('https://api.example.com/endpoint3');

Fynn::run();
```

### Penanganan Error

```php
<?php

use Fynn\Fynn;

Fynn::http()->get('https://api.example.com')->then(
    function ($response) {
        if (!$response->isSuccess()) {
            echo "Permintaan gagal dengan status: {$response->getStatusCode()}\n";
            return;
        }
        
        $data = json_decode($response->getBody(), true);
        echo "Berhasil: " . json_encode($data) . "\n";
    },
    function ($error) {
        echo "Permintaan HTTP gagal: {$error->getMessage()}\n";
    }
);

Fynn::run();
```

---

## Konkurensi

### Gambaran Umum

Fynn menyediakan dukungan konkurensi yang komprehensif termasuk fiber, token pembatalan, dan propagasi konteks.

### Fibers

PHP 8.1+ Fibers memungkinkan multitasking kooperatif:

```php
<?php

use Fynn\Fynn;

$fiber = Fynn::fiber()->execute(function () {
    echo "Fiber dimulai\n";

    sleep(1);

    echo "Fiber selesai\n";

    return "Hasil fiber";
});

$fiber->onComplete(function ($result) {
    echo "Selesai: {$result}\n";
});

$fiber->onError(function (\Throwable $e) {
    echo "Error: {$e->getMessage()}\n";
});

Fynn::run();
```

### Banyak Fiber

```php
<?php

use Fynn\Fynn;

// Jalankan banyak fiber secara konkuren
foreach (range(1, 5) as $i) {
    Fynn::fiber()->execute(function () use ($i) {
        echo "Fiber {$i} dimulai\n";

        Fynn::fiber()->sleep(rand(1, 3));

        echo "Fiber {$i} selesai\n";
    });
}

Fynn::run();
```

### Token Pembatalan

```php
<?php

use Fynn\Fynn;
use Fynn\Concurrency\Cancellation\CancellationException;

$token = Fynn::cancellationToken();

Fynn::fiber()->execute(function () use ($token) {
    try {
        while (true) {
            $token->throwIfCancelled();

            echo "Bekerja...\n";

            Fynn::fiber()->sleep(0.5);
        }
    } catch (CancellationException $e) {
        echo "Dibatalkan: {$e->getMessage()}\n";
    }
});

Fynn::delay(3.0, function () use ($token) {
    $token->cancel();
    Fynn::stop();
});

Fynn::run();
```

### Propagasi Konteks

```php
<?php

use Fynn\Fynn;
use Fynn\Concurrency\Context;

// Buat konteks dengan data bersama
$context = new Context(Fynn::loop());

$context->set('user_id', 123);
$context->set('request_id', 'abc-123');

// Berikan konteks ke fiber
Fynn::fiber()->execute(
    function () use ($context) {
        $userId = $context->get('user_id');
        $requestId = $context->get('request_id');

        echo "Memproses permintaan {$requestId} untuk pengguna {$userId}\n";
    },
    $context
);

Fynn::run();
```

### Penjadwalan Fiber

```php
<?php

use Fynn\Fynn;

$scheduler = Fynn::fiber();

// Konfigurasi maksimum fiber konkuren
$scheduler->setMaxConcurrent(50);

// Jalankan beberapa fiber
for ($i = 0; $i < 10; $i++) {
    $scheduler->execute(function () use ($i, $scheduler) {
        echo "Memulai fiber {$i}\n";

        $scheduler->sleep(1.0);

        echo "Selesai fiber {$i}\n";
    });
}

// Tunggu semua fiber selesai
$scheduler->waitAll();

echo "Semua fiber selesai\n";
```

### Fiber Sleep

```php
<?php

use Fynn\Fynn;

$scheduler = Fynn::fiber();

// Fiber 1
$scheduler->execute(function () use ($scheduler) {
    echo "Memulai\n";

    $scheduler->sleep(2.0); // Non-blocking

    echo "Setelah 2 detik\n";
});

// Fiber 2
$scheduler->execute(function () use ($scheduler) {
    echo "Fiber ini berjalan secara konkuren\n";

    $scheduler->sleep(1.0);

    echo "Setelah 1 detik\n";
});

Fynn::run();
```

---

## Dukungan Fiber

### Gambaran Umum

Fynn menyediakan dukungan kelas satu untuk PHP 8.1+ Fibers, memungkinkan multitasking kooperatif tanpa callback.

### Apa itu Fibers?

Fibers adalah primitif untuk mengimplementasikan konkurensi kooperatif yang ringan. Mereka memungkinkan Anda membuat blok kode yang dapat dijeda dan dilanjutkan, mirip dengan generator tetapi dengan lebih banyak fleksibilitas.

### Penggunaan Fiber Dasar

```php
<?php

use Fynn\Fynn;

$scheduler = Fynn::fiber();

$fiber = $scheduler->execute(function () use ($scheduler) {
    echo "Langkah 1\n";

    $scheduler->sleep(1.0);

    echo "Langkah 2\n";

    $scheduler->sleep(0.5);

    echo "Langkah 3\n";

    return "Selesai!";
});

$fiber->onComplete(function ($result) {
    echo "Fiber mengembalikan: {$result}\n";
});

$fiber->onError(function (\Throwable $e) {
    echo "Error fiber: {$e->getMessage()}\n";
});

Fynn::run();
```

### Konteks Fiber

```php
<?php

use Fynn\Fynn;
use Fynn\Concurrency\Context;

$context = new Context(Fynn::loop());

$context->set('transaction_id', 'txn_001');

Fynn::fiber()->execute(
    function ($ctx) {
        $txnId = $ctx->get('transaction_id');

        echo "Memproses transaksi {$txnId}\n";

        Fynn::fiber()->sleep(2.0);

        echo "Transaksi {$txnId} selesai\n";
    },
    $context
);

Fynn::run();
```

### Penanganan Error di Fibers

```php
<?php

use Fynn\Fynn;

$fiber = Fynn::fiber()->execute(function () {
    Fynn::fiber()->sleep(0.5);

    throw new \RuntimeException('Ada yang salah');
});

$fiber->onError(function (\Throwable $error) {
    echo "Error fiber: {$error->getMessage()}\n";
});

$fiber->onComplete(function () {
    echo "Fiber selesai dengan sukses\n";
});

Fynn::run();
```

### Siklus Hidup Fiber

```php
<?php

use Fynn\Fynn;

$fiber = Fynn::fiber()->execute(function () {
    echo "Fiber berjalan\n";

    Fynn::fiber()->sleep(1.0);

    echo "Fiber melanjutkan\n";
});

echo "Apakah selesai: " . ($fiber->isFinished() ? 'ya' : 'tidak') . PHP_EOL;
echo "Apakah berjalan: " . ($fiber->isRunning() ? 'ya' : 'tidak') . PHP_EOL;

Fynn::delay(0.5, function () use ($fiber) {
    $fiber->cancel();

    echo "Fiber dibatalkan\n";

    Fynn::stop();
});

Fynn::run();
```

### Contoh Multitasking Kooperatif

```php
<?php

use Fynn\Fynn;

// Buat beberapa fiber yang saling memberikan kendali
foreach (range(1, 3) as $id) {
    Fynn::fiber()->execute(function () use ($id) {
        for ($i = 0; $i < 3; $i++) {
            echo "Fiber {$id}: iterasi {$i}\n";

            // Berikan kendali ke fiber lain
            Fynn::sleep(0.1);
        }
    });
}

Fynn::run();
```

### Pertimbangan Kinerja

- Fiber memiliki overhead minimal dibandingkan proses atau thread
- Gunakan fiber untuk operasi yang terikat I/O
- Hindari operasi intensif CPU di dalam fiber
- Tetapkan batas maksimum fiber konkuren yang sesuai
- Selalu tangani pembatalan dengan benar

---

## Kinerja

### Gambaran Umum

Fynn dirancang untuk operasi I/O asinkron berkinerja tinggi. Bagian ini mencakup karakteristik kinerja dan strategi optimasi.

### Kinerja Event Loop

Event loop menggunakan `stream_select()` untuk multipleks I/O, yang efisien untuk ratusan koneksi konkuren.

```php
<?php
use Fynn\Fynn;

$start = microtime(true);
$completed = 0;

// Jadwalkan 10 timer
for ($i = 0; $i < 10; $i++) {
    Fynn::delay($i * 0.1, function () use (&$completed, $start) {
        $completed++;

        if ($completed === 10) {
            $elapsed = microtime(true) - $start;

            echo "10 timer dijalankan dalam {$elapsed} detik\n";

            Fynn::stop();
        }
    });
}

Fynn::run();
```

### Manajemen Memori

```php
<?php

use Fynn\Fynn;

// Bebaskan memori setelah memproses data
$buffer = '';

Fynn::http()->get('https://httpbin.org/json')->then(
    function ($response) use (&$buffer) {
        $buffer = $response->getBody();

        echo "Mengunduh " . strlen($buffer) . " byte\n";

        // Kosongkan buffer setelah selesai
        $buffer = '';
    }
);

// Proses respons besar dalam potongan
Fynn::tcpClient()->connect('example.com', 80)->then(
    function ($connection) {
        $connection->onData(function ($chunk) {
            echo "Potongan: " . strlen($chunk) . " byte\n";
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

// Gunakan kembali koneksi untuk banyak permintaan
for ($i = 1; $i <= 5; $i++) {
    $http->get('https://api.example.com/endpoint')->then(
        function ($response) use ($i) {
            echo "Permintaan {$i}: {$response->getStatusCode()}\n";
        }
    );
}

Fynn::run();
```

### Optimasi Timer

```php
<?php

use Fynn\Fynn;

// Proses item secara batch menggunakan timer berulang
$pending = range(1, 20);

Fynn::repeat(0.5, function () use (&$pending) {
    $batch = array_splice($pending, 0, 5);

    foreach ($batch as $item) {
        echo "Memproses item {$item}\n";
    }

    if (empty($pending)) {
        echo "Semua item diproses\n";
        Fynn::stop();
    }
});

Fynn::run();
```

### Kinerja Fiber

```php
<?php

use Fynn\Fynn;

$scheduler = Fynn::fiber();

$scheduler->setMaxConcurrent(50);

for ($i = 1; $i <= 10; $i++) {
    $scheduler->execute(function () use ($i) {
        Fynn::sleep(1.0);

        echo "Memproses item {$i}\n";
    });
}

$scheduler->waitAll();

echo "Semua fiber selesai\n";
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

                echo "Menyelesaikan {$total} permintaan dalam "
                    . round($elapsed, 2)
                    . " detik\n";

                Fynn::stop();
            }
        }
    );
}

Fynn::run();
```

---

## Praktik Terbaik

### Standar Pengkodean

- Selalu gunakan tipe ketat (`declare(strict_types=1)`)
- Gunakan impor namespace yang tepat
- Ikuti standar pengkodean PSR-12
- Gunakan petunjuk tipe untuk semua parameter dan tipe kembalian
- Dokumentasikan API publik dengan PHPDoc

### Penanganan Error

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
                throw new RuntimeException('Respons tidak valid');
            }

            return $data;
        })
        ->catch(function ($error) use ($id) {
            error_log(
                "Gagal mengambil pengguna {$id}: {$error->getMessage()}"
            );

            return [
                'id' => $id,
                'name' => 'Tidak Diketahui',
            ];
        });
}

fetchUser(1)->then(function (array $user) {
    echo "Pengguna: {$user['name']}\n";
});

Fynn::run();
```

### Manajemen Sumber Daya

```php
<?php

use Fynn\Fynn;

$timer = Fynn::repeat(1.0, function () {
    echo "Bekerja...\n";
});

// Bersihkan sumber daya setelah 5 detik
Fynn::delay(5.0, function () use ($timer) {
    Fynn::cancelTimer($timer);

    echo "Sumber daya dibersihkan\n";

    Fynn::stop();
});

Fynn::run();
```

### Menguji Kode Async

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
            $result = 'selesai';
        });

        $this->loop->tick();

        $this->assertSame('selesai', $result);
    }

    protected function tearDown(): void
    {
        $this->loop->stop();
        EventLoop::reset();
    }
}
```

### Pencatatan (Logging)

```php
<?php

use Fynn\Fynn;

function logMessage(string $message): void
{
    echo '[' . date('H:i:s') . "] {$message}\n";
}

logMessage('Aplikasi dimulai');

Fynn::delay(1.0, function () {
    logMessage('Tugas asinkron selesai');

    Fynn::stop();
});

Fynn::run();
```

### Penghentian yang Baik (Graceful Shutdown)

```php
<?php

use Fynn\Fynn;

echo "Aplikasi dimulai\n";

Fynn::repeat(1.0, function () {
    echo "Bekerja...\n";
});

// Matikan setelah 5 detik
Fynn::delay(5.0, function () {
    echo "Mematikan dengan baik...\n";
    echo "Membersihkan sumber daya...\n";

    Fynn::stop();
});

Fynn::run();
```

---

## Referensi API

### Kelas Inti

#### Fynn\src\Fynn

Titik masuk utama untuk pustaka.

| Metode                                           | Tipe Kembalian  | Deskripsi                              |
| ------------------------------------------------ | --------------- | -------------------------------------- |
| `getInstance()`                                  | `self`          | Mendapatkan instance singleton         |
| `init()`                                         | `self`          | Menginisialisasi Fynn                  |
| `loop()`                                         | `EventLoop`     | Mendapatkan instance event loop        |
| `run()`                                          | `void`          | Memulai event loop                     |
| `stop()`                                         | `void`          | Menghentikan event loop                |
| `promise()`                                      | `Promise`       | Membuat promise kosong                 |
| `resolve(mixed $value = null)`                   | `Promise`       | Membuat promise yang sudah selesai     |
| `reject(Throwable $reason)`                      | `Promise`       | Membuat promise yang ditolak           |
| `all(array $promises)`                           | `Promise`       | Selesai saat semua promise selesai     |
| `any(array $promises)`                           | `Promise`       | Selesai saat salah satu promise selesai|
| `http()`                                         | `HttpClient`    | Mendapatkan klien HTTP                 |
| `tcpClient()`                                    | `TcpClient`     | Membuat klien TCP                      |
| `tcpServer()`                                    | `TcpServer`     | Membuat server TCP                     |
| `fiber()`                                        | `FiberScheduler`| Mendapatkan penjadwal fiber            |
| `cancellationToken()`                            | `CancellationToken` | Membuat token pembatalan            |
| `defer(callable $callback)`                      | `void`          | Menjadwalkan callback pada tick berikutnya |
| `delay(float $seconds, callable $callback)`      | `string`        | Membuat timer satu kali                |
| `repeat(float $interval, callable $callback)`    | `string`        | Membuat timer berulang                 |
| `cancelTimer(string $timerId)`                   | `void`          | Membatalkan timer                      |
| `version()`                                      | `string`        | Mendapatkan versi framework            |
| `reset()`                                        | `void`          | Mereset status framework               |

#### Fynn\src\Core\EventLoop\EventLoop

Implementasi event loop inti.

| Metode                                                    | Tipe Kembalian | Deskripsi                                     |
| --------------------------------------------------------- | -------------- | --------------------------------------------- |
| `create()`                                                | `EventLoop`    | Membuat atau mendapatkan instance event loop  |
| `getInstance()`                                           | `EventLoop`    | Mendapatkan instance singleton event loop     |
| `reset()`                                                 | `void`         | Mereset singleton event loop                  |
| `run()`                                                   | `void`         | Mulai memproses event loop                    |
| `stop()`                                                  | `void`         | Menghentikan event loop                       |
| `isRunning()`                                             | `bool`         | Memeriksa apakah loop sedang berjalan          |
| `tick()`                                                  | `void`         | Memproses satu iterasi loop                   |
| `defer(callable $callback)`                               | `void`         | Mengantrekan microtask untuk tick berikutnya  |
| `delay(float $seconds, callable $callback)`               | `string`       | Menjadwalkan timer satu kali                  |
| `repeat(float $interval, callable $callback)`             | `string`       | Menjadwalkan timer berulang                   |
| `cancelTimer(string $timerId)`                            | `void`         | Membatalkan timer                             |
| `addReadStream(mixed $stream, callable $callback)`        | `void`         | Memantau stream untuk event baca              |
| `addWriteStream(mixed $stream, callable $callback)`       | `void`         | Memantau stream untuk event tulis             |
| `removeReadStream(mixed $stream)`                         | `void`         | Menghapus pemantau stream baca                |
| `removeWriteStream(mixed $stream)`                        | `void`         | Menghapus pemantau stream tulis               |
| `futureTick(callable $callback)`                          | `void`         | Menjadwalkan callback setelah tick saat ini   |
| `now()`                                                   | `float`        | Mendapatkan timestamp loop saat ini           |
| `loop()`                                                  | `EventLoop`    | Mengembalikan instance event loop saat ini    |

#### Fynn\src\Promise\Promise

Implementasi Promise untuk operasi asinkron.

| Metode                                                                     | Tipe Kembalian     | Deskripsi                                      |
| -------------------------------------------------------------------------- | ------------------ | ---------------------------------------------- |
| `__construct(?EventLoop $loop = null)`                                     | `void`             | Membuat instance promise baru                  |
| `then(?callable $onFulfilled = null, ?callable $onRejected = null)`        | `PromiseInterface` | Mendaftarkan handler sukses dan error          |
| `catch(callable $onRejected)`                                              | `PromiseInterface` | Menangani penolakan promise                     |
| `finally(callable $onFinally)`                                             | `PromiseInterface` | Mengeksekusi callback saat promise selesai      |
| `getState()`                                                               | `State`            | Mendapatkan status promise saat ini             |
| `isPending()`                                                              | `bool`             | Memeriksa apakah promise masih tertunda         |
| `isResolved()`                                                             | `bool`             | Memeriksa apakah promise sudah selesai          |
| `isRejected()`                                                             | `bool`             | Memeriksa apakah promise ditolak                |
| `resolve(mixed $value = null)`                                             | `void`             | Menyelesaikan promise                           |
| `reject(Throwable $reason)`                                                | `void`             | Menolak promise                                 |
| `await()`                                                                  | `mixed`            | Menunggu penyelesaian promise dan mengembalikan hasil |
| `all(array $promises, ?EventLoop $loop = null)`                           | `Promise`          | Selesai saat semua promise selesai              |
| `any(array $promises, ?EventLoop $loop = null)`                           | `Promise`          | Selesai saat salah satu promise selesai         |

Status Promise

| Status             | Deskripsi                              |
| ------------------ | -------------------------------------- |
| `State::Pending`   | Promise belum selesai                  |
| `State::Resolved`  | Promise selesai dengan sukses          |
| `State::Rejected`  | Promise selesai dengan error           |

#### Fynn\src\Promise\Deferred

Membuat dan menyelesaikan promise.

| Metode                                     | Tipe Kembalian | Deskripsi                                           |
| ------------------------------------------ | -------------- | --------------------------------------------------- |
| `__construct(?EventLoop $loop = null)`     | `void`         | Membuat instance Deferred dengan event loop opsional|
| `promise()`                                | `Promise`      | Mendapatkan instance promise yang mendasarinya      |
| `resolve(mixed $value = null)`             | `void`         | Menyelesaikan promise dengan nilai                  |
| `reject(Throwable $reason)`                | `void`         | Menolak promise dengan error                        |
| `isResolved()`                             | `bool`         | Memeriksa apakah promise sudah selesai              |
| `isRejected()`                             | `bool`         | Memeriksa apakah promise ditolak                    |
| `isPending()`                              | `bool`         | Memeriksa apakah promise masih tertunda             |
| `getState()`                               | `State`        | Mendapatkan status promise saat ini                 |

### Kelas Stream

#### Fynn\src\Stream\Socket\SocketStream

Implementasi stream full-duplex.

| Metode                           | Tipe Kembalian | Deskripsi                           |
| -------------------------------- | -------------- | ----------------------------------- |
| `read(int $length = 8192)`       | `Promise`      | Membaca data secara asinkron        |
| `write(string $data)`            | `Promise`      | Menulis data secara asinkron        |
| `end()`                          | `Promise`      | Mengakhiri stream yang dapat ditulis|
| `close()`                        | `void`         | Menutup soket sepenuhnya            |
| `isReadable()`                   | `bool`         | Memeriksa apakah stream dapat dibaca|
| `isWritable()`                   | `bool`         | Memeriksa apakah stream dapat ditulis|
| `isClosed()`                     | `bool`         | Memeriksa apakah stream ditutup     |
| `onClose(callable $callback)`    | `void`         | Mendaftarkan handler event tutup    |
| `onError(callable $callback)`    | `void`         | Mendaftarkan handler error          |
| `onDrain(callable $callback)`    | `void`         | Dipanggil saat buffer tulis habis   |
| `onData(callable $callback)`     | `void`         | Dipanggil saat data diterima        |
| `getBuffer()`                    | `string`       | Mendapatkan isi buffer baca         |
| `getWriteBuffer()`               | `mixed`        | Mendapatkan isi buffer tulis        |
| `getResource()`                  | `resource`     | Mendapatkan sumber daya stream      |
| `getRemoteAddress()`             | `?string`      | Mendapatkan alamat soket remote     |
| `getLocalAddress()`              | `?string`      | Mendapatkan alamat soket lokal      |
| `getReader()`                    | `ReadStream`   | Mendapatkan instance reader internal|
| `getWriter()`                    | `WriteStream`  | Mendapatkan instance writer internal|

Alur Siklus Hidup

| Tahap    | Deskripsi                             |
| -------- | ------------------------------------- |
| Pembuatan| SocketStream membungkus `resource`    |
| Baca     | Didelegasikan ke `ReadStream`         |
| Tulis    | Didelegasikan ke `WriteStream`        |
| Event    | Data, error, drain, close             |
| Tutup    | Menutup reader + writer + resource    |

#### Fynn\src\Stream\Buffer\BackpressureBuffer

Buffer dengan dukungan backpressure.

| Metode                                  | Tipe Kembalian | Deskripsi              |
| --------------------------------------- | -------------- | ---------------------- |
| `__construct(int $high, int $low)`      | `void`         | Membuat buffer         |
| `push(string $data)`                    | `void`         | Menambahkan data       |
| `shift(?int $length)`                   | `?string`      | Membaca & menghapus    |
| `unshift(string $data)`                 | `void`         | Menambahkan data di awal|
| `peek(?int $length)`                    | `?string`      | Melihat data           |
| `clear()`                               | `void`         | Membersihkan buffer    |
| `isEmpty()`                             | `bool`         | Memeriksa apakah kosong|
| `getSize()`                             | `int`          | Ukuran buffer          |
| `isWritable()`                          | `bool`         | Status dapat ditulis   |
| `isBackpressureActive()`                | `bool`         | Status backpressure    |
| `onDrain(callable $cb)`                 | `void`         | Event drain            |
| `onPressure(callable $cb)`              | `void`         | Event tekanan          |
| `setWaterMarks(int $high, int $low)`    | `void`         | Mengatur batas         |
| `getHighWaterMark()`                    | `int`          | Batas atas             |
| `getLowWaterMark()`                     | `int`          | Batas bawah            |

### Kelas Jaringan

#### Fynn\src\Network\Tcp\TcpClient

Klien TCP untuk koneksi keluar.

| Metode                                                       | Tipe Kembalian  | Deskripsi                        |
| ------------------------------------------------------------ | --------------- | -------------------------------- |
| `__construct(EventLoop $loop, StreamFactory $factory)`       | `void`          | Membuat instance klien TCP       |
| `connect(string $host, int $port, float $timeout = 30.0)`    | `Promise`       | Menghubungkan ke server remote   |
| `write(string $data)`                                        | `Promise`       | Menulis data ke koneksi          |
| `read(int $length = 8192)`                                   | `Promise`       | Membaca data dari koneksi        |
| `close()`                                                    | `void`          | Menutup koneksi saat ini         |
| `isConnected()`                                              | `bool`          | Memeriksa status koneksi         |
| `getConnection()`                                            | `?Connection`   | Mendapatkan objek koneksi saat ini|

#### Fynn\src\Network\Tcp\TcpServer

Server TCP untuk koneksi masuk.

| Metode                                                    | Tipe Kembalian | Deskripsi                              |
| --------------------------------------------------------- | -------------- | -------------------------------------- |
| `__construct(EventLoop $loop, StreamFactory $factory)`    | `void`         | Membuat instance server TCP            |
| `listen(int $port, string $host = '0.0.0.0')`             | `Promise`      | Mulai mendengarkan di host:port        |
| `onConnection(callable $callback)`                        | `void`         | Dipicu saat klien baru terhubung       |
| `onError(callable $callback)`                             | `void`         | Callback handler error                 |
| `close()`                                                 | `void`         | Menghentikan server & menutup semua koneksi |
| `isListening()`                                           | `bool`         | Memeriksa status mendengarkan server   |
| `getPort()`                                               | `int`          | Mendapatkan port yang didengarkan      |
| `getHost()`                                               | `string`       | Mendapatkan host yang didengarkan      |
| `getConnections()`                                        | `array`        | Mendapatkan koneksi aktif              |
| `getConnectionCount()`                                    | `int`          | Jumlah koneksi aktif                   |

#### Fynn\src\Network\Tcp\Connection

Merepresentasikan koneksi TCP.

| Metode                           | Tipe Kembalian | Deskripsi                           |
| -------------------------------- | -------------- | ----------------------------------- |
| `read(int $length = 8192)`       | `Promise`      | Membaca data dari koneksi           |
| `write(string $data)`            | `Promise`      | Menulis data ke koneksi             |
| `end()`                          | `Promise`      | Mengakhiri koneksi dengan baik      |
| `close()`                        | `void`         | Menutup paksa koneksi               |
| `isClosed()`                     | `bool`         | Memeriksa apakah koneksi ditutup    |
| `isConnected()`                  | `bool`         | Memeriksa apakah koneksi aktif      |
| `onClose(callable $callback)`    | `void`         | Dipicu saat koneksi ditutup         |
| `onData(callable $callback)`     | `void`         | Dipicu saat data diterima           |
| `getRemoteAddress()`             | `string`       | Alamat soket remote                 |
| `getLocalAddress()`              | `string`       | Alamat soket lokal                  |
| `getStream()`                    | `SocketStream` | Mendapatkan stream soket yang mendasarinya|

#### Fynn\src\Network\Dns\DnsResolver

Layanan resolusi DNS.

| Metode                            | Tipe Kembalian | Deskripsi                              |
| --------------------------------- | -------------- | -------------------------------------- |
| `__construct(EventLoop $loop)`    | `void`         | Membuat instance resolver DNS          |
| `resolve(string $host)`           | `Promise`      | Menyelesaikan hostname → satu IP       |
| `resolveAll(string $host)`        | `Promise`      | Menyelesaikan hostname → semua IP      |
| `setCacheTtl(int $ttl)`           | `void`         | Mengatur waktu kedaluwarsa cache (detik)|
| `clearCache()`                    | `void`         | Membersihkan cache DNS                 |

### Kelas HTTP

#### Fynn\src\Http\Client\HttpClient

Klien HTTP untuk melakukan permintaan.

| Metode                | Tanda Tangan                                                                               | Tipe Kembalian | Deskripsi                      |
| --------------------- | ------------------------------------------------------------------------------------------ | -------------- | ----------------------------- |
| `__construct`         | `__construct(EventLoop $loop, Connector $connector, StreamFactory $streamFactory)`         | void           | Inisialisasi HTTP client      |
| `get`                 | `get(string $url, array $headers = [], float $timeout = 30.0): Promise`                    | `Promise`      | HTTP GET                      |
| `post`                | `post(string $url, array $headers = [], ?string $body = null, float $timeout = 30.0): Promise`| `Promise`   | HTTP POST                     |
| `put`                 | `put(string $url, array $headers = [], ?string $body = null, float $timeout = 30.0): Promise` | `Promise`   | HTTP PUT                      |
| `delete`              | `delete(string $url, array $headers = [], float $timeout = 30.0): Promise`                 | `Promise`     | HTTP DELETE                   |
| `head`                | `head(string $url, array $headers = [], float $timeout = 30.0): Promise`                   | `Promise`     | HTTP HEAD                     |
| `send`                | `send(Request $request): Promise`                                                           | `Promise`     | Permintaan manual             |
| `setMaxConnections`   | `setMaxConnections(int $max): void`                                                         | void          | Maksimum connection pool      |
| `setKeepAliveTimeout` | `setKeepAliveTimeout(float $timeout): void`                                                 | void          | Keep-alive timeout            |
| `closeAll`            | `closeAll(): void`                                                                          | void          | Tutup semua koneksi           |

#### Fynn\src\Http\Client\Request

Representasi permintaan HTTP.

| Metode                                                | Tipe Kembalian | Deskripsi                                                       |
| ----------------------------------------------------- | -------------- | --------------------------------------------------------------- |
| `getMethod()`                                         | `string`       | Mengembalikan metode HTTP (GET, POST, dll).                     |
| `getUrl()`                                            | `string`       | Mengembalikan URL permintaan lengkap.                           |
| `getHost()`                                           | `string`       | Mengembalikan hostname yang diuraikan dari URL.                 |
| `getPort()`                                           | `int`          | Mengembalikan port yang diselesaikan (80/443/default/kustom).   |
| `getPath()`                                           | `string`       | Mengembalikan jalur URL termasuk string kueri.                  |
| `getHeaders()`                                        | `array`        | Mengembalikan semua header HTTP sebagai pasangan kunci-nilai.   |
| `getHeader(string $name, ?string $default = null)`    | `?string`      | Mengembalikan nilai header tertentu atau default jika tidak ada.|
| `setHeader(string $name, string $value)`              | `void`         | Mengatur atau menimpa header permintaan.                        |
| `getBody()`                                           | `?string`      | Mengembalikan body permintaan jika ada.                         |
| `getProtocolVersion()`                                | `string`       | Mengembalikan versi protokol HTTP (default `1.1`).              |
| `getTimeout()`                                        | `float`        | Mengembalikan timeout permintaan dalam detik.                   |
| `toHttpString()`                                      | `string`       | Mengonversi objek permintaan ke format string HTTP mentah.      |

#### Fynn\src\Http\Client\Response

Representasi respons HTTP.

| Metode                           | Tipe Kembalian | Deskripsi                                                             |
| -------------------------------- | -------------- | --------------------------------------------------------------------- |
| `getStatusCode()`                | `int`          | Mengembalikan kode status HTTP (mis. 200, 404).                       |
| `getStatusReason()`              | `string`       | Mengembalikan pesan status (mis. OK, Not Found).                      |
| `getHeaders()`                   | `array`        | Mengembalikan semua header respons.                                   |
| `getHeader(string $name)`        | `?string`      | Mengembalikan nilai header tertentu jika ada.                         |
| `getBody()`                      | `string`       | Mengembalikan konten body respons mentah.                             |
| `getProtocolVersion()`           | `string`       | Mengembalikan versi protokol HTTP (mis. 1.1).                         |
| `getCookies()`                   | `array`        | Mengembalikan cookie yang diuraikan dari header `Set-Cookie`.         |
| `getCookie(string $name)`        | `?string`      | Mengembalikan nilai cookie tertentu jika tersedia.                    |
| `isSuccess()`                    | `bool`         | Mengembalikan `true` jika kode status adalah 2xx.                     |
| `isRedirect()`                   | `bool`         | Mengembalikan `true` jika respons adalah pengalihan (3xx).            |
| `isClientError()`                | `bool`         | Mengembalikan `true` jika kode status adalah 4xx.                     |
| `isServerError()`                | `bool`         | Mengembalikan `true` jika kode status adalah 5xx.                     |
| `getHeaderLine(string $name)`    | `string`       | Mengembalikan nilai header sebagai string tunggal atau string kosong. |
| `hasHeader(string $name)`        | `bool`         | Memeriksa apakah header ada.                                          |
| `toArray()`                      | `array`        | Mengonversi objek respons menjadi array terstruktur.                  |

### Kelas Konkurensi

#### Fynn\src\Concurrency\Fiber\FiberScheduler

Manajemen dan penjadwalan Fiber.

| Metode                                                    | Tipe Kembalian  | Deskripsi                                                          |
| --------------------------------------------------------- | --------------- | ------------------------------------------------------------------ |
| `execute(\Closure $closure, ?Context $context = null)`    | `FiberContext`  | Mengeksekusi closure di dalam fiber terkelola dan mengembalikan konteksnya. |
| `await(\Fiber $fiber)`                                    | `mixed`         | Menjalankan dan menunggu fiber selesai, mengembalikan hasilnya.    |
| `sleep(float $seconds)`                                   | `void`          | Menangguhkan fiber saat ini untuk jeda tanpa memblokir event loop. |
| `cancelAll()`                                             | `void`          | Membatalkan semua fiber aktif dan membersihkan status scheduler.   |
| `getActiveCount()`                                        | `int`           | Mengembalikan jumlah fiber yang sedang berjalan.                   |
| `setMaxConcurrent(int $max)`                              | `void`          | Mengatur maksimum fiber konkuren yang diizinkan.                   |
| `waitAll()`                                               | `void`          | Memblokir sampai semua fiber aktif selesai dieksekusi.             |

#### Fynn\src\Concurrency\Fiber\FiberContext

Merepresentasikan fiber yang sedang dieksekusi.

| Metode                              | Tipe Kembalian | Deskripsi                                                            |
| ----------------------------------- | -------------- | -------------------------------------------------------------------- |
| `start(mixed ...$args)`             | `void`         | Memulai eksekusi fiber secara asinkron dengan argumen opsional.      |
| `onComplete(callable $callback)`    | `void`         | Mendaftarkan callback yang dijalankan saat fiber selesai dengan sukses.|
| `onError(callable $callback)`       | `void`         | Mendaftarkan callback yang dijalankan saat fiber melempar exception. |
| `isFinished()`                      | `bool`         | Mengembalikan `true` jika eksekusi fiber selesai (sukses/gagal).     |
| `isRunning()`                       | `bool`         | Mengembalikan `true` jika fiber telah dimulai tetapi belum selesai.  |
| `getResult()`                       | `mixed`        | Mengembalikan nilai kembalian fiber jika eksekusi berhasil.          |
| `getException()`                    | `?Throwable`   | Mengembalikan exception jika fiber gagal, sebaliknya `null`.         |
| `getContext()`                      | `Context`      | Mengembalikan konteks eksekusi yang terkait dengan fiber.            |
| `cancel()`                          | `void`         | Membatalkan eksekusi fiber dan memicu exception pembatalan.          |

#### Fynn\src\Concurrency\Cancellation\CancellationToken

Token untuk membatalkan operasi.

| Metode                                  | Tipe Kembalian | Deskripsi                                                                            |
| --------------------------------------- | -------------- | ------------------------------------------------------------------------------------ |
| `cancel(?\Throwable $reason = null)`    | `void`         | Membatalkan operasi dan secara opsional mengatur alasan pembatalan.                  |
| `isCancelled()`                         | `bool`         | Mengembalikan `true` jika token telah dibatalkan.                                    |
| `throwIfCancelled()`                    | `void`         | Melempar alasan pembatalan jika token dibatalkan.                                    |
| `onCancelled(callable $callback)`       | `void`         | Mendaftarkan callback yang dijalankan saat pembatalan terjadi.                       |
| `getReason()`                           | `?\Throwable`  | Mengembalikan alasan exception untuk pembatalan, jika ada.                           |
| `createLinkedToken()`                   | `self`         | Membuat token anak yang terhubung ke token saat ini (pembatalan berantai).           |

#### Fynn\src\Concurrency\Context

Konteks eksekusi dengan data bersama.

| Metode                                               | Tipe Kembalian      | Deskripsi                                                |
| ---------------------------------------------------- | ------------------- | -------------------------------------------------------- |
| `getLoop()`                                          | `EventLoop`         | Mengembalikan instance event loop yang terkait.          |
| `getCancellationToken()`                             | `CancellationToken` | Mengembalikan token pembatalan untuk konteks ini.        |
| `withCancellationToken(CancellationToken $token)`    | `self`              | Mengembalikan konteks kloning dengan token pembatalan baru.|
| `get(string $key, mixed $default = null)`            | `mixed`             | Mengambil nilai dari penyimpanan konteks.                |
| `set(string $key, mixed $value)`                     | `void`              | Menyimpan nilai dalam konteks.                           |
| `has(string $key)`                                   | `bool`              | Memeriksa apakah kunci ada di penyimpanan konteks.       |
| `delete(string $key)`                                | `void`              | Menghapus kunci dari penyimpanan konteks.                |
| `clear()`                                            | `void`              | Membersihkan semua nilai konteks yang tersimpan.         |
| `isCancelled()`                                      | `bool`              | Mengembalikan `true` jika konteks telah dibatalkan.      |
| `throwIfCancelled()`                                 | `void`              | Melempar exception jika pembatalan telah dipicu.         |

### Kelas Exception

#### Exceptions

* **Fynn\Exception\AsyncException** — Exception asinkron dasar
* **Fynn\Exception\TimeoutException** — Error timeout operasi
* **Fynn\Exception\StreamException** — Error terkait stream
* **Fynn\Exception\RuntimeException** — Error runtime umum
* **Fynn\Http\HttpException** — Error HTTP
* **Fynn\Network\NetworkException** — Error jaringan
* **Fynn\Concurrency\Cancellation\CancellationException** — Error pembatalan

#### Support

* **Fynn\Support\Arr** — Utilitas array
* **Fynn\Support\Str** — Utilitas string
* **Fynn\Support\Defer** — Helper eksekusi tertunda

#### Core

* **Fynn\Core\Bootstrap** — Bootstrap aplikasi & pencari layanan

### Kelas Factory

#### Fynn\src\Stream\StreamFactory

Membuat instance stream.

| Metode                                                 | Tipe Kembalian  | Deskripsi                                                     |
| ------------------------------------------------------ | --------------- | ------------------------------------------------------------- |
| `createSocketStream($resource)`                        | `SocketStream`  | Membuat stream soket non-blocking dari resource yang valid.   |
| `createReadStream($resource)`                          | `ReadStream`    | Membuat stream baca non-blocking dari resource.               |
| `createWriteStream($resource)`                         | `WriteStream`   | Membuat stream tulis non-blocking dari resource.              |
| `createServer(int $port, string $host = '0.0.0.0')`    | `Promise`       | Membuat server TCP secara asinkron dan mengembalikan promise. |

### Kelas Helper

#### Fynn\src\Core\Scheduler\TaskScheduler

Penjadwalan tugas dan manajemen timer.

| Metode                                                  | Tipe Kembalian    | Deskripsi                                      |
| ------------------------------------------------------- | ----------------- | ---------------------------------------------- |
| `schedule(callable $task, int $priority = 10)`          | `void`            | Menjadwalkan microtask dengan eksekusi prioritas.|
| `scheduleDelayed(float $delay, callable $task)`         | `Timer`           | Menjadwalkan tugas satu kali tertunda.         |
| `scheduleRepeating(float $interval, callable $task)`    | `Timer`           | Menjadwalkan tugas interval berulang.          |
| `cancelTimer(Timer $timer)`                             | `void`            | Membatalkan timer tertentu.                    |
| `cancelAllTimers()`                                     | `void`            | Membatalkan semua timer aktif.                 |
| `getMicrotaskQueue()`                                   | `MicrotaskQueue`  | Mengembalikan instance antrean microtask.      |
| `getLoop()`                                             | `EventLoop`       | Mengembalikan event loop yang terkait.         |

#### Fynn\src\Core\Scheduler\Timer

Representasi Timer.

| Metode             | Tipe Kembalian | Deskripsi                                          |
| ------------------ | -------------- | -------------------------------------------------- |
| `getId()`          | `string`       | Mengembalikan ID timer internal.                   |
| `getInterval()`    | `float`        | Mengembalikan interval timer dalam detik.          |
| `isRepeat()`       | `bool`         | Mengembalikan `true` jika timer berulang.          |
| `isCancelled()`    | `bool`         | Mengembalikan `true` jika timer telah dibatalkan.  |
| `cancel()`         | `void`         | Membatalkan timer dan menghapusnya dari event loop.|

#### Fynn\src\Core\Scheduler\MicrotaskQueue

Antrean untuk penjadwalan microtask.

| Metode                                           | Tipe Kembalian | Deskripsi                                          |
| ------------------------------------------------ | -------------- | -------------------------------------------------- |
| `enqueue(callable $task, int $priority = 10)`    | `void`         | Menambahkan tugas ke antrean dengan prioritas tertentu.|
| `isEmpty(?int $priority = null)`                 | `bool`         | Memeriksa apakah antrean kosong (global atau per prioritas).|
| `clear(?int $priority = null)`                   | `void`         | Menghapus semua tugas atau tugas dengan prioritas tertentu.|

---

## Panduan Migrasi

### Dari ReactPHP ke Fynn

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
    $token->cancel(new \Fynn\Exception\TimeoutException('Operasi timeout'));
});

asyncOperation($token)->then(function ($result) {
    echo $result;
});
Fynn::run();
```

---

## FAQ

### Umum

#### T: Apa itu Fynn?
Fynn adalah pustaka I/O asinkron berkinerja tinggi berbasis event-driven untuk PHP 8.1+. Pustaka ini menyediakan event loop yang sepenuhnya non-blocking, model pemrograman berbasis promise, dan kemampuan jaringan yang komprehensif.

#### T: Apakah saya perlu ekstensi PHP khusus?
Fynn hanya memerlukan ekstensi PHP standar: `json`, `mbstring`, dan `sockets`. Tidak diperlukan ekstensi PECL atau pustaka pihak ketiga.

#### T: Apakah Fynn siap produksi?
Ya! Fynn diimplementasikan sepenuhnya tanpa placeholder atau stub. Semua fitur lengkap dan siap digunakan dalam produksi.

#### T: Bagaimana perbandingan Fynn dengan ReactPHP atau Amp?
Fynn menawarkan arsitektur modern dengan dukungan fiber, tanpa ketergantungan eksternal, dan integrasi lengkap semua komponen. Lihat tabel perbandingan di pendahuluan untuk detail lebih lanjut.

### Event Loop

#### T: Bagaimana cara kerja event loop?
Event loop berjalan dalam siklus berkelanjutan, memproses microtask, timer, I/O stream, dan future callback di setiap tick. Ia menggunakan `stream_select()` untuk multipleks I/O.

#### T: Bisakah saya memiliki banyak event loop?
Fynn menggunakan pola singleton event loop. Hanya satu instance event loop yang boleh ada per proses.

#### T: Bagaimana cara menghentikan event loop?
```php
Fynn::stop();
```

### Promises

#### T: Apa perbedaan antara Promise dan Deferred?
`Deferred` membuat promise yang dapat diselesaikan atau ditolak secara eksternal. `Promise` merepresentasikan hasil dari operasi asinkron yang bisa dilampirkan callback-nya oleh orang lain.

#### T: Bisakah saya menunggu promise tanpa callback?
```php
$value = $promise->await(); // Memblokir sampai selesai
```

#### T: Bagaimana cara menangani banyak promise?
```php
Fynn::all([$prom1, $prom2])->then(function ($results) {
    // Semua promise selesai
});

Fynn::any([$prom1, $prom2])->then(function ($result) {
    // Promise pertama selesai
});
```

### Streams

#### T: Apa itu backpressure?
Backpressure mencegah produsen cepat membebani konsumen lambat. `BackpressureBuffer` milik Fynn menangani ini secara otomatis.

#### T: Bisakah saya membaca dari stdin?
```php
$stdin = fopen('php://stdin', 'r');
stream_set_blocking($stdin, false);
$stream = new ReadStream(Fynn::loop(), $stdin);
$stream->onData(function ($data) {
    echo "Input: {$data}";
});
```

### Jaringan

#### T: Bisakah Fynn menangani WebSockets?
Fynn menyediakan infrastruktur TCP untuk server WebSocket, tetapi tidak menyertakan implementasi WebSocket lengkap. Anda dapat membangunnya menggunakan `TcpServer` dan sistem stream.

#### T: Apakah Fynn mendukung SSL/TLS?
Fynn bekerja dengan enkripsi stream wrapper PHP. Anda dapat menambahkan SSL/TLS dengan menggunakan `stream_socket_enable_crypto()` pada resource yang mendasarinya.

### Fibers

#### T: Apakah saya perlu PHP 8.1 untuk fiber?
Ya, fiber memerlukan PHP 8.1+. Namun, semua fitur Fynn lainnya berfungsi tanpa fiber.

#### T: Apakah fiber lebih baik dari callback?
Fiber memungkinkan Anda menulis kode asinkron yang terlihat sinkron, sehingga lebih mudah dibaca dan dipelihara. Mereka sangat berguna untuk alur kontrol yang kompleks.

### Kinerja

#### T: Berapa banyak koneksi konkuren yang bisa ditangani Fynn?
Fynn dapat menangani ribuan koneksi konkuren, terbatas pada sumber daya sistem dan batasan `stream_select()`.

#### T: Apakah Fynn lebih cepat dari PHP sinkron?
Untuk operasi yang terikat I/O (permintaan HTTP, kueri database, operasi file), model asinkron Fynn dapat mengungguli PHP sinkron secara signifikan dengan memproses banyak operasi secara konkuren.

#### T: Haruskah saya menggunakan Fynn untuk tugas intensif CPU?
Tidak, Fynn dirancang untuk operasi yang terikat I/O. Tugas intensif CPU harus dialihkan ke proses terpisah atau menggunakan ekstensi paralel PHP.

### Masalah Umum

#### T: Mengapa promise saya tidak pernah selesai?
Periksa bahwa:
1. Event loop sedang berjalan
2. Semua operasi asinkron diatur dengan benar
3. Tidak ada exception yang tidak tertangkap
4. Operasi selesai dengan sukses

#### T: Mengapa saya mendapatkan error "Maximum execution time"?
Operasi asinkron mungkin memblokir event loop. Pastikan tidak ada operasi pemblokiran sinkron (seperti `sleep()`, `file_get_contents()`) yang digunakan.

#### T: Bagaimana cara menangani error di promise?
```php
$promise->then(null, function ($error) {
    echo "Error: {$error->getMessage()}";
});
// atau
$promise->catch(function ($error) {
    echo "Error: {$error->getMessage()}";
});
```

### Praktik Terbaik

#### T: Haruskah saya menggunakan fiber atau promise?
Gunakan promise untuk rantai asinkron sederhana dan fiber untuk alur kontrol yang kompleks. Fiber dapat membuat kode lebih mudah dibaca tetapi memiliki overhead lebih besar.

#### T: Bagaimana cara mengatur kode asinkron saya?
- Kelompokkan operasi terkait ke dalam layanan
- Gunakan dependency injection untuk event loop
- Tangani error di tingkat aplikasi
- Gunakan token pembatalan untuk operasi yang dapat dibatalkan

#### T: Bisakah saya mencampur kode sinkron dan asinkron?
Ya, tetapi berhati-hatilah untuk tidak memblokir event loop. Gunakan `Fynn::fiber()` atau promise untuk membungkus operasi sinkron yang seharusnya non-blocking.

---

## Keamanan

### Gambaran Umum

Keamanan penting dalam aplikasi asinkron. Panduan ini mencakup pertimbangan keamanan saat menggunakan Fynn.

### Validasi Input

Selalu validasi input eksternal:

```php
<?php

use Fynn\Fynn;
use Fynn\Network\Tcp\Connection;

// Validasi koneksi TCP
$server = Fynn::tcpServer();
$server->onConnection(function (Connection $conn) {
    $address = $conn->getRemoteAddress();
    
    // Daftar putih IP
    $allowedIPs = ['192.168.1.0/24', '10.0.0.0/8'];
    if (!isIPAllowed($address, $allowedIPs)) {
        echo "Koneksi ditolak dari {$address}\n";
        $conn->close();
        return;
    }
    
    // Pembatasan kecepatan
    static $connections = [];
    $ip = explode(':', $address)[0];
    $connections[$ip] = ($connections[$ip] ?? 0) + 1;
    
    if ($connections[$ip] > 100) { // Maks 100 koneksi per IP
        echo "Batas kecepatan terlampaui untuk {$ip}\n";
        $conn->close();
        return;
    }
});

// Fungsi helper untuk validasi IP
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

// Validasi permintaan HTTP
Fynn::http()->get('https://api.example.com/users/1')->then(
    function ($response) {
        $data = json_decode($response->getBody(), true);
        
        // Validasi data respons
        if (!isset($data['id']) || !is_int($data['id'])) {
            echo "Format respons tidak valid\n";
            return;
        }
        
        // Sanitasi output
        $name = htmlspecialchars($data['name'] ?? '', ENT_QUOTES, 'UTF-8');
        echo "Pengguna: {$name}\n";
    }
);
```

### Perlindungan Timeout

Selalu atur timeout untuk operasi jaringan:

```php
<?php

use Fynn\Fynn;
use Fynn\Concurrency\Cancellation\CancellationToken;

// Permintaan HTTP dengan timeout
Fynn::http()->get('https://api.example.com', [], 5.0)->then(
    function ($response) {
        echo "Respons diterima\n";
    },
    function ($error) {
        echo "Permintaan gagal: {$error->getMessage()}\n";
    }
);

// Koneksi TCP dengan timeout
Fynn::tcpClient()->connect('example.com', 80, 3.0)->then(
    function ($connection) {
        echo "Terhubung\n";
    },
    function ($error) {
        echo "Koneksi gagal: {$error->getMessage()}\n";
    }
);

// Timeout umum menggunakan pembatalan
$token = Fynn::cancellationToken();
Fynn::delay(10.0, function () use ($token) {
    $token->cancel(new \Fynn\Exception\TimeoutException('Operasi timeout'));
});
```

### Batasan Sumber Daya

Cegah kehabisan sumber daya:

```php
<?php

use Fynn\Fynn;

// Batasi koneksi konkuren
Fynn::http()->setMaxConnections(20);
Fynn::fiber()->setMaxConcurrent(50);

// Pantau penggunaan sumber daya
$maxMemory = 100 * 1024 * 1024; // 100MB
$startTime = time();

Fynn::repeat(5.0, function () use ($maxMemory, $startTime) {
    // Periksa memori
    $memory = memory_get_usage(true);
    if ($memory > $maxMemory) {
        echo "Batas memori terlampaui: " . ($memory / 1024 / 1024) . "MB\n";
        Fynn::stop();
    }
    
    // Periksa waktu jalan
    $runtime = time() - $startTime;
    if ($runtime > 3600) { // Maks 1 jam
        echo "Batas waktu jalan maksimum terlampaui\n";
        Fynn::stop();
    }
});

// Middleware pembatas kecepatan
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
        
        // Bersihkan entri lama
        $this->requests = array_filter($this->requests, 
            fn($time) => $time > ($now - $this->timeWindow)
        );
        
        // Periksa batas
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

### Sanitasi Input

```php
<?php

use Fynn\Fynn;
use Fynn\Http\Client\Response;

// Sanitasi data respons
Fynn::http()->get('https://api.example.com')->then(
    function (Response $response) {
        // Validasi respons
        $contentType = $response->getHeaderLine('content-type');
        if (strpos($contentType, 'application/json') === false) {
            echo "Tipe konten tidak valid\n";
            return;
        }
        
        // Parse dan validasi JSON
        $data = json_decode($response->getBody(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            echo "Respons JSON tidak valid\n";
            return;
        }
        
        // Sanitasi string
        $safeData = array_map(function ($value) {
            if (is_string($value)) {
                return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
            }
            return $value;
        }, $data);
        
        echo "Data aman: " . json_encode($safeData) . "\n";
    }
);
```

### Keamanan Koneksi

```php
<?php

use Fynn\Fynn;
use Fynn\Network\Tcp\Connection;

// Server TCP aman
$server = Fynn::tcpServer();

$server->listen(8443, '127.0.0.1')->then(function () {
    echo "Server aman mendengarkan di localhost:8443\n";
});

$server->onConnection(function (Connection $conn) {
    // Aktifkan SSL/TLS jika dikonfigurasi
    // stream_socket_enable_crypto($stream, true, STREAM_CRYPTO_METHOD_TLSv1_2_SERVER);
    
    // Validasi koneksi
    $remoteAddr = $conn->getRemoteAddress();
    
    // Periksa daftar blokir
    $blockedIPs = ['10.0.0.1', '192.168.1.100'];
    if (in_array(explode(':', $remoteAddr)[0], $blockedIPs)) {
        $conn->close();
        return;
    }
    
    // Atur batas koneksi
    $conn->onData(function ($data) use ($conn) {
        if (strlen($data) > 1024 * 1024) { // Maks 1MB
            $conn->close();
            return;
        }
        
        // Proses data
        $conn->write("OK\n");
    });
});
```

---

### Struktur Direktori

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

## Kesimpulan

Fynn adalah pustaka I/O asinkron lengkap yang siap produksi untuk PHP 8.1+. Dengan fitur-fitur termasuk:

- **Event Loop yang Kuat** dengan multipleks I/O yang efisien
- **Sistem Promise Lengkap** dengan dukungan rantai penuh
- **Abstraksi Stream** dengan penanganan backpressure
- **Jaringan TCP** (klien dan server)
- **Klien HTTP** dengan connection pooling
- **Dukungan Fiber** untuk konkurensi modern
- **Token Pembatalan** untuk operasi yang dapat dibatalkan
- **Penanganan Error yang Komprehensif** di seluruh bagian

Fynn menyediakan semua yang diperlukan untuk membangun aplikasi asinkron yang skalabel dan mudah dipelihara di PHP.

### Keunggulan Utama

1. **Nol Ketergantungan** - Hanya menggunakan fungsi bawaan PHP
2. **Arsitektur Modern** - Dibangun khusus untuk PHP 8.1+
3. **Integrasi Lengkap** - Semua komponen bekerja bersama secara mulus
4. **Siap Produksi** - Diimplementasikan sepenuhnya dan diuji secara menyeluruh
5. **Dokumentasi Lengkap** - Dokumentasi komprehensif untuk semua fitur

---

**Fynn v1.0.0** - ©2026 Kontributor Fynn. Lisensi MIT.