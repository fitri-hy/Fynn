<?php

declare(strict_types=1);

namespace Fynn\Support;

class Str
{
    public static function contains(string $haystack, string $needle, bool $caseSensitive = true): bool
    {
        if ($caseSensitive) {
            return strpos($haystack, $needle) !== false;
        }
        
        return stripos($haystack, $needle) !== false;
    }
    
    public static function startsWith(string $haystack, string $needle): bool
    {
        return strpos($haystack, $needle) === 0;
    }
    
    public static function endsWith(string $haystack, string $needle): bool
    {
        $length = strlen($needle);
        
        if ($length === 0) {
            return true;
        }
        
        return substr($haystack, -$length) === $needle;
    }
    
    public static function snake(string $value, string $delimiter = '_'): string
    {
        $value = preg_replace('/\s+/u', '', $value);
        $value = mb_strtolower(preg_replace('/(.)(?=[A-Z])/u', '$1' . $delimiter, $value));
        
        return $value;
    }
    
    public static function camel(string $value): string
    {
        return lcfirst(self::studly($value));
    }
    
    public static function studly(string $value): string
    {
        $value = ucwords(str_replace(['-', '_'], ' ', $value));
        
        return str_replace(' ', '', $value);
    }
    
    public static function kebab(string $value): string
    {
        return self::snake($value, '-');
    }
    
    public static function limit(string $value, int $limit = 100, string $end = '...'): string
    {
        if (mb_strwidth($value, 'UTF-8') <= $limit) {
            return $value;
        }
        
        return rtrim(mb_strimwidth($value, 0, $limit, '', 'UTF-8')) . $end;
    }
    
    public static function random(int $length = 16): string
    {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $charactersLength = strlen($characters);
        $randomString = '';
        
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[random_int(0, $charactersLength - 1)];
        }
        
        return $randomString;
    }
    
    public static function uuid(): string
    {
        $data = random_bytes(16);
        
        // Set version to 0100
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        // Set bits 6-7 to 10
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
        
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
    
    public static function pad(string $value, int $length, string $pad = ' ', int $type = STR_PAD_RIGHT): string
    {
        return str_pad($value, $length, $pad, $type);
    }
    
    public static function split(string $value, string $delimiter = ','): array
    {
        return array_map('trim', explode($delimiter, $value));
    }
    
    public static function join(array $pieces, string $glue = ', '): string
    {
        return implode($glue, $pieces);
    }
    
    public static function removeWhitespace(string $value): string
    {
        return preg_replace('/\s+/', '', $value);
    }
    
    public static function truncate(string $value, int $length, string $suffix = '...'): string
    {
        if (strlen($value) <= $length) {
            return $value;
        }
        
        return substr($value, 0, $length) . $suffix;
    }
    
    public static function title(string $value): string
    {
        return ucwords(str_replace(['-', '_'], ' ', $value));
    }
    
    public static function lower(string $value): string
    {
        return mb_strtolower($value, 'UTF-8');
    }
    
    public static function upper(string $value): string
    {
        return mb_strtoupper($value, 'UTF-8');
    }
    
    public static function is(string $pattern, string $value): bool
    {
        $patterns = is_array($pattern) ? $pattern : [$pattern];
        
        foreach ($patterns as $pattern) {
            $pattern = preg_quote($pattern, '/');
            $pattern = str_replace('\*', '.*', $pattern);
            
            if (preg_match('/^' . $pattern . '\z/', $value) === 1) {
                return true;
            }
        }
        
        return false;
    }
    
    public static function replaceFirst(string $search, string $replace, string $subject): string
    {
        $position = strpos($subject, $search);
        
        if ($position !== false) {
            return substr_replace($subject, $replace, $position, strlen($search));
        }
        
        return $subject;
    }
    
    public static function replaceLast(string $search, string $replace, string $subject): string
    {
        $position = strrpos($subject, $search);
        
        if ($position !== false) {
            return substr_replace($subject, $replace, $position, strlen($search));
        }
        
        return $subject;
    }
    
    public static function repeat(string $value, int $times): string
    {
        return str_repeat($value, $times);
    }
    
    public static function reverse(string $value): string
    {
        return strrev($value);
    }
    
    public static function isJson(string $value): bool
    {
        json_decode($value);
        return json_last_error() === JSON_ERROR_NONE;
    }
    
    public static function isEmail(string $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    public static function isUrl(string $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_URL) !== false;
    }
    
    public static function extractNumbers(string $value): array
    {
        preg_match_all('/\d+/', $value, $matches);
        return array_map('intval', $matches[0]);
    }
    
    public static function mask(string $value, int $start = 0, int $length = null, string $mask = '*'): string
    {
        $maskLength = $length ?? (strlen($value) - $start);
        
        if ($maskLength <= 0) {
            return $value;
        }
        
        return substr_replace($value, str_repeat($mask, $maskLength), $start, $maskLength);
    }
}