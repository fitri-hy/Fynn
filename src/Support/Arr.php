<?php

declare(strict_types=1);

namespace Fynn\Support;

class Arr
{
    public static function flatten(array $array, int $depth = INF): array
    {
        $result = [];
        
        foreach ($array as $value) {
            if (is_array($value) && $depth > 0) {
                $result = array_merge($result, self::flatten($value, $depth - 1));
            } else {
                $result[] = $value;
            }
        }
        
        return $result;
    }
    
    public static function get(array $array, string $key, mixed $default = null): mixed
    {
        if ($key === '') {
            return $array;
        }
        
        $keys = explode('.', $key);
        
        foreach ($keys as $segment) {
            if (!is_array($array) || !array_key_exists($segment, $array)) {
                return $default;
            }
            $array = $array[$segment];
        }
        
        return $array;
    }
    
    public static function set(array &$array, string $key, mixed $value): array
    {
        $keys = explode('.', $key);
        
        while (count($keys) > 1) {
            $key = array_shift($keys);
            
            if (!isset($array[$key]) || !is_array($array[$key])) {
                $array[$key] = [];
            }
            
            $array = &$array[$key];
        }
        
        $array[array_shift($keys)] = $value;
        
        return $array;
    }
    
    public static function has(array $array, string $key): bool
    {
        if ($key === '') {
            return true;
        }
        
        $keys = explode('.', $key);
        
        foreach ($keys as $segment) {
            if (!is_array($array) || !array_key_exists($segment, $array)) {
                return false;
            }
            $array = $array[$segment];
        }
        
        return true;
    }
    
    public static function remove(array &$array, string $key): void
    {
        $keys = explode('.', $key);
        
        while (count($keys) > 1) {
            $key = array_shift($keys);
            
            if (!isset($array[$key]) || !is_array($array[$key])) {
                return;
            }
            
            $array = &$array[$key];
        }
        
        unset($array[array_shift($keys)]);
    }
    
    public static function wrap(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }
        
        return [$value];
    }
    
    public static function first(array $array, callable $callback = null, mixed $default = null): mixed
    {
        if ($callback === null) {
            return empty($array) ? $default : reset($array);
        }
        
        foreach ($array as $key => $value) {
            if ($callback($value, $key)) {
                return $value;
            }
        }
        
        return $default;
    }
    
    public static function last(array $array, callable $callback = null, mixed $default = null): mixed
    {
        if ($callback === null) {
            return empty($array) ? $default : end($array);
        }
        
        return self::first(array_reverse($array, true), $callback, $default);
    }
    
    public static function pluck(array $array, string $value, ?string $key = null): array
    {
        $results = [];
        
        foreach ($array as $itemKey => $item) {
            $itemValue = self::get((array) $item, $value);
            
            if ($key === null) {
                $results[] = $itemValue;
            } else {
                $itemKey = self::get((array) $item, $key);
                $results[$itemKey] = $itemValue;
            }
        }
        
        return $results;
    }
    
    public static function accessible(mixed $value): bool
    {
        return is_array($value) || $value instanceof \ArrayAccess;
    }
    
    public static function sortRecursive(array $array): array
    {
        foreach ($array as &$value) {
            if (is_array($value)) {
                $value = self::sortRecursive($value);
            }
        }
        
        ksort($array);
        
        return $array;
    }
}
