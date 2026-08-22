<?php

namespace Helix\Tests;

use Helix\Config\Config;
use Helix\Foundation\Application;
use Helix\Framework;
use Helix\Tests\Fixtures\Services\RecordingService;
use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use ReflectionProperty;

/**
 * config/app.php names classes as strings. Removing a framework class that a
 * theme still lists there used to abort the boot with an uncaught
 * BindingResolutionException, which takes the whole site down on every
 * request — that is exactly what happened between 1.0.x and 1.2.0 for the
 * starter, whose services list still named two classes 1.1.0 deleted.
 */
class BootServicesTest extends TestCase
{
    private const GONE = 'Helix\Theme\ThisClassWasRemoved';

    protected function setUp(): void
    {
        (new ReflectionProperty(Config::class, 'items'))->setValue(null, []);
        RecordingService::reset();
        helix_test_reset_hooks();
    }

    protected function tearDown(): void
    {
        Container::setInstance(null);
        helix_test_reset_hooks();
        (new ReflectionProperty(Config::class, 'items'))->setValue(null, []);
    }

    public function test_a_missing_service_does_not_abort_the_boot(): void
    {
        Config::set('app.services', [self::GONE, RecordingService::class]);

        $this->boot();

        $this->assertSame(1, RecordingService::$booted);
    }

    public function test_a_missing_service_listed_last_still_boots_the_others(): void
    {
        Config::set('app.services', [RecordingService::class, self::GONE]);

        $this->boot();

        $this->assertSame(1, RecordingService::$booted);
    }

    public function test_a_missing_provider_does_not_abort_after_setup_theme(): void
    {
        Config::set('app.providers', [self::GONE]);

        $this->boot();

        $this->assertSame(1, helix_test_fire('after_setup_theme'));
    }

    public function test_a_missing_post_type_does_not_abort_init(): void
    {
        Config::set('app.post_types', [self::GONE]);

        $this->boot();

        $this->assertSame(1, helix_test_fire('init'));
        $this->assertSame(1, $GLOBALS['helix_test_flushed']);
    }

    public function test_rewrite_rules_are_flushed_only_when_the_post_type_list_changes(): void
    {
        Config::set('app.post_types', [self::GONE]);

        $this->boot();
        helix_test_fire('init');
        helix_test_fire('init');

        $this->assertSame(1, $GLOBALS['helix_test_flushed']);
    }

    public function test_a_missing_theme_switch_handler_is_not_hooked(): void
    {
        Config::set('app.on_switch_theme', self::GONE);

        $this->boot();

        $this->assertSame(0, helix_test_fire('after_switch_theme'));
    }

    public function test_a_present_theme_switch_handler_is_hooked(): void
    {
        Config::set('app.on_switch_theme', RecordingService::class);

        $this->boot();

        $this->assertArrayHasKey('after_switch_theme', $GLOBALS['helix_test_hooks']);
    }

    public function test_non_string_entries_are_ignored(): void
    {
        Config::set('app.services', [null, 42, [], RecordingService::class]);

        $this->boot();

        $this->assertSame(1, RecordingService::$booted);
    }

    public function test_an_empty_configuration_boots_cleanly(): void
    {
        $this->boot();

        $this->assertSame(0, RecordingService::$booted);
    }

    private function boot(): void
    {
        $app = new Application(sys_get_temp_dir() . '/helix-boot');
        $app->instance('app', $app);
        Container::setInstance($app);

        (new ReflectionMethod(Framework::class, 'bootServices'))->invoke(null, $app);
    }
}
