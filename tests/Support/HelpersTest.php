<?php

namespace Helix\Tests\Support;

use Illuminate\Container\Container;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HelpersTest extends TestCase
{
    private static string $themeDir;

    public static function setUpBeforeClass(): void
    {
        self::$themeDir = sys_get_temp_dir() . '/helix-theme-' . uniqid();

        mkdir(self::$themeDir . '/assets/svg/brand', 0777, true);
        file_put_contents(self::$themeDir . '/assets/svg/logo.svg', '<svg>logo</svg>');
        file_put_contents(self::$themeDir . '/assets/svg/brand/mark.svg', '<svg>mark</svg>');
        file_put_contents(self::$themeDir . '/secret.svg', '<svg>secret</svg>');

        if (!defined('THEME_DIR')) {
            define('THEME_DIR', self::$themeDir);
        }
    }

    public static function tearDownAfterClass(): void
    {
        foreach (['/assets/svg/brand/mark.svg', '/assets/svg/logo.svg', '/secret.svg'] as $file) {
            @unlink(self::$themeDir . $file);
        }

        foreach (['/assets/svg/brand', '/assets/svg', '/assets', ''] as $dir) {
            @rmdir(self::$themeDir . $dir);
        }
    }

    protected function setUp(): void
    {
        // svg() prefers a container basePath when one is bound; the plain
        // container has no basePath() so the THEME_DIR branch is exercised.
        Container::setInstance(new Container());
    }

    protected function tearDown(): void
    {
        Container::setInstance(null);
    }

    public function test_it_reads_an_icon_from_the_assets_directory(): void
    {
        $this->assertSame('<svg>logo</svg>', svg('logo'));
        $this->assertSame('<svg>mark</svg>', svg('brand/mark'));
    }

    public static function traversalAttempts(): array
    {
        return [
            'parent segments'      => ['../secret'],
            'deep parent segments' => ['../../../../secret'],
            'back slash segments'  => [chr(92) . '..' . chr(92) . 'secret'],
            'mixed separators'     => ['brand/../../secret'],
            'encoded dots'         => ['..%2f..%2fsecret'],
            'null byte'            => ["logo\0.png"],
        ];
    }

    #[DataProvider('traversalAttempts')]
    public function test_it_never_escapes_the_assets_directory(string $name): void
    {
        $this->assertStringNotContainsString('secret', svg($name));
    }

    public function test_it_returns_an_empty_string_for_an_unusable_name(): void
    {
        foreach (['', '...', '///', '..'] as $name) {
            $this->assertSame('', svg($name));
        }
    }

    public function test_it_returns_an_empty_string_for_a_missing_icon(): void
    {
        $this->assertSame('', svg('does-not-exist'));
    }

    public function test_theme_option_falls_back_to_the_default(): void
    {
        $this->assertSame('fallback', theme_option('missing', 'fallback'));
        $this->assertSame([], theme_option());
    }

    public function test_config_delegates_to_the_config_store(): void
    {
        \Helix\Config\Config::set('helix_helpers.probe', 'value');

        $this->assertSame('value', config('helix_helpers.probe'));
        $this->assertSame('fallback', config('helix_helpers.absent', 'fallback'));
        $this->assertArrayHasKey('helix_helpers', config());
    }

    /**
     * illuminate/support declares env() in its own "files" autoload entry,
     * which loads before this package's, so the shadowing helper is the one
     * that actually runs. It resolves through PhpOption, which only reaches
     * the autoloader via vlucas/phpdotenv.
     */
    public function test_env_resolves_without_a_missing_class(): void
    {
        $_ENV['HELIX_HELPER_PROBE'] = 'probe-value';

        $this->assertSame('probe-value', env('HELIX_HELPER_PROBE'));
        $this->assertSame('fallback', env('HELIX_HELPER_ABSENT', 'fallback'));

        unset($_ENV['HELIX_HELPER_PROBE']);
    }

    public function test_env_reads_values_left_by_the_env_loader(): void
    {
        $file = sys_get_temp_dir() . '/helix-env-helper-' . uniqid();
        file_put_contents($file, "HELIX_HELPER_LOADED=from-file\n");

        \Helix\Config\EnvLoader::load($file);

        $this->assertSame('from-file', env('HELIX_HELPER_LOADED'));

        @unlink($file);
        putenv('HELIX_HELPER_LOADED');
        unset($_ENV['HELIX_HELPER_LOADED']);
    }
}
