<?php

declare(strict_types=1);

namespace Fynn\Http\Client;

class Request
{
    private string $method;
    private string $url;
    private string $host;
    private int $port;
    private string $path;
    private array $headers;
    private ?string $body;
    private string $protocolVersion;
    private float $timeout;
    
    public function __construct(
        string $method,
        string $url,
        array $headers = [],
        ?string $body = null,
        float $timeout = 30.0
    ) {
        $this->method = strtoupper($method);
        $this->url = $url;
        $this->headers = array_merge($this->getDefaultHeaders(), $headers);
        $this->body = $body;
        $this->protocolVersion = '1.1';
        $this->timeout = $timeout;
        
        $this->parseUrl($url);
    }
    
    private function parseUrl(string $url): void
    {
        $parts = parse_url($url);
        
        if ($parts === false) {
            throw new \InvalidArgumentException("Invalid URL: {$url}");
        }
        
        if (!isset($parts['host'])) {
            throw new \InvalidArgumentException("Missing host in URL: {$url}");
        }
        
        $this->host = $parts['host'];
        $this->port = isset($parts['port']) ? (int) $parts['port'] : 80;
        $this->path = ($parts['path'] ?? '/') . (isset($parts['query']) ? '?' . $parts['query'] : '');
        
        if (isset($parts['scheme'])) {
            if ($parts['scheme'] === 'https') {
                $this->port = 443;
            }
        }
    }
    
    private function getDefaultHeaders(): array
    {
        return [
            'User-Agent' => 'Fynn HTTP Client/1.0',
            'Accept' => '*/*',
            'Connection' => 'keep-alive',
        ];
    }
    
    public function getMethod(): string
    {
        return $this->method;
    }
    
    public function getUrl(): string
    {
        return $this->url;
    }
    
    public function getHost(): string
    {
        return $this->host;
    }
    
    public function getPort(): int
    {
        return $this->port;
    }
    
    public function getPath(): string
    {
        return $this->path;
    }
    
    public function getHeaders(): array
    {
        return $this->headers;
    }
    
    public function getHeader(string $name, string $default = null): ?string
    {
        return $this->headers[$name] ?? $default;
    }
    
    public function setHeader(string $name, string $value): void
    {
        $this->headers[$name] = $value;
    }
    
    public function getBody(): ?string
    {
        return $this->body;
    }
    
    public function getProtocolVersion(): string
    {
        return $this->protocolVersion;
    }
    
    public function getTimeout(): float
    {
        return $this->timeout;
    }
    
    public function toHttpString(): string
    {
        $lines = [];
        
        $lines[] = "{$this->method} {$this->path} HTTP/{$this->protocolVersion}";
        
        $hostHeader = $this->host;
        if (($this->port !== 80 && $this->port !== 443)) {
            $hostHeader .= ":{$this->port}";
        }
        $lines[] = "Host: {$hostHeader}";
        
        if ($this->body !== null) {
            $this->headers['Content-Length'] = (string) strlen($this->body);
        }
        
        foreach ($this->headers as $name => $value) {
            $lines[] = "{$name}: {$value}";
        }
        
        $lines[] = '';
        $lines[] = '';
        
        $request = implode("\r\n", $lines);
        
        if ($this->body !== null) {
            $request .= $this->body;
        }
        
        return $request;
    }
}