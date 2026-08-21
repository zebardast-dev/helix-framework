<?php

namespace Helix\Tests\Foundation;

use Helix\Foundation\Application;
use Helix\Foundation\PathResolver;
use PHPUnit\Framework\TestCase;

class PathResolverTest extends TestCase
{
    public function test_it_resolves_the_conventional_directories(): void
    {
        $paths = new PathResolver('/srv/theme');

        $this->assertSame('/srv/theme',                     $paths->base());
        $this->assertSame('/srv/theme/app',                 $paths->app());
        $this->assertSame('/srv/theme/config',              $paths->config());
        $this->assertSame('/srv/theme/resources',           $paths->resources());
        $this->assertSame('/srv/theme/resources/views',     $paths->views());
        $this->assertSame('/srv/theme/storage',             $paths->storage());
        $this->assertSame('/srv/theme/storage/cache',       $paths->cache());
        $this->assertSame('/srv/theme/storage/cache/views', $paths->viewCache());
        $this->assertSame('/srv/theme/public',              $paths->public());
    }

    public function test_it_appends_a_relative_segment(): void
    {
        $paths = new PathResolver('/srv/theme');

        $this->assertSame('/srv/theme/app/View/Components', $paths->app('View/Components'));
        $this->assertSame('/srv/theme/config/app.php',      $paths->config('app.php'));
    }

    public function test_it_does_not_double_up_separators(): void
    {
        $paths = new PathResolver('/srv/theme');

        $this->assertSame('/srv/theme/app/View', $paths->app('/View'));
    }

    public function test_the_application_trims_a_trailing_separator(): void
    {
        foreach (['/srv/theme/', '/srv/theme' . chr(92)] as $given) {
            $app = new Application($given);

            $this->assertSame('/srv/theme', $app->basePath());
            $this->assertSame('/srv/theme/.env', $app->basePath('.env'));
        }
    }

    public function test_the_application_exposes_a_configurable_namespace(): void
    {
        $app = new Application('/srv/theme');

        $this->assertSame('App' . chr(92), $app->getNamespace());

        $app->setNamespace('Theme' . chr(92));

        $this->assertSame('Theme' . chr(92), $app->getNamespace());
    }
}
