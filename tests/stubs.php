<?php

// The handful of WordPress functions the units under test actually reach.

if (!function_exists('__')) {
    function __(string $text, string $domain = 'default'): string
    {
        return $text;
    }
}

if (!function_exists('absint')) {
    function absint($value): int
    {
        return abs((int) $value);
    }
}

if (!function_exists('sanitize_title')) {
    function sanitize_title(string $title): string
    {
        $title = preg_replace('/[^a-z0-9_-]/', '-', strtolower(strip_tags($title)));

        return trim(preg_replace('/-+/', '-', $title), '-');
    }
}
