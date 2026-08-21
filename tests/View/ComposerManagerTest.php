<?php

namespace Helix\Tests\View;

use Helix\View\ComposerManager;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use stdClass;

class ComposerManagerTest extends TestCase
{
    protected function setUp(): void
    {
        ComposerManager::clear();
    }

    protected function tearDown(): void
    {
        ComposerManager::clear();
    }

    public function test_it_runs_a_composer_registered_for_an_exact_view(): void
    {
        ComposerManager::composer('single.post', $this->composer(['title' => 'Hello']));

        $this->assertSame(['title' => 'Hello'], ComposerManager::run('single.post'));
        $this->assertSame([], ComposerManager::run('single.page'));
    }

    public function test_it_matches_wildcards(): void
    {
        ComposerManager::composer('single.*', $this->composer(['matched' => true]));

        $this->assertSame(['matched' => true], ComposerManager::run('single.post'));
        $this->assertSame(['matched' => true], ComposerManager::run('single.product'));
        $this->assertSame([], ComposerManager::run('archive.post'));
    }

    public function test_a_bare_wildcard_matches_every_view(): void
    {
        ComposerManager::composer('*', $this->composer(['global' => true]));

        $this->assertSame(['global' => true], ComposerManager::run('anything.at.all'));
    }

    public function test_it_treats_dots_literally(): void
    {
        ComposerManager::composer('single.post', $this->composer(['x' => 1]));

        $this->assertSame([], ComposerManager::run('singleXpost'));
    }

    public function test_later_composers_merge_over_earlier_data(): void
    {
        ComposerManager::composer('*', $this->composer(['a' => 1, 'b' => 1]));
        ComposerManager::composer('index', $this->composer(['b' => 2]));

        $this->assertSame(['a' => 1, 'b' => 2], ComposerManager::run('index'));
    }

    public function test_it_registers_an_array_of_views(): void
    {
        ComposerManager::composer(['index', 'archive'], $this->composer(['x' => 1]));

        $this->assertSame(['x' => 1], ComposerManager::run('index'));
        $this->assertSame(['x' => 1], ComposerManager::run('archive'));
    }

    public function test_it_skips_blank_view_names(): void
    {
        ComposerManager::composer(['', '   '], $this->composer(['x' => 1]));

        $this->assertSame([], ComposerManager::run('index'));
    }

    public function test_a_throwing_composer_does_not_break_the_chain(): void
    {
        ComposerManager::composer('index', new class {
            public function compose(string $view, array $data = []): array
            {
                throw new RuntimeException('boom');
            }
        });

        ComposerManager::composer('index', $this->composer(['survived' => true]));

        $this->assertSame(['survived' => true], ComposerManager::run('index'));
    }

    public function test_it_ignores_a_composer_without_a_compose_method(): void
    {
        ComposerManager::composer('index', new stdClass());

        $this->assertSame(['keep' => 1], ComposerManager::run('index', ['keep' => 1]));
    }

    private function composer(array $result): object
    {
        return new class ($result) {
            public function __construct(private array $result) {}

            public function compose(string $view, array $data = []): array
            {
                return $this->result;
            }
        };
    }
}
