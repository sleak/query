<?php

namespace Sleak\Query;

use Illuminate\Support\ServiceProvider;
use Sleak\Query\Console\PostTypeMakeCommand;
use Sleak\Query\Console\QueryClearCommand;
use Sleak\Query\Console\TaxonomyMakeCommand;
use Sleak\Query\Contracts\FieldResolver;
use Sleak\Query\Fields\AcfFieldResolver;
use Sleak\Query\Fields\NullFieldResolver;
use Sleak\Query\Registry\EntityRegistry;

class QueryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__).'/config/query.php', 'query');

        $this->app->singleton(FieldResolver::class, function () {
            return function_exists('get_fields')
                ? new AcfFieldResolver
                : new NullFieldResolver;
        });
    }

    public function boot(): void
    {
        EntityRegistry::discover();

        if ($this->app->runningInConsole()) {
            $this->commands([
                PostTypeMakeCommand::class,
                TaxonomyMakeCommand::class,
                QueryClearCommand::class,
            ]);

            $this->publishes([
                dirname(__DIR__).'/config/query.php' => config_path('query.php'),
            ], 'sleak-query-config');

            $this->publishes([
                dirname(__DIR__).'/stubs' => base_path('stubs'),
            ], 'sleak-query-stubs');
        }
    }
}
