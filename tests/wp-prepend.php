<?php

$wordpressTests = getenv('WP_TESTS_DIR');

if (! is_string($wordpressTests) || ! is_file($wordpressTests.'/includes/functions.php')) {
    return;
}

$vendor = dirname(__DIR__).'/vendor';
$files = require $vendor.'/composer/autoload_files.php';

foreach ($files as $identifier => $file) {
    if (str_ends_with($file, '/Illuminate/Foundation/helpers.php')) {
        $GLOBALS['__composer_autoload_files'][$identifier] = true;
    }
}

require $vendor.'/autoload.php';

if (! defined('WP_TESTS_PHPUNIT_POLYFILLS_PATH')) {
    define('WP_TESTS_PHPUNIT_POLYFILLS_PATH', $vendor.'/yoast/phpunit-polyfills');
}

require $wordpressTests.'/includes/functions.php';
require $wordpressTests.'/includes/bootstrap.php';
