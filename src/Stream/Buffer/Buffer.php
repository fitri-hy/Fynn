<?php

declare(strict_types=1);

namespace Fynn\Stream\Buffer;

class Buffer
{
    private string $data = '';
    private int $size = 0;
    private int $capacity;
    
    public function __construct(int $capacity = 1048576) // 1MB default
    {
        $this->capacity = $capacity;
    }
    
    public function push(string $data): void
    {
        $dataLength = strlen($data);
        
        if ($this->size + $dataLength > $this->capacity) {
            throw new \OverflowException('Buffer overflow: cannot push ' . $dataLength . ' bytes');
        }
        
        $this->data .= $data;
        $this->size += $dataLength;
    }
    
    public function shift(int $length = null): ?string
    {
        if ($this->isEmpty()) {
            return null;
        }
        
        if ($length === null || $length >= $this->size) {
            $chunk = $this->data;
            $this->data = '';
            $this->size = 0;
            return $chunk;
        }
        
        $chunk = substr($this->data, 0, $length);
        $this->data = substr($this->data, $length);
        $this->size -= $length;
        
        return $chunk;
    }
    
    public function unshift(string $data): void
    {
        $this->data = $data . $this->data;
        $this->size += strlen($data);
    }
    
    public function peek(int $length = null): ?string
    {
        if ($this->isEmpty()) {
            return null;
        }
        
        if ($length === null || $length >= $this->size) {
            return $this->data;
        }
        
        return substr($this->data, 0, $length);
    }
    
    public function clear(): void
    {
        $this->data = '';
        $this->size = 0;
    }
    
    public function isEmpty(): bool
    {
        return $this->size === 0;
    }
    
    public function getSize(): int
    {
        return $this->size;
    }
    
    public function getCapacity(): int
    {
        return $this->capacity;
    }
    
    public function setCapacity(int $capacity): void
    {
        $this->capacity = $capacity;
    }
    
    public function __toString(): string
    {
        return $this->data;
    }
}
