<?php

namespace Sleak\Query;

use Sleak\Query\Builders\PostQueryBuilder;
use Sleak\Query\Collections\TermCollection;
use Sleak\Query\Contracts\FieldResolver;
use Sleak\Query\Exceptions\UnmappedEntityException;
use Sleak\Query\Fields\AcfFieldResolver;
use Sleak\Query\Fields\NullFieldResolver;
use Sleak\Query\Registry\EntityRegistry;
use Sleak\Support\General;
use WP_Post;

/**
 * @phpstan-consistent-constructor
 *
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string $content
 * @property mixed $author
 * @property int|string|null $thumbnail_id
 * @property string|null $modified_gmt
 * @property string $excerpt
 * @property object|null $fields
 * @property object|null $meta
 */
abstract class PostEntity
{
    /**
     * @var array<string, string>
     */
    protected static array $postTypeCache = [];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [];

    protected ?WP_Post $originalPost = null;

    protected bool $withFields = true;

    protected bool $withMeta = true;

    protected bool $withContent = true;

    protected bool $excerptResolved = false;

    protected bool $fieldsResolved = false;

    protected bool $metaResolved = false;

    /**
     * Field values captured for the meta filter, including an empty result.
     *
     * @var array<string, mixed>|null
     */
    protected ?array $resolvedFields = null;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(array $attributes = [], ?WP_Post $originalPost = null)
    {
        $this->attributes = $attributes;
        $this->originalPost = $originalPost;
    }

    public static function postType(): string
    {
        $modelClass = static::class;

        if (isset(self::$postTypeCache[$modelClass])) {
            return self::$postTypeCache[$modelClass];
        }

        $postType = EntityRegistry::slugFor($modelClass);

        if ($postType === null) {
            throw new UnmappedEntityException($modelClass);
        }

        self::$postTypeCache[$modelClass] = $postType;

        return $postType;
    }

    public static function getPostType(): string
    {
        return static::postType();
    }

    public static function flushTypeCache(): void
    {
        self::$postTypeCache = [];
    }

    public static function query(): PostQueryBuilder
    {
        return new PostQueryBuilder(static::class);
    }

    public static function find(int|string $id, bool $withFields = true, bool $withMeta = true, bool $withContent = true): ?static
    {
        $post = get_post($id);
        $postType = static::postType();

        if (! $post || $post->post_type !== $postType) {
            return null;
        }

        return static::hydrate($post, $withFields, $withMeta, $withContent);
    }

    public static function findOrFail(int|string $id): static
    {
        $post = static::find($id);

        if (! $post) {
            throw new \Exception("Post with ID {$id} not found.");
        }

        return $post;
    }

