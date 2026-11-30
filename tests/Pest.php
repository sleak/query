<?php

use Sleak\Query\Tests\TestCase;

uses(TestCase::class)->in('Unit');

$wordpressTests = getenv('WP_TESTS_DIR');

if (is_string($wordpressTests) && is_file($wordpressTests.'/includes/functions.php')) {
    if (! defined('WP_TESTS_PHPUNIT_POLYFILLS_PATH')) {
        define('WP_TESTS_PHPUNIT_POLYFILLS_PATH', dirname(__DIR__).'/vendor/yoast/phpunit-polyfills');
    }

    require $wordpressTests.'/includes/functions.php';
    require $wordpressTests.'/includes/bootstrap.php';
}
