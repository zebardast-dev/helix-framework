<?php

namespace Helix\Tests;

use Helix\Foundation\Application;
use Helix\Framework;
use Helix\View\ComponentDiscovery;
use Illuminate\Container\Container;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\Factory;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * Framework::bootBlade() wires Illuminate's view stack by hand rather than
 * through a service provider, which makes it the part most exposed to an
 * Illuminate upgrade. None of it touches WordPress, so it can be booted here.
 */
class BladeBootTest extends TestCase
{
    private string $base;

    protected function setUp(): void
    {
        $this->base = sys_get_temp_dir() . '/helix-blade-' . uniqid();

        mkdir($this->base . '/resources/views/nested', 0777, true);
        mkdir($this->base . '/resources/views/components/layout', 0777, true);

        $this->writeView('hello.blade.php', 'Hello {{ $name }}');
        $this->writeView('escaping.blade.php', '{{ $raw }}|{!! $raw !!}');
        // Blade only compiles a directive when it is not preceded by a word
        // character, hence the line breaks.
        $this->writeView('directives.blade.php', implode("\n", [
            '@if($on)',
            'on',
            '@endif',
            '@foreach($xs as $x)',
            '{{ $x }}',
            '@endforeach',
        ]));
        $this->writeView('nested/deep.blade.php', 'deep');
        $this->writeView('plain.php', 'plain php');
        $this->writeView('components/alert.blade.php', '<div class="alert-{{ $type }}">{{ $slot }}</div>');
        $this->writeView('components/layout/panel.blade.php', '<section>{{ $slot }}</section>');
    }

    protected function tearDown(): void
    {
        Container::setInstance(null);
        $this->deleteTree($this->base);
    }

    public function test_it_binds_the_view_stack_into_the_container(): void
    {
        $app = $this->boot();

        $this->assertInstanceOf(Factory::class, $app->make('view'));
        $this->assertInstanceOf(BladeCompiler::class, $app->make('blade.compiler'));
        $this->assertInstanceOf(BladeCompiler::class, $app->make(BladeCompiler::class));
        $this->assertSame($app->make('view'), $app->make(\Illuminate\Contracts\View\Factory::class));
    }

    public function test_it_renders_a_blade_view_through_the_helper(): void
    {
        $this->boot();

        $this->assertSame('Hello World', view('hello', ['name' => 'World'])->render());
    }

    public function test_it_resolves_dot_notation_for_nested_views(): void
    {
        $this->boot();

        $this->assertTrue(view()->exists('nested.deep'));
        $this->assertSame('deep', view('nested.deep')->render());
    }

    public function test_it_reports_a_missing_view_as_absent(): void
    {
        $this->boot();

        $this->assertFalse(view()->exists('does.not.exist'));
    }

    public function test_it_keeps_blade_escaping_semantics(): void
    {
        $this->boot();

        $output = view('escaping', ['raw' => '<script>x</script>'])->render();

        $this->assertSame('&lt;script&gt;x&lt;/script&gt;|<script>x</script>', $output);
    }

    public function test_it_compiles_control_directives(): void
    {
        $this->boot();

        $output = view('directives', ['on' => true, 'xs' => [1, 2, 3]])->render();

        $this->assertSame('on123', preg_replace('/\s+/', '', $output));
        $this->assertSame('123', preg_replace('/\s+/', '', view('directives', ['on' => false, 'xs' => [1, 2, 3]])->render()));
    }

    public function test_it_registers_the_plain_php_engine(): void
    {
        $this->boot();

        $this->assertSame('plain php', view('plain')->render());
    }

    public function test_it_writes_compiled_templates_to_the_cache(): void
    {
        $this->boot();

        view('hello', ['name' => 'x'])->render();

        $this->assertNotEmpty(glob($this->base . '/storage/cache/views/*.php'));
    }

    public function test_it_denies_web_access_to_the_cache_directory(): void
    {
        $this->boot();

        $cache = $this->base . '/storage/cache';

        $this->assertFileExists($cache . '/.htaccess');
        $this->assertFileExists($cache . '/index.php');
        $this->assertStringContainsString('denied', file_get_contents($cache . '/.htaccess'));
    }

    public function test_it_renders_discovered_components(): void
    {
        $app = $this->boot();

        $app->instance('helix.components_path', dirname(__DIR__) . '/tests/Fixtures/Components');
        $app->instance('helix.components_namespace', 'Helix\\Tests\\Fixtures\\Components\\');

        ComponentDiscovery::clearCache();
        ComponentDiscovery::register();

        $this->writeView('uses-component.blade.php', '<x-alert type="warn">careful</x-alert>');

        $this->assertSame(
            '<div class="alert-warn">careful</div>',
            trim(view('uses-component')->render())
        );
    }

    public function test_it_renders_a_nested_component_through_its_dotted_alias(): void
    {
        $app = $this->boot();

        $app->instance('helix.components_path', dirname(__DIR__) . '/tests/Fixtures/Components');
        $app->instance('helix.components_namespace', 'Helix\\Tests\\Fixtures\\Components\\');

        ComponentDiscovery::clearCache();
        ComponentDiscovery::register();

        $this->writeView('uses-nested.blade.php', '<x-layout.panel>body</x-layout.panel>');

        $this->assertSame('<section>body</section>', trim(view('uses-nested')->render()));
    }

    /**
     * Illuminate supports components whose render() returns a raw template
     * string, but that path resolves "config" out of the container for
     * view.compiled, and bootBlade() binds no such service. make:component
     * generates a view-returning component, so this only bites people who
     * write an inline one by hand. Pinned so the behaviour is deliberate.
     */
    public function test_inline_string_components_are_not_supported(): void
    {
        $app = $this->boot();

        $app->instance('helix.components_path', dirname(__DIR__) . '/tests/Fixtures/Components');
        $app->instance('helix.components_namespace', 'Helix\\Tests\\Fixtures\\Components\\');

        ComponentDiscovery::clearCache();
        ComponentDiscovery::register();

        $this->writeView('uses-inline.blade.php', '<x-inline/>');

        $this->expectException(\Throwable::class);

        view('uses-inline')->render();
    }

    private function boot(): Application
    {
        $app = new Application($this->base);

        $app->instance('app', $app);
        $app->instance(Container::class, $app);
        Container::setInstance($app);

        $app->instance('helix.views_path', $this->base . '/resources/views');
        $app->instance('helix.cache_path', $this->base . '/storage/cache');

        (new ReflectionMethod(Framework::class, 'bootBlade'))->invoke(null, $app);

        return $app;
    }

    private function writeView(string $relative, string $contents): void
    {
        file_put_contents($this->base . '/resources/views/' . $relative, $contents);
    }

    private function deleteTree(string $path): void
    {
        if (!is_dir($path)) {
            return;
        }

        foreach (scandir($path) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $full = $path . '/' . $entry;
            is_dir($full) ? $this->deleteTree($full) : @unlink($full);
        }

        @rmdir($path);
    }
}
