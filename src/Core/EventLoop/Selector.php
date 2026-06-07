<?php

declare(strict_types=1);

namespace Fynn\Core\EventLoop;

use Fynn\Exception\AsyncException;

class Selector
{
    private const DEFAULT_TIMEOUT = 0.0;

    public function select(array $readStreams, array $writeStreams, float $timeout = self::DEFAULT_TIMEOUT): array
    {
        $read = [];
        $write = [];
        
        foreach ($readStreams as $streamData) {
            if (isset($streamData['stream']) && is_resource($streamData['stream'])) {
                $key = (int) $streamData['stream'];
                $read[$key] = $streamData['stream'];
            }
        }
        
        foreach ($writeStreams as $streamData) {
            if (isset($streamData['stream']) && is_resource($streamData['stream'])) {
                $key = (int) $streamData['stream'];
                $write[$key] = $streamData['stream'];
            }
        }
        
        if (empty($read) && empty($write)) {
            return ['read' => [], 'write' => []];
        }
        
        $except = [];
        $seconds = (int) $timeout;
        $microseconds = (int) (($timeout - $seconds) * 1000000);
        
        $result = @stream_select($read, $write, $except, $seconds, $microseconds);
        
        if ($result === false) {
            $error = error_get_last();
            if ($error && strpos($error['message'], 'interrupted') === false) {
                throw new AsyncException('Stream select failed: ' . ($error['message'] ?? 'Unknown error'));
            }
            return ['read' => [], 'write' => []];
        }
        
        return ['read' => $read, 'write' => $write];
    }

    public function hasStreams(array $readStreams, array $writeStreams): bool
    {
        foreach ($readStreams as $data) {
            if (isset($data['stream']) && is_resource($data['stream'])) {
                return true;
            }
        }
        
        foreach ($writeStreams as $data) {
            if (isset($data['stream']) && is_resource($data['stream'])) {
                return true;
            }
        }
        
        return false;
    }
}