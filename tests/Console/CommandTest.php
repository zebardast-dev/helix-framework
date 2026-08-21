<?php

namespace Helix\Tests\Console;

use Helix\Console\Command;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CommandTest extends TestCase
{
    public static function rejectedNames(): array
    {
        return [
            'empty'              => [''],
            'null'               => [null],
            'not a string'       => [42],
            'parent traversal'   => ['../../evil'],
            'absolute path'      => ['/etc/passwd'],
            'back slash'         => ['Nav' . chr(92) . 'Menu'],
            'forward slash'      => ['Nav/Menu'],
            'leading digit'      => ['1Hero'],
            'hyphen'             => ['my-component'],
            'underscore'         => ['my_component'],
            'space'              => ['My Component'],
            'quote injection'    => ['X"; system($_GET[0]); //'],
            'dot'                => ['Hero.php'],
        ];
    }

    #[DataProvider('rejectedNames')]
    public function test_it_rejects_names_that_are_not_bare_identifiers(mixed $name): void
    {
        $this->assertNull($this->command()->name($name));
    }

    public function test_it_accepts_bare_identifiers(): void
    {
        foreach (['Hero', 'hero', 'CardHeader', 'H2', 'a'] as $name) {
            $this->assertSame($name, $this->command()->name($name));
        }
    }

    public function test_it_separates_arguments_from_options(): void
    {
        $command = $this->command(['helix', 'make:handler', 'Pdf', 'application/pdf', '--force', '--driver=gd']);

        $this->assertSame('Pdf', $command->argument(0));
        $this->assertSame('application/pdf', $command->argument(1));
        $this->assertNull($command->argument(2));
        $this->assertTrue($command->opt('force'));
        $this->assertSame('gd', $command->opt('driver'));
        $this->assertSame('fallback', $command->opt('missing', 'fallback'));
    }

    public function test_it_converts_studly_names(): void
    {
        $command = $this->command();

        $this->assertSame('card-header', $command->kebab('CardHeader'));
        $this->assertSame('hero', $command->kebab('Hero'));
        $this->assertSame('card_header', $command->snake('CardHeader'));
        $this->assertSame('hero', $command->snake('Hero'));
    }

    private function command(array $argv = ['helix', 'noop']): object
    {
        return new class ($argv) extends Command {
            public function handle(): int
            {
                return 0;
            }

            public function name(mixed $value): ?string
            {
                return $this->validName($value);
            }

            public function argument(int $index, mixed $default = null): mixed
            {
                return $this->arg($index, $default);
            }

            public function opt(string $key, mixed $default = null): mixed
            {
                return $this->option($key, $default);
            }

            public function kebab(string $value): string
            {
                return $this->toKebab($value);
            }

            public function snake(string $value): string
            {
                return $this->toSnake($value);
            }
        };
    }
}
