<?php

namespace Helix\View;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class ComposerDiscovery
{
    protected string $path;
    protected string $namespace;

    public function __construct(?string $path = null, ?string $namespace = null)
    {
        $this->path      = $path      ?? app('helix.composers_path');
        $this->namespace = $namespace ?? app('helix.composers_namespace');
    }

    public function register(): void
    {
        foreach ($this->loadCache() as $views => $class) {

            if (!class_exists($class)) {
                continue;
            }

            ComposerManager::composer(explode(',', $views), $class);
        }
    }

    protected function loadCache(): array
    {
        $cached = DiscoveryCache::read($this->cachePath());

        if ($cached !== null) {
            return $cached;
        }

        $map = $this->discover();
        $this->writeCache($map);

        return $map;
    }

    protected function discover(): array
    {
        if (!is_dir($this->path)) {
            return [];
        }

        $map      = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->path)
        );

        foreach ($iterator as $file) {

            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $relative = $this->relativePath($this->path, $file->getPathname());
            $class    = $this->namespace . str_replace(['/', '.php'], ['\\', ''], $relative);

            if (!class_exists($class)) {
                continue;
            }

            $instance = app($class);

            if (!method_exists($instance, 'views')) {
                continue;
            }

            $views = (array) $instance->views();

            if (empty($views)) {
                continue;
            }

            $map[implode(',', $views)] = $class;
        }

        return $map;
    }

    protected function relativePath(string $base, string $file): string
    {
        $base = rtrim(str_replace('\\', '/', $base), '/') . '/';
        $file = str_replace('\\', '/', $file);

        return str_starts_with($file, $base) ? substr($file, strlen($base)) : basename($file);
    }

    protected function writeCache(array $map): void
    {
        DiscoveryCache::write($this->cachePath(), $map);
    }

    protected function cachePath(): string
    {
        return app('helix.cache_path') . '/composers.php';
    }
}
