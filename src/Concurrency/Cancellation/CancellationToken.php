<?php

declare(strict_types=1);

namespace Fynn\Concurrency\Cancellation;

class CancellationToken
{
    private bool $cancelled = false;
    private ?\Throwable $reason = null;
    
    private array $callbacks = [];
    
    public function cancel(?\Throwable $reason = null): void
    {
        if ($this->cancelled) {
            return;
        }
        
        $this->cancelled = true;
        $this->reason = $reason ?? new CancellationException('Operation was cancelled');
        
        $this->notifyCallbacks();
    }
    
    public function isCancelled(): bool
    {
        return $this->cancelled;
    }
    
    public function throwIfCancelled(): void
    {
        if ($this->cancelled) {
            throw $this->reason ?? new CancellationException('Operation was cancelled');
        }
    }
    
    public function onCancelled(callable $callback): void
    {
        if ($this->cancelled) {
            $callback($this->reason);
            return;
        }
        
        $this->callbacks[] = $callback;
    }
    
    public function getReason(): ?\Throwable
    {
        return $this->reason;
    }
    
    private function notifyCallbacks(): void
    {
        $callbacks = $this->callbacks;
        $this->callbacks = [];
        
        foreach ($callbacks as $callback) {
            try {
                $callback($this->reason);
            } catch (\Throwable $e) {
                error_log('Cancellation callback error: ' . $e->getMessage());
            }
        }
    }
    
    public function createLinkedToken(): self
    {
        $token = new self();
        
        $this->onCancelled(function (?\Throwable $reason) use ($token) {
            $token->cancel($reason);
        });
        
        return $token;
    }
    
    public static function createTimeout(float $seconds): self
    {
        $token = new self();
        
        // Note: This requires external timer mechanism to cancel
        // The timeout cancellation should be handled by the scheduler
        
        return $token;
    }
}