<?php

namespace Sleak\Query\Console;

use Illuminate\Console\Command;
use Sleak\Query\PostFactory;
use Sleak\Query\Registry\EntityRegistry;

class QueryClearCommand extends Command
{
    protected $signature = 'query:clear';

    protected $description = 'Clear the cached post and term entity maps';

    public function handle(): int
    {
        EntityRegistry::clear();
        PostFactory::clearCache();
        $this->components->info('Query entity map cleared.');

        return self::SUCCESS;
    }
}
