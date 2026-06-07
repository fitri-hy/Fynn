<?php

declare(strict_types=1);

namespace Fynn\Http\Client;

class Response
{
    private int $statusCode;
    private string $statusReason;
    private array $headers;
    private string $body;
    private string $protocolVersion;
    private array $cookies = [];
    
    public function __construct(
        int $statusCode,
        string $statusReason,
        array $headers,
        string $body,
        string $protocolVersion = '1.1'
    ) {
        $this->statusCode = $statusCode;
        $this->statusReason = $statusReason;
        $this->headers = $headers;
        $this->body = $body;
        $this->protocolVersion = $protocolVersion;
        
        $this->parseCookies();
    }
    
    private function parseCookies(): void
    {
        if (isset($this->headers['set-cookie'])) {
            $cookieHeaders = is_array($this->headers['set-cookie']) 
                ? $this->headers['set-cookie'] 
                : [$this->headers['set-cookie']];
            
            foreach ($cookieHeaders as $cookieString) {
                $parts = explode(';', $cookieString);
                $cookiePart = trim(array_shift($parts));
                
                if (strpos($cookiePart, '=') !== false) {
                    [$name, $value] = explode('=', $cookiePart, 2);
                    $this->cookies[trim($name)] = trim($value);
                }
            }
        }
    }
    
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
    
    public function getStatusReason(): string
    {
        return $this->statusReason;
    }
    
    public function getHeaders(): array
    {
        return $this->headers;
    }
    
    public function getHeader(string $name, string $default = null): ?string
    {
        $name = strtolower($name);
        
        foreach ($this->headers as $headerName => $value) {
            if (strtolower($headerName) === $name) {
                return is_array($value) ? $value[0] : $value;
            }
        }
        
        return $default;
    }
    
    public function getBody(): string
    {
        return $this->body;
    }
    
    public function getProtocolVersion(): string
    {
        return $this->protocolVersion;
    }
    
    public function getCookies(): array
    {
        return $this->cookies;
    }
    
    public function getCookie(string $name, string $default = null): ?string
    {
        return $this->cookies[$name] ?? $default;
    }
    
    public function isSuccess(): bool
    {
        return $this->statusCode >= 200 && $this->statusCode < 300;
    }
    
    public function isRedirect(): bool
    {
        return in_array($this->statusCode, [301, 302, 303, 307, 308]);
    }
    
    public function isClientError(): bool
    {
        return $this->statusCode >= 400 && $this->statusCode < 500;
    }
    
    public function isServerError(): bool
    {
        return $this->statusCode >= 500 && $this->statusCode < 600;
    }
    
    public function getHeaderLine(string $name): string
    {
        $value = $this->getHeader($name);
        return $value ?? '';
    }
    
    public function hasHeader(string $name): bool
    {
        return $this->getHeader($name) !== null;
    }
    
    public function toArray(): array
    {
        return [
            'status_code' => $this->statusCode,
            'status_reason' => $this->statusReason,
            'headers' => $this->headers,
            'body' => $this->body,
            'cookies' => $this->cookies,
            'protocol' => $this->protocolVersion,
        ];
    }
}