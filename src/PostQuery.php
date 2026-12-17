<?php

namespace Sleak\Query;

use Sleak\Query\Collections\PostCollection;
use Sleak\Query\Concerns\BuildsQueryArgs;
use WP_Post;
use WP_Query;

/**
 * @phpstan-consistent-constructor
 */
class PostQuery
{
    use BuildsQueryArgs;

    public static function create(): self
    {
        return new static;
    }

    /**
     * @param  array<int, string>|string  $types
     */
    public function types(array|string $types): self
    {
        $this->queryArgs['post_type'] = is_array($types) ? $types : [$types];

        return $this;
    }

    public function get(): PostCollection
    {
        $defaults = [
            'post_status' => 'publish',
            'posts_per_page' => -1,
        ];

        $args = array_merge($defaults, $this->queryArgs);
        $query = new WP_Query($args);

        $posts = array_map(function (WP_Post $post) {
            return PostFactory::make($post, false, false, false);
        }, array_values($query->get_posts()));

        return new PostCollection($posts);
    }

    public function first(): PostEntity|WP_Post|null
    {
        $this->limit(1);

        $defaults = [
            'post_status' => 'publish',
            'posts_per_page' => 1,
        ];

        $args = array_merge($defaults, $this->queryArgs);
        $query = new WP_Query($args);
        $posts = $query->get_posts();

        if ($posts === []) {
            return null;
        }

        return PostFactory::make($posts[0], true, true, true);
    }

    /**
     * @return array{data: array<int, mixed>, pagination: array<string, mixed>}
     */
    public function paginate(int $perPage = 10, ?int $page = null): array
    {
        if ($page !== null) {
            $this->page($page);
        }

        $this->limit($perPage);

        $defaults = [
            'post_status' => 'publish',
        ];

        $args = array_merge($defaults, $this->queryArgs);
        $query = new WP_Query($args);

        $posts = array_map(function (WP_Post $post) {
            return PostFactory::make($post, true, true, false);
        }, $query->get_posts());

        return [
            'data' => $posts,
            'pagination' => [
                'current_page' => $query->get('paged') ?: 1,
                'per_page' => $perPage,
                'total' => $query->found_posts,
                'total_pages' => $query->max_num_pages,
                'has_more' => $query->get('paged') < $query->max_num_pages,
            ],
        ];
    }

    /**
     * @return array{ids: mixed, pagination: array<string, mixed>}
     */
    public function paginateIds(int $perPage = 10, ?int $page = null): array
    {
        if ($page !== null) {
            $this->page($page);
        }

        $this->limit($perPage);

        $defaults = [
            'post_status' => 'publish',
            'fields' => 'ids',
        ];

        $args = array_merge($defaults, $this->queryArgs);
        $query = new WP_Query($args);

        return [
            'ids' => $query->get_posts(),
            'pagination' => [
                'current_page' => $query->get('paged') ?: 1,
                'per_page' => $perPage,
                'total' => $query->found_posts,
                'total_pages' => $query->max_num_pages,
                'has_more' => $query->get('paged') < $query->max_num_pages,
            ],
        ];
    }

    public function count(): int
    {
        $defaults = [
            'post_status' => 'publish',
            'posts_per_page' => 1,
            'fields' => 'ids',
        ];

        $args = array_merge($defaults, $this->queryArgs);
        $query = new WP_Query($args);

        return (int) $query->found_posts;
    }
}
