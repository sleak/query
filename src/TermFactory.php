<?php

namespace Sleak\Query;

use Sleak\Query\Registry\EntityRegistry;
use WP_Term;

class TermFactory
{
    /**
     * @return array<string, class-string<TermEntity>>
     */
    public static function getMap(): array
    {
        return EntityRegistry::termMap();
    }

    public static function getTaxonomyForModel(string $modelClass): ?string
    {
        return EntityRegistry::slugFor($modelClass);
    }

    public static function make(WP_Term|int|null $term = null): ?TermEntity
    {
        if (! $term instanceof WP_Term) {
            $term = get_term($term);
        }

        if (! $term instanceof WP_Term || is_wp_error($term)) {
            return null;
        }

        $modelClass = EntityRegistry::termClass($term->taxonomy);

        if (! $modelClass || ! class_exists($modelClass)) {
            return null;
        }

        return $modelClass::hydrate($term);
    }
}
