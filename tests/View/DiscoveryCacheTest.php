<?php

namespace Helix\Tests\View;

use Helix\View\DiscoveryCache;
use PHPUnit\Framework\TestCase;

class DiscoveryCacheTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/helix-cache-' . uniqid();
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*') ?: [] as $file) {
            @unlink($file);
        }

        @rmdir($this->dir);
    }

    public function test_it_round_trips_a_map(): void
    {
        $map  = ['hero' => 'App\View\Components\Hero', 'nav.menu' => 'App\View\Components\Nav\Menu'];
        $path = $this->dir . '/components.php';

        DiscoveryCache::write($path, $map);

        $this->assertSame($map, DiscoveryCache::read($path));
    }

    public function test_it_creates_the_target_directory(): void
    {
        $path = $this->dir . '/nested/composers.php';

        DiscoveryCache::write($path, ['a' => 'B']);

        $this->assertFileExists($path);

        @unlink($path);
        @rmdir(dirname($path));
    }

    public function test_it_returns_null_for_a_missing_file(): void
    {
        $this->assertNull(DiscoveryCache::read($this->dir . '/absent.php'));
    }

    public function test_it_returns_null_when_the_file_does_not_yield_an_array(): void
    {
        mkdir($this->dir, 0777, true);
        $path = $this->dir . '/broken.php';
        file_put_contents($path, '<?php return 1;');

        $this->assertNull(DiscoveryCache::read($path));
    }

    public function test_it_leaves_no_temporary_files_behind(): void
    {
        $path = $this->dir . '/components.php';

        DiscoveryCache::write($path, ['a' => 'B']);

        $this->assertSame([], glob($this->dir . '/*.tmp') ?: []);
    }

    public function test_forget_removes_the_file(): void
    {
        $path = $this->dir . '/components.php';
        DiscoveryCache::write($path, ['a' => 'B']);

        DiscoveryCache::forget($path);

        $this->assertFileDoesNotExist($path);
    }

    public function test_forget_is_a_no_op_when_the_file_is_absent(): void
    {
        DiscoveryCache::forget($this->dir . '/absent.php');

        $this->assertFileDoesNotExist($this->dir . '/absent.php');
    }
}
