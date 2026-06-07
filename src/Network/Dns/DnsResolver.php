<?php

declare(strict_types=1);

namespace Fynn\Network\Dns;

use Fynn\Core\EventLoop\EventLoop;
use Fynn\Promise\Promise;
use Fynn\Promise\Deferred;
use Fynn\Network\NetworkException;

class DnsResolver
{
    private EventLoop $loop;
    
    private array $cache = [];
    
    private int $cacheTtl = 300; // 5 minutes default
    
    public function __construct(EventLoop $loop)
    {
        $this->loop = $loop;
    }
    
    public function resolve(string $host): Promise
    {
        $deferred = new Deferred($this->loop);
        
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $deferred->resolve($host);
            return $deferred->promise();
        }
        
        $cached = $this->getFromCache($host);
        if ($cached !== null) {
            $deferred->resolve($cached);
            return $deferred->promise();
        }
        
        $this->loop->futureTick(function () use ($host, $deferred) {
            try {
                $ip = $this->performResolution($host);
                
                if ($ip !== null) {
                    $this->addToCache($host, $ip);
                    $deferred->resolve($ip);
                } else {
                    $deferred->reject(new NetworkException(
                        "DNS resolution failed: {$host}",
                        0,
                        null,
                        $host,
                        0
                    ));
                }
            } catch (\Throwable $e) {
                $deferred->reject(new NetworkException(
                    "DNS resolution error: {$e->getMessage()}",
                    0,
                    $e,
                    $host,
                    0
                ));
            }
        });
        
        return $deferred->promise();
    }
    
    private function performResolution(string $host): ?string
    {
        $ip = @gethostbyname($host);
        
        if ($ip !== $host && filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }
        
        $records = @dns_get_record($host, DNS_A);
        
        if ($records !== false && !empty($records)) {
            return $records[0]['ip'];
        }
        
        return null;
    }
    
    public function resolveAll(string $host): Promise
    {
        $deferred = new Deferred($this->loop);
        
        $this->loop->futureTick(function () use ($host, $deferred) {
            try {
                $ips = [];
                
                if (filter_var($host, FILTER_VALIDATE_IP)) {
                    $deferred->resolve([$host]);
                    return;
                }
                
                $records = @dns_get_record($host, DNS_A);
                
                if ($records !== false) {
                    foreach ($records as $record) {
                        if (isset($record['ip']) && filter_var($record['ip'], FILTER_VALIDATE_IP)) {
                            $ips[] = $record['ip'];
                        }
                    }
                }
                
                if (!empty($ips)) {
                    $deferred->resolve($ips);
                } else {
                    $deferred->reject(new NetworkException(
                        "DNS resolution failed: {$host}",
                        0,
                        null,
                        $host,
                        0
                    ));
                }
            } catch (\Throwable $e) {
                $deferred->reject(new NetworkException(
                    "DNS resolution error: {$e->getMessage()}",
                    0,
                    $e,
                    $host,
                    0
                ));
            }
        });
        
        return $deferred->promise();
    }
    
    private function getFromCache(string $host): ?string
    {
        $key = strtolower($host);
        
        if (isset($this->cache[$key])) {
            $entry = $this->cache[$key];
            
            if ($entry['expiry'] > microtime(true)) {
                return $entry['ip'];
            }
            
            unset($this->cache[$key]);
        }
        
        return null;
    }
    
    private function addToCache(string $host, string $ip): void
    {
        $key = strtolower($host);
        $this->cache[$key] = [
            'ip' => $ip,
            'expiry' => microtime(true) + $this->cacheTtl,
        ];
    }
    
    public function setCacheTtl(int $ttl): void
    {
        $this->cacheTtl = $ttl;
    }
    
    public function clearCache(): void
    {
        $this->cache = [];
    }
}