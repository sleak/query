<?php

namespace Sleak\Query;

use Sleak\Query\Registry\EntityRegistry;
use WP_Post;

class PostFactory
{
    public static function make(WP_Post|int|null $post = null, bool $withFields = true, bool $withMeta = true, bool $withContent = false): PostEntity|WP_Post|null
    {
        if (! $post instanceof WP_Post) {
            $post = get_post($post);
        }

        if (! $post instanceof WP_Post) {
            return null;
        }

        $modelClass = EntityRegistry::postClass($post->post_type) ?? EntityRegistry::postClass('post');

        if (! $modelClass || ! class_exists($modelClass)) {
            return $post;
        }

        return $modelClass::hydrate($post, $withFields, $withMeta, $withContent);
    }

    public static function clearCache(): void
    {
        EntityRegistry::clear();
    }
}
