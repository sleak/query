<?php

namespace Sleak\Query\Builders;

use BadMethodCallException;
use Sleak\Query\Collections\PostCollection;
use Sleak\Query\Concerns\BuildsQueryArgs;
use Sleak\Query\PostEntity;
use WP_Post;
use WP_Query;

class PostQueryBuilder
{
    use BuildsQueryArgs;

    protected string $modelClass;

    protected bool $withFields = true;

    protected bool $withMeta = false;

    protected bool $withContent = false;

    /**
     * @param  class-string<PostEntity>  $modelClass
     */
    /**
     * `WP_Query` arguments for post fields whose column name it does not read.
     *
     * @var array<string, string>
     */
    protected const POST_FIELD_ARGS = [
        'ID' => 'p',
        'post_author' => 'author',
        'post_name' => 'name',
        'post_title' => 'title',
    ];

    /**
     * `WP_Query` list arguments for `whereIn()` on post fields.
     *
     * @var array<string, string>
     */
    protected const POST_FIELD_IN_ARGS = [
        'ID' => 'post__in',
        'post_author' => 'author__in',
        'post_name' => 'post_name__in',
        'post_parent' => 'post_parent__in',
    ];

    public function __construct(string $modelClass)
    {
        $this->modelClass = $modelClass;
    }

    /**
     * @return $this
     */
    public function where(string $key, mixed $value, string $compare = '=')
    {
        if (in_array($key, static::postFields(), true)) {
            $this->queryArgs[static::POST_FIELD_ARGS[$key] ?? $key] = $value;
        } else {
            return $this->whereMeta($key, $value, $compare);
        }

        return $this;
    }

    /**
     * Match any of `$values`. An empty list matches no posts, as it would in SQL;
     * WordPress itself reads an empty `post__in` as no restriction.
     *
     * @param  array<int, mixed>  $values
     * @return $this
     */
    public function whereIn(string $key, array $values)
    {
        if (in_array($key, static::postFields(), true)) {
            if ($values === []) {
                $this->queryArgs['post__in'] = [0];

                return $this;
            }

            $this->queryArgs[static::POST_FIELD_IN_ARGS[$key] ?? $key] = array_values($values);
        } else {
            return $this->whereMeta($key, $values, 'IN');
        }

        return $this;
    }

    /**
     * @return $this
     */
    public function withFields(bool $withFields = true)
    {
        $this->withFields = $withFields;

        return $this;
    }

    /**
     * @return $this
     */
    public function withMeta(bool $withMeta = true)
    {
        $this->withMeta = $withMeta;

        return $this;
    }

    /**
     * @return $this
     */
    public function withContent(bool $withContent = true)
    {
        $this->withContent = $withContent;

        return $this;
    }

    /**
     * @param  array<string, mixed>  $args
     */
    public function all(array $args = []): PostCollection
    {
        $query = $this->buildQuery($args);
        $posts = $query->get_posts();
        $this->prime($query, $posts);

        $hydrated = array_map(function ($post) {
            return $this->hydrate($post);
        }, array_values($posts));

        return new PostCollection($hydrated);
    }

    public function first(): ?PostEntity
    {
        $query = $this->buildQuery(['posts_per_page' => 1]);
        $posts = $query->get_posts();

        if ($posts === []) {
            return null;
        }

        $originalWithContent = $this->withContent;
        $this->withContent = true;
        $result = $this->hydrate($posts[0]);
        $this->withContent = $originalWithContent;

        return $result;
    }

    /**
     * @return array{data: array<int, PostEntity>, pagination: array<string, mixed>}
     */
    public function paginate(int $perPage = 10, int $page = 1): array
    {
        $query = $this->buildQuery([
            'posts_per_page' => $perPage,
            'paged' => $page,
        ]);

        $posts = $query->get_posts();
        $this->prime($query, $posts);
        $total = $query->found_posts;
        $totalPages = $query->max_num_pages;

        return [
            'data' => array_map(function ($post) {
                return $this->hydrate($post);
            }, $posts),
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $totalPages,
                'has_more' => $page < $totalPages,
            ],
        ];
    }

    /**
     * @return array{ids: array<int, int>, pagination: array<string, mixed>}
     */
    public function paginateIds(int $perPage = 10, int $page = 1): array
    {
        $query = $this->buildQuery([
            'posts_per_page' => $perPage,
            'paged' => $page,
            'fields' => 'ids',
        ]);

        $ids = $query->get_posts();
        $total = $query->found_posts;
        $totalPages = $query->max_num_pages;

        return [
            'ids' => $ids,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $totalPages,
                'has_more' => $page < $totalPages,
            ],
        ];
    }

    public function count(): int
    {
        $query = $this->buildQuery([
            'posts_per_page' => 1,
            'fields' => 'ids',
        ]);

        return (int) $query->found_posts;
    }

    /**
     * @param  array<string, mixed>  $args
     */
    protected function buildQuery(array $args = []): WP_Query
    {
        $modelClass = $this->modelClass;
        $postType = $modelClass::postType();

        $defaults = [
            'post_type' => $postType,
            'post_status' => 'any',
            'posts_per_page' => -1,
        ];

        $mergedArgs = array_merge($defaults, $this->queryArgs, $args);
        $this->queryArgs = [];

        return new WP_Query($mergedArgs);
    }

    protected function hydrate(WP_Post $post): PostEntity
    {
        $modelClass = $this->modelClass;

        return $modelClass::hydrate($post, $this->withFields, $this->withMeta, $this->withContent);
    }

    /**
     * @param  array<int, mixed>  $posts
     */
    protected function prime(WP_Query $query, array $posts): void
    {
        $records = array_values(array_filter($posts, fn ($post) => $post instanceof WP_Post));

        if ($records === []) {
            return;
        }

        if (function_exists('update_post_thumbnail_cache')) {
            update_post_thumbnail_cache($query);
        }

        $ids = [];
        $authors = [];

        foreach ($records as $post) {
            $ids[] = (int) $post->ID;

            if ($post->post_author) {
                $authors[] = (int) $post->post_author;
            }
        }

        $modelClass = $this->modelClass;

        if (function_exists('update_object_term_cache')) {
            update_object_term_cache($ids, $modelClass::postType());
        }

        if ($authors !== [] && function_exists('cache_users')) {
            cache_users(array_values(array_unique($authors)));
        }
    }

    /**
     * @param  array<int, mixed>  $arguments
     */
    public function __call(string $method, array $arguments): mixed
    {
        $modelClass = $this->modelClass;
        $scopeMethod = 'scope'.ucfirst($method);

        if (method_exists($modelClass, $scopeMethod)) {
            $result = call_user_func_array([$modelClass, $scopeMethod], array_merge([$this], $arguments));

            if ($result instanceof self) {
                return $result;
            }

            return $this;
        }

        throw new BadMethodCallException("Method {$method} does not exist on query builder for {$modelClass}.");
    }

    /**
     * @return list<string>
     */
    protected static function postFields(): array
    {
        return ['ID', 'post_author', 'post_date', 'post_date_gmt', 'post_content', 'post_title', 'post_excerpt', 'post_status', 'comment_status', 'ping_status', 'post_password', 'post_name', 'to_ping', 'pinged', 'post_modified', 'post_modified_gmt', 'post_content_filtered', 'post_parent', 'guid', 'menu_order', 'post_type', 'post_mime_type', 'comment_count'];
    }
}
