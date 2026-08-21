<?php

namespace Helix\View;

use Illuminate\View\Compilers\BladeCompiler;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class ComponentDiscovery
{
    public static function register(): void
    {
        $blade      = app(BladeCompiler::class);
        $components = static::loadComponents();

        foreach ($components as $alias => $class) {
            if (class_exists($class)) {
                $blade->component($alias, $class);
            }
        }
    }

    protected static function loadComponents(): array
    {
        $cached = DiscoveryCache::read(static::cachePath());

        if ($cached !== null) {
            return $cached;
        }

        $components = static::discover();
        static::writeCache($components);

        return $components;
    }

    protected static function discover(): array
    {
        $path      = app('helix.components_path');
        $namespace = app('helix.components_namespace');
        $components = [];

        if (!is_dir($path)) {
            return $components;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path)
        );

        foreach ($iterator as $file) {

            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $relative = static::relativePath($path, $file->getPathname());
            $class    = $namespace . str_replace(['/', '.php'], ['\\', ''], $relative);
            $alias    = static::generateAlias($relative);

            $components[$alias] = $class;
        }

        return $components;
    }

    /**
     * SplFileInfo joins with DIRECTORY_SEPARATOR while the configured paths use
     * forward slashes, so both sides are normalised before comparing.
     */
    protected static function relativePath(string $base, string $file): string
    {
        $base = rtrim(str_replace('\\', '/', $base), '/') . '/';
        $file = str_replace('\\', '/', $file);

        return str_starts_with($file, $base) ? substr($file, strlen($base)) : basename($file);
    }

    protected static function writeCache(array $components): void
    {
        DiscoveryCache::write(static::cachePath(), $components);
    }

    protected static function cachePath(): string
    {
        return app('helix.cache_path') . '/components.php';
    }

    protected static function generateAlias(string $path): string
    {
        $name     = str_replace('.php', '', $path);
        $name     = str_replace('/', '.', $name);
        $segments = explode('.', $name);

        $segments = array_map(
            fn($s) => strtolower(preg_replace('/(?<!^)[A-Z]/', '-$0', $s)),
            $segments
        );

        return implode('.', $segments);
    }

    public static function clearCache(): void
    {
        DiscoveryCache::forget(static::cachePath());
    }
}
