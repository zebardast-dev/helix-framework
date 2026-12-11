<?php

use Helix\Query\QueryBuilder;
use Illuminate\Container\Container;

// Autoloaded through composer's "files" entry, so this runs on every request
// that loads the autoloader. Returning leaves the helpers undefined outside
// WordPress; exiting here would kill any CLI or test process instead.
if (!defined('ABSPATH')) {
    return;
}

if (!function_exists('app')) {
    function app($abstract = null)
    {
        $container = Container::getInstance();

        if ($abstract === null) {
            return $container;
        }

        return $container->get($abstract);
    }
}

if (!function_exists('view')) {
    function view($view = null, $data = [], $mergeData = [])
    {
        $factory = app('view');

        if ($view) {
            return $factory->make($view, $data, $mergeData);
        }

        return $factory;
    }
}

if (!function_exists('theme_option')) {
    function theme_option($key = null, $default = null)
    {
        $options = defined('OPTIONS') ? OPTIONS : [];

        if ($key === null) {
            return $options;
        }

        return $options[$key] ?? $default;
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        $container = Container::getInstance();

        // Prefer an explicitly bound URI (set by starter or config)
        if ($container->has('helix.assets_uri')) {
            return $container->make('helix.assets_uri') . '/' . ltrim($path, '/');
        }

        if (defined('HELIX_ASSETS_URI')) {
            return rtrim(HELIX_ASSETS_URI, '/') . '/' . ltrim($path, '/');
        }

        if (defined('ASSETS_URI')) {
            return ASSETS_URI . '/' . ltrim($path, '/');
        }

        return '';
    }
}

if (!function_exists('image_url')) {
    function image_url($image, string $size = 'full'): string
    {
        if (!$image) {
            return defined('NO_IMAGE') ? NO_IMAGE : '';
        }

        if (is_numeric($image)) {
            $img = wp_get_attachment_image_src($image, $size);
            return $img ? $img[0] : '';
        }

        if (is_array($image)) {
            if (isset($image['sizes'][$size])) return $image['sizes'][$size];
            if (isset($image['url']))          return $image['url'];
        }

        if (is_string($image)) {
            return $image;
        }

        return '';
    }
}

if (!function_exists('svg')) {
    function svg(string $name): string
    {
        // Dots are stripped entirely, so no traversal sequence can survive.
        $name = preg_replace('#[^A-Za-z0-9_\-/]#', '', str_replace('\\', '/', $name));
        $name = trim(preg_replace('#/+#', '/', $name), '/');

        if ($name === '') {
            return '';
        }

        $container = Container::getInstance();

        // Use the injected basePath when available (Framework::create() path)
        if (method_exists($container, 'basePath') && $container->basePath()) {
            $file = $container->basePath('assets/svg/' . $name . '.svg');
        } elseif (defined('THEME_DIR')) {
            $file = THEME_DIR . '/assets/svg/' . $name . '.svg';
        } else {
            $file = get_template_directory() . '/assets/svg/' . $name . '.svg';
        }

        return file_exists($file) ? file_get_contents($file) : '';
    }
}

if (!function_exists('elementor_template')) {
    function elementor_template(int $id): void
    {
        if (!$id || !did_action('elementor/loaded')) {
            return;
        }

        echo \Elementor\Plugin::instance()
            ->frontend
            ->get_builder_content_for_display($id);
    }
}

if (!function_exists('dd')) {
    function dd(...$args): void
    {
        echo '<pre>';
        foreach ($args as $arg) {
            var_dump($arg);
        }
        echo '</pre>';
        die();
    }
}

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        return \Helix\Config\Config::env($key, $default);
    }
}

if (!function_exists('config')) {
    function config(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return \Helix\Config\Config::all();
        }
        return \Helix\Config\Config::get($key, $default);
    }
}

if (!function_exists('query')) {
    function query(): QueryBuilder
    {
        return new QueryBuilder();
    }
}

if (!function_exists('repeatedView')) {
    function repeatedView(string $base, string $name, int $times = 1)
    {
        return view($base . '.' . implode('.', array_fill(0, $times, $name)));
    }
}
