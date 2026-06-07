<?php

declare(strict_types=1);

namespace Fynn\Http\Parser;

class HeaderParser
{
    private string $buffer = '';
    private bool $complete = false;
    
    private array $headers = [];
    
    private string $protocolVersion = '1.1';
    private int $statusCode = 0;
    private string $statusReason = '';
    private bool $headersReceived = false;
    
    public function feed(string $data): void
    {
        if ($this->complete) {
            return;
        }
        
        $this->buffer .= $data;
        
        $headerEnd = strpos($this->buffer, "\r\n\r\n");
        
        if ($headerEnd !== false) {
            $headerSection = substr($this->buffer, 0, $headerEnd);
            $this->parseHeaders($headerSection);
            $this->buffer = substr($this->buffer, $headerEnd + 4);
            $this->complete = true;
        }
    }
    
    private function parseHeaders(string $headerSection): void
    {
        $lines = explode("\r\n", $headerSection);
        
        if (empty($lines)) {
            return;
        }
        
        $statusLine = array_shift($lines);
        $this->parseStatusLine($statusLine);
        
        $this->headers = [];
        
        foreach ($lines as $line) {
            if (empty($line)) {
                continue;
            }
            
            if (preg_match('/^\s+(.+)$/', $line, $matches)) {
                $lastKey = array_key_last($this->headers);
                if ($lastKey !== null) {
                    $this->headers[$lastKey] .= ' ' . trim($matches[1]);
                }
                continue;
            }
            
            $parts = explode(':', $line, 2);
            
            if (count($parts) === 2) {
                $name = trim($parts[0]);
                $value = trim($parts[1]);
                
                $name = strtolower($name);
                
                if (isset($this->headers[$name])) {
                    $this->headers[$name] .= ', ' . $value;
                } else {
                    $this->headers[$name] = $value;
                }
            }
        }
        
        $this->headersReceived = true;
    }
    
    private function parseStatusLine(string $statusLine): void
    {
        if (preg_match('/^HTTP\/(\d+\.\d+)\s+(\d+)\s+(.+)$/', $statusLine, $matches)) {
            $this->protocolVersion = $matches[1];
            $this->statusCode = (int) $matches[2];
            $this->statusReason = $matches[3];
        }
    }
    
    public function isComplete(): bool
    {
        return $this->complete;
    }
    
    public function getHeaders(): array
    {
        return $this->headers;
    }
    
    public function getHeader(string $name, string $default = null): ?string
    {
        $name = strtolower($name);
        return $this->headers[$name] ?? $default;
    }
    
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
    
    public function getStatusReason(): string
    {
        return $this->statusReason;
    }
    
    public function getProtocolVersion(): string
    {
        return $this->protocolVersion;
    }
    
    public function getRemainingBuffer(): string
    {
        return $this->buffer;
    }
    
    public function reset(): void
    {
        $this->buffer = '';
        $this->complete = false;
        $this->headers = [];
        $this->protocolVersion = '1.1';
        $this->statusCode = 0;
        $this->statusReason = '';
        $this->headersReceived = false;
    }
}