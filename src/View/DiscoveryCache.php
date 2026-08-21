<?php

namespace Helix\View;

use Illuminate\Filesystem\Filesystem;

/**
 * Reads and writes the generated component/composer maps. Writes go through a
 * temp file so a concurrent request can never require a half-written script.
 */
class DiscoveryCache
{
    public static function read(string $path): ?array
    {
        if (!is_file($path)) {
            return null;
        }

        $data = require $path;

        return is_array($data) ? $data : null;
    }

    public static function write(string $path, array $map): void
    {
        (new Filesystem())->ensureDirectoryExists(dirname($path));

        $temp     = $path . '.' . uniqid('', true) . '.tmp';
        $contents = '<?php return ' . var_export($map, true) . ';' . PHP_EOL;

        if (@file_put_contents($temp, $contents, LOCK_EX) === false) {
            return;
        }

        if (@rename($temp, $path)) {
            static::invalidate($path);
            return;
        }

        @unlink($temp);
    }

    public static function forget(string $path): void
    {
        if (is_file($path)) {
            @unlink($path);
            static::invalidate($path);
        }
    }

    protected static function invalidate(string $path): void
    {
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($path, true);
        }
    }
}
