<?php

namespace Helix\Tests\Config;

use Helix\Config\Config;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

class ConfigTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        (new ReflectionProperty(Config::class, 'items'))->setValue(null, []);

        $this->dir = sys_get_temp_dir() . '/helix-config-' . uniqid();
        mkdir($this->dir, 0777, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*') ?: [] as $file) {
            @unlink($file);
        }

        @rmdir($this->dir);
    }

    public function test_it_loads_every_php_file_in_the_directory(): void
    {
        $this->writeConfig('app', "<?php return ['name' => 'Helix', 'paths' => ['views' => '/v']];");
        $this->writeConfig('cache', "<?php return ['expire' => 60];");

        Config::load($this->dir);

        $this->assertSame('Helix', Config::get('app.name'));
        $this->assertSame('/v', Config::get('app.paths.views'));
        $this->assertSame(60, Config::get('cache.expire'));
    }

    public function test_it_ignores_files_that_do_not_return_an_array(): void
    {
        $this->writeConfig('broken', '<?php return 42;');

        Config::load($this->dir);

        $this->assertSame([], Config::all());
    }

    public function test_it_is_a_no_op_for_a_missing_directory(): void
    {
        Config::load($this->dir . '/absent');

        $this->assertSame([], Config::all());
    }

    public function test_it_returns_the_default_for_an_unknown_key(): void
    {
        $this->writeConfig('app', "<?php return ['name' => 'Helix'];");
        Config::load($this->dir);

        $this->assertSame('fallback', Config::get('app.missing', 'fallback'));
        $this->assertSame('fallback', Config::get('app.name.deeper', 'fallback'));
        $this->assertNull(Config::get('nope.at.all'));
    }

    public function test_it_sets_nested_keys(): void
    {
        Config::set('app.modules.woocommerce.enabled', true);

        $this->assertTrue(Config::get('app.modules.woocommerce.enabled'));
        $this->assertSame(['enabled' => true], Config::get('app.modules.woocommerce'));
    }

    public function test_it_overwrites_a_scalar_when_setting_a_deeper_key(): void
    {
        Config::set('app.name', 'Helix');
        Config::set('app.name.first', 'H');

        $this->assertSame(['first' => 'H'], Config::get('app.name'));
    }

    public function test_has_distinguishes_a_null_value_from_a_missing_key(): void
    {
        Config::set('app.nullable', null);

        $this->assertTrue(Config::has('app.nullable'));
        $this->assertFalse(Config::has('app.absent'));
    }

    public function test_it_casts_env_keywords(): void
    {
        $cases = [
            'true'    => true,
            '(true)'  => true,
            'false'   => false,
            '(false)' => false,
            'null'    => null,
            'empty'   => '',
            'Helix'   => 'Helix',
        ];

        foreach ($cases as $raw => $expected) {
            $_ENV['HELIX_CAST'] = $raw;

            $this->assertSame($expected, Config::env('HELIX_CAST'), 'raw value: ' . $raw);
        }

        unset($_ENV['HELIX_CAST']);
    }

    public function test_env_returns_the_default_when_unset(): void
    {
        unset($_ENV['HELIX_ABSENT']);

        $this->assertSame('fallback', Config::env('HELIX_ABSENT', 'fallback'));
    }

    private function writeConfig(string $name, string $contents): void
    {
        file_put_contents($this->dir . '/' . $name . '.php', $contents);
    }
}
