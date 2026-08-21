<?php

namespace Helix\Tests\Config;

use Helix\Config\EnvLoader;
use PHPUnit\Framework\TestCase;

class EnvLoaderTest extends TestCase
{
    private string $file;

    /** @var string[] */
    private array $keys = [
        'HELIX_PLAIN', 'HELIX_DQUOTED', 'HELIX_SQUOTED', 'HELIX_COMMENTED',
        'HELIX_HASHVALUE', 'HELIX_EMPTY', 'HELIX_EQUALS', 'HELIX_SPACED',
        'HELIX_PRESET', 'HELIX_SECRET',
    ];

    protected function setUp(): void
    {
        $this->file = sys_get_temp_dir() . '/helix-env-' . uniqid();
        $this->forget();
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
        $this->forget();
    }

    public function test_it_parses_values_and_strips_quotes_and_comments(): void
    {
        $this->writeEnv([
            '# a comment line',
            '',
            'HELIX_PLAIN=plain',
            'HELIX_DQUOTED="double quoted"',
            "HELIX_SQUOTED='single quoted'",
            'HELIX_COMMENTED=value # trailing comment',
            'HELIX_HASHVALUE="keeps # inside quotes"',
            'HELIX_EMPTY=',
            'HELIX_EQUALS=a=b=c',
            'HELIX_SPACED  =  spaced  ',
            'NOT_A_PAIR',
        ]);

        EnvLoader::load($this->file);

        $this->assertSame('plain', $_ENV['HELIX_PLAIN']);
        $this->assertSame('double quoted', $_ENV['HELIX_DQUOTED']);
        $this->assertSame('single quoted', $_ENV['HELIX_SQUOTED']);
        $this->assertSame('value', $_ENV['HELIX_COMMENTED']);
        $this->assertSame('keeps # inside quotes', $_ENV['HELIX_HASHVALUE']);
        $this->assertSame('', $_ENV['HELIX_EMPTY']);
        $this->assertSame('a=b=c', $_ENV['HELIX_EQUALS']);
        $this->assertSame('spaced', $_ENV['HELIX_SPACED']);
        $this->assertArrayNotHasKey('NOT_A_PAIR', $_ENV);
    }

    public function test_it_never_writes_into_the_server_superglobal(): void
    {
        $this->writeEnv(['HELIX_SECRET=hunter2']);

        EnvLoader::load($this->file);

        $this->assertSame('hunter2', $_ENV['HELIX_SECRET']);
        $this->assertArrayNotHasKey('HELIX_SECRET', $_SERVER);
    }

    public function test_existing_environment_variables_win(): void
    {
        putenv('HELIX_PRESET=from-server');
        $this->writeEnv(['HELIX_PRESET=from-file']);

        EnvLoader::load($this->file);

        $this->assertSame('from-server', getenv('HELIX_PRESET'));
        $this->assertArrayNotHasKey('HELIX_PRESET', $_ENV);
    }

    public function test_it_is_a_no_op_for_a_missing_file(): void
    {
        EnvLoader::load($this->file . '-absent');

        $this->assertArrayNotHasKey('HELIX_PLAIN', $_ENV);
    }

    /** @param string[] $lines */
    private function writeEnv(array $lines): void
    {
        file_put_contents($this->file, implode("\n", $lines) . "\n");
    }

    private function forget(): void
    {
        foreach ($this->keys as $key) {
            putenv($key);
            unset($_ENV[$key], $_SERVER[$key]);
        }
    }
}
