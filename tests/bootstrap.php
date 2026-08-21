<?php

define('ABSPATH', sys_get_temp_dir() . '/helix-tests/');

require __DIR__ . '/stubs.php';
require dirname(__DIR__) . '/vendor/autoload.php';

// composer's "files" autoloader already ran before this bootstrap, at which
// point ABSPATH was still undefined and src/helpers.php returned early.
require dirname(__DIR__) . '/src/helpers.php';