    public static function hydrate(WP_Post $post, bool $withFields = true, bool $withMeta = true, bool $withContent = true): static
    {
        $content = $withContent ? apply_filters('the_content', $post->post_content) : $post->post_content;
        $date = get_the_date('', $post);
        $dateGmt = get_post_time('c', true, $post);
        $modified = get_the_modified_date('', $post);
        $modifiedGmt = get_post_modified_time('c', true, $post);

        $data = [
            'id' => $post->ID,
            'title' => $post->post_title,
            'slug' => $post->post_name,
            'content' => $content,
            'status' => $post->post_status,
            'type' => $post->post_type,
            'author' => $post->post_author,
            'date' => $post->post_date,
            'date_formatted' => $date,
            'date_gmt' => $dateGmt,
            'modified' => $post->post_modified,
            'modified_formatted' => $modified,
            'modified_gmt' => $modifiedGmt,
            'parent' => $post->post_parent,
            'menu_order' => $post->menu_order,
            'comment_count' => $post->comment_count,
        ];

        $thumbnailId = get_post_thumbnail_id($post->ID);

        if ($thumbnailId) {
            $data['thumbnail_id'] = $thumbnailId;
        }

        $model = new static(static::transform($data, $post), $post);
        $model->withFields = $withFields;
        $model->withMeta = $withMeta;
        $model->withContent = $withContent;

        return $model;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected static function transform(array $data, WP_Post $post): array
    {
        return $data;
    }

    public static function scopePublished(PostQueryBuilder $query): PostQueryBuilder
    {
        return $query->where('post_status', 'publish');
    }

    /**
     * Terms for one taxonomy, hydrated through the term map.
     *
     * Ordered by name by default, from the object term cache. Any other order
     * ('term_order', 'none', 'term_id', ...) is passed to wp_get_object_terms().
     * 'term_order' keeps the order terms were assigned in only when the taxonomy
     * is registered with sort => true.
     */
    public function terms(string $taxonomy, string $orderby = 'name'): TermCollection
    {
        $terms = match (true) {
            $orderby === 'name' && function_exists('get_the_terms') => get_the_terms($this->id, $taxonomy),
            $orderby !== 'name' && function_exists('wp_get_object_terms') => wp_get_object_terms($this->id, $taxonomy, ['orderby' => $orderby]),
            default => [],
        };

        if ($terms === false || is_wp_error($terms) || $terms === [] || ! is_array($terms)) {
            return new TermCollection;
        }

        $hydrated = array_map(function ($term) {
            return TermFactory::make($term);
        }, $terms);

        return new TermCollection(array_values(array_filter($hydrated)));
    }

    protected static function fieldResolver(): FieldResolver
    {
        if (function_exists('app') && app()->bound(FieldResolver::class)) {
            $resolved = app(FieldResolver::class);

            if ($resolved instanceof FieldResolver) {
                return $resolved;
            }
        }

        if (function_exists('get_fields')) {
            return new AcfFieldResolver;
        }

        return new NullFieldResolver;
    }

    /**
     * @param  array<mixed>  $array
     * @return \stdClass|array<mixed>
     */
    protected static function arrayToObject(array $array): \stdClass|array
    {
        $isNumericArray = array_keys($array) === range(0, count($array) - 1);

        if ($isNumericArray) {
            return array_map(function ($value) {
                if (is_array($value)) {
                    return static::arrayToObject($value);
                }

                return $value;
            }, $array);
        }

        $object = new \stdClass;

        foreach ($array as $key => $value) {
            if (is_array($value)) {
                $object->{$key} = static::arrayToObject($value);
            } else {
                $object->{$key} = $value;
            }
        }

        return $object;
    }

    public function getAttribute(string $key): mixed
    {
        return $this->attributes[$key] ?? null;
    }

    public function setAttribute(string $key, mixed $value): void
    {
        $this->attributes[$key] = $value;
    }

    public function __get(string $key): mixed
    {
        $this->resolveLazyAttribute($key);

        return $this->getAttribute($key);
    }

    public function __set(string $key, mixed $value): void
    {
        $this->setAttribute($key, $value);
    }

    public function __isset(string $key): bool
    {
        $this->resolveLazyAttribute($key);

        return isset($this->attributes[$key]);
    }

    public function __unset(string $key): void
    {
        unset($this->attributes[$key]);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $this->ensureExcerpt();

        if ($this->withFields) {
            $this->ensureFields();
        }

        if ($this->withMeta) {
            $this->ensureMeta();
        }

        return $this->attributes;
    }

    public function refresh(): static
    {
        if (! $this->originalPost) {
            return $this;
        }

        $refreshed = static::hydrate($this->originalPost, $this->withFields, $this->withMeta, $this->withContent);
        $this->attributes = $refreshed->attributes;
        $this->excerptResolved = false;
        $this->fieldsResolved = false;
        $this->metaResolved = false;
        $this->resolvedFields = null;

        return $this;
    }

    protected function resolveLazyAttribute(string $key): void
    {
        if ($key === 'excerpt') {
            $this->ensureExcerpt();
        } elseif ($key === 'fields') {
            $this->ensureFields();
        } elseif ($key === 'meta') {
            $this->ensureMeta();
        }
    }

    protected function ensureExcerpt(): void
    {
        if ($this->excerptResolved) {
            return;
        }

        $this->excerptResolved = true;
        $post = $this->originalPost;

        $this->attributes['excerpt'] = $post instanceof WP_Post && function_exists('get_the_excerpt')
            ? get_the_excerpt($post)
            : '';
    }

    protected function ensureFields(): void
    {
        if (! $this->withFields || $this->fieldsResolved) {
            return;
        }

        $this->fieldsResolved = true;
        $post = $this->originalPost;
        $fields = $post instanceof WP_Post
            ? static::fieldResolver()->fields((int) $post->ID)
            : [];
        $this->resolvedFields = $fields;

        if ($fields !== []) {
            $this->attributes['fields'] = static::arrayToObject($fields);
        }
    }

    protected function ensureMeta(): void
    {
        if (! $this->withMeta || $this->metaResolved) {
            return;
        }

        $this->metaResolved = true;

        if ($this->withFields) {
            $this->ensureFields();
        }

        $post = $this->originalPost;

        if (! $post instanceof WP_Post || ! function_exists('get_post_meta')) {
            return;
        }

        $meta = get_post_meta($post->ID);
        $fields = $this->resolvedFields ?? [];
        $filteredMeta = array_filter($meta, function ($value, $key) use ($fields, $meta) {
            return ! General::isAcfMetaKey((string) $key, $meta, $fields);
        }, ARRAY_FILTER_USE_BOTH);

        $metaArray = array_map(function ($metaValue) {
            return count($metaValue) === 1 ? $metaValue[0] : $metaValue;
        }, $filteredMeta);

        $this->attributes['meta'] = static::arrayToObject($metaArray);
    }

    public function getOriginalPost(): ?WP_Post
    {
        return $this->originalPost;
    }

    public function permalink(): string
    {
        return (string) get_permalink($this->id);
    }

    public function hasImage(): bool
    {
        return ! empty($this->thumbnail_id);
    }

    /**
     * @param  string|array<int, int>  $size
     * @param  array<string, mixed>  $attr
     */
    public function image(string|array $size = 'full', array $attr = [], bool $urlOnly = false): ?string
    {
        if (! $this->hasImage()) {
            return null;
        }

        $attachmentId = $this->thumbnail_id;

        if ($urlOnly) {
            return wp_get_attachment_image_url($attachmentId, $size) ?: '';
        }

        $defaultAttr = [
            'class' => $attr['class'] ?? '',
        ];

        $imageAttr = array_merge($defaultAttr, array_diff_key($attr, ['class' => true]));

        return wp_get_attachment_image($attachmentId, $size, false, $imageAttr);
    }

    public function imageUrl(): string
    {
        return $this->image('full', [], true) ?? '';
    }

    public function authorDisplayName(): string
    {
        $authorId = $this->author ?? 0;

        if (! $authorId) {
            return '';
        }

        $user = get_userdata($authorId);

        return $user ? $user->display_name : '';
    }

    /**
     * @param  array<string, mixed>  $attr
     */
    public function authorAvatar(array $attr = [], int $size = 64): string
    {
        $authorId = $this->author ?? 0;
        $alt = $this->authorDisplayName();

        return get_avatar($authorId, $size, '', $alt, $attr);
    }

    public function updatedAt(): ?string
    {
        return $this->modified_gmt;
    }

    public function updatedAtFormatted(): string
    {
        return date_i18n(get_option('date_format'), strtotime((string) $this->modified_gmt));
    }
}
