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

if (!function_exists('add_action')) {
    /** Records hook registrations so tests can fire them on demand. */
    function add_action(string $hook, $callback, int $priority = 10, int $args = 1): bool
    {
        $GLOBALS['helix_test_hooks'][$hook][] = $callback;

        return true;
    }
}

if (!function_exists('add_filter')) {
    function add_filter(string $hook, $callback, int $priority = 10, int $args = 1): bool
    {
        return add_action($hook, $callback, $priority, $args);
    }
}

if (!function_exists('helix_test_fire')) {
    /** @return int number of callbacks invoked */
    function helix_test_fire(string $hook): int
    {
        $callbacks = $GLOBALS['helix_test_hooks'][$hook] ?? [];

        foreach ($callbacks as $callback) {
            $callback();
        }

        return count($callbacks);
    }
}

if (!function_exists('helix_test_reset_hooks')) {
    function helix_test_reset_hooks(): void
    {
        $GLOBALS['helix_test_hooks']   = [];
        $GLOBALS['helix_test_options'] = [];
        $GLOBALS['helix_test_flushed'] = 0;
    }
}

if (!function_exists('get_option')) {
    function get_option(string $name, $default = false)
    {
        return $GLOBALS['helix_test_options'][$name] ?? $default;
    }
}

if (!function_exists('update_option')) {
    function update_option(string $name, $value): bool
    {
        $GLOBALS['helix_test_options'][$name] = $value;

        return true;
    }
}

if (!function_exists('flush_rewrite_rules')) {
    function flush_rewrite_rules(bool $hard = true): void
    {
        $GLOBALS['helix_test_flushed'] = ($GLOBALS['helix_test_flushed'] ?? 0) + 1;
    }
}

if (!function_exists('sanitize_title')) {
    function sanitize_title(string $title): string
    {
        $title = preg_replace('/[^a-z0-9_-]/', '-', strtolower(strip_tags($title)));

        return trim(preg_replace('/-+/', '-', $title), '-');
    }
}
