<?php

declare(strict_types=1);

namespace Fynn\Http\Parser;

class HttpParser
{
    private HeaderParser $headerParser;
    private string $body = '';
    private bool $complete = false;
    
    private int $contentLength = -1;
    private bool $chunked = false;
    private string $chunkRemaining = '';
    private int $chunkSize = -1;
    
    public function __construct()
    {
        $this->headerParser = new HeaderParser();
    }
    
    public function feed(string $data): void
    {
        if ($this->complete) {
            return;
        }
        
        if (!$this->headerParser->isComplete()) {
            $this->headerParser->feed($data);
            
            if ($this->headerParser->isComplete()) {
                $this->initializeBodyParsing();
                $remaining = $this->headerParser->getRemainingBuffer();
                if (!empty($remaining)) {
                    $this->feed($remaining);
                }
            }
        } else {
            $this->parseBody($data);
        }
    }
    
    private function initializeBodyParsing(): void
    {
        $headers = $this->headerParser->getHeaders();
        
        if (isset($headers['content-length'])) {
            $this->contentLength = (int) $headers['content-length'];
        }
        
        if (isset($headers['transfer-encoding'])) {
            if (stripos($headers['transfer-encoding'], 'chunked') !== false) {
                $this->chunked = true;
            }
        }
        
        $statusCode = $this->headerParser->getStatusCode();
        if (in_array($statusCode, [204, 304]) || $statusCode < 200) {
            $this->complete = true;
        }
    }
    
    private function parseBody(string $data): void
    {
        if ($this->chunked) {
            $this->parseChunkedBody($data);
        } elseif ($this->contentLength >= 0) {
            $this->body .= $data;
            
            if (strlen($this->body) >= $this->contentLength) {
                $this->body = substr($this->body, 0, $this->contentLength);
                $this->complete = true;
            }
        } else {
            $this->body .= $data;
        }
    }
    
    private function parseChunkedBody(string $data): void
    {
        $this->chunkRemaining .= $data;
        
        while (true) {
            if ($this->chunkSize < 0) {
                $pos = strpos($this->chunkRemaining, "\r\n");
                
                if ($pos === false) {
                    break; // Need more data
                }
                
                $sizeLine = substr($this->chunkRemaining, 0, $pos);
                $this->chunkRemaining = substr($this->chunkRemaining, $pos + 2);
                
                $parts = explode(';', $sizeLine, 2);
                $this->chunkSize = hexdec(trim($parts[0]));
                
                if ($this->chunkSize === 0) {
                    $this->complete = true;
                    break;
                }
            }
            
            if (strlen($this->chunkRemaining) >= $this->chunkSize + 2) {
                $chunkData = substr($this->chunkRemaining, 0, $this->chunkSize);
                $this->body .= $chunkData;
                $this->chunkRemaining = substr($this->chunkRemaining, $this->chunkSize + 2);
                $this->chunkSize = -1;
            } else {
                break; // Need more data
            }
        }
    }
    
    public function isComplete(): bool
    {
        return $this->complete;
    }
    
    public function getHeaders(): array
    {
        return $this->headerParser->getHeaders();
    }
    
    public function getBody(): string
    {
        return $this->body;
    }
    
    public function getStatusCode(): int
    {
        return $this->headerParser->getStatusCode();
    }
    
    public function getStatusReason(): string
    {
        return $this->headerParser->getStatusReason();
    }
    
    public function getProtocolVersion(): string
    {
        return $this->headerParser->getProtocolVersion();
    }
    
    public function reset(): void
    {
        $this->headerParser->reset();
        $this->body = '';
        $this->complete = false;
        $this->contentLength = -1;
        $this->chunked = false;
        $this->chunkRemaining = '';
        $this->chunkSize = -1;
    }
}