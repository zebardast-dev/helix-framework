<?php

namespace Helix\Tests\Fixtures\Services;

class RecordingService
{
    public static int $booted = 0;

    public function __construct()
    {
        static::$booted++;
    }

    public static function reset(): void
    {
        static::$booted = 0;
    }
}
