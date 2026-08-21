<?php

namespace Helix\Tests\View;

use Helix\View\ComponentDiscovery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class ComponentDiscoveryTest extends TestCase
{
    private const BASE = 'D:/theme/app/View/Components';

    public static function pathnames(): array
    {
        $bs = chr(92);

        return [
            'flat, forward slashes'      => [self::BASE . '/Hero.php',            'hero',           'Hero'],
            'flat, back slashes'         => [self::BASE . $bs . 'Hero.php',       'hero',           'Hero'],
            'nested, forward slashes'    => [self::BASE . '/Nav/Menu.php',        'nav.menu',       'Nav' . $bs . 'Menu'],
            'nested, back slashes'       => [self::BASE . $bs . 'Nav' . $bs . 'Menu.php', 'nav.menu', 'Nav' . $bs . 'Menu'],
            'studly caps become kebab'   => [self::BASE . $bs . 'Ui' . $bs . 'CardHeader.php', 'ui.card-header', 'Ui' . $bs . 'CardHeader'],
        ];
    }

    #[DataProvider('pathnames')]
    public function test_it_builds_the_same_alias_for_either_separator(string $pathname, string $alias): void
    {
        $relative = $this->call('relativePath', self::BASE, $pathname);

        $this->assertSame($alias, $this->call('generateAlias', $relative));
    }

    #[DataProvider('pathnames')]
    public function test_it_builds_the_class_suffix_from_the_relative_path(string $pathname, string $alias, string $suffix): void
    {
        $relative = $this->call('relativePath', self::BASE, $pathname);

        $this->assertSame($suffix, str_replace(['/', '.php'], [chr(92), ''], $relative));
    }

    public function test_it_falls_back_to_the_basename_outside_the_base_path(): void
    {
        $this->assertSame('Stray.php', $this->call('relativePath', self::BASE, '/elsewhere/Stray.php'));
    }

    public function test_it_tolerates_a_trailing_separator_on_the_base_path(): void
    {
        $this->assertSame('Hero.php', $this->call('relativePath', self::BASE . '/', self::BASE . '/Hero.php'));
    }

    private function call(string $method, mixed ...$args): mixed
    {
        return (new ReflectionMethod(ComponentDiscovery::class, $method))->invoke(null, ...$args);
    }
}
