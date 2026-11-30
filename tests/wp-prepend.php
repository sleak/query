<?php

$wordpressTests = getenv('WP_TESTS_DIR');

if (! is_string($wordpressTests) || ! is_file($wordpressTests.'/includes/functions.php')) {
    return;
}

if (! defined('WP_TESTS_PHPUNIT_POLYFILLS_PATH')) {
    define('WP_TESTS_PHPUNIT_POLYFILLS_PATH', dirname(__DIR__).'/vendor/yoast/phpunit-polyfills');
}

require dirname(__DIR__).'/vendor/sebastian/version/src/Version.php';
require dirname(__DIR__).'/vendor/phpunit/phpunit/src/Runner/Version.php';

require $wordpressTests.'/includes/functions.php';
require $wordpressTests.'/includes/bootstrap.php';
