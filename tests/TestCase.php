<?php

namespace Sleak\Query\Tests;

use App\PostTypes\Post;
use Orchestra\Testbench\TestCase as Orchestra;
use Sleak\Query\QueryServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            QueryServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('query.cache', false);
        $app['config']->set('query.paths.post_types', __DIR__.'/Fixtures/PostTypes');
        $app['config']->set('query.paths.taxonomies', __DIR__.'/Fixtures/Taxonomies');
        $app['config']->set('query.builtins', [
            'post' => Post::class,
        ]);
    }
}
