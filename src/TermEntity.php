<?php

namespace Sleak\Query;

use Sleak\Query\Builders\TermQueryBuilder;
use Sleak\Query\Exceptions\UnmappedEntityException;
use Sleak\Query\Registry\EntityRegistry;
use WP_Term;

/**
 * @phpstan-consistent-constructor
 *
 * @property int $id
 * @property int $parent
 * @property string $taxonomy
 */
abstract class TermEntity
{
    /**
     * @var array<string, string>
     */
    protected static array $taxonomyCache = [];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [];

    protected ?WP_Term $originalTerm = null;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(array $attributes = [], ?WP_Term $originalTerm = null)
    {
        $this->attributes = $attributes;
        $this->originalTerm = $originalTerm;
    }

    public static function taxonomy(): string
    {
        $modelClass = static::class;

        if (isset(self::$taxonomyCache[$modelClass])) {
            return self::$taxonomyCache[$modelClass];
        }

        $taxonomy = EntityRegistry::slugFor($modelClass);

        if ($taxonomy === null) {
            throw new UnmappedEntityException($modelClass);
        }

        self::$taxonomyCache[$modelClass] = $taxonomy;

        return $taxonomy;
    }

    public static function getTaxonomy(): string
    {
        return static::taxonomy();
    }

    public static function flushTypeCache(): void
    {
        self::$taxonomyCache = [];
    }

    public static function query(): TermQueryBuilder
    {
        return new TermQueryBuilder(static::class);
    }

    public static function find(int|string $id): ?static
    {
        $taxonomy = static::taxonomy();
        $term = get_term($id, $taxonomy);

        if (! $term || is_wp_error($term) || $term->taxonomy !== $taxonomy) {
            return null;
        }

        return static::hydrate($term);
    }

    public static function findOrFail(int|string $id): static
    {
        $term = static::find($id);

        if (! $term) {
            throw new \Exception("Term with ID {$id} not found.");
        }

        return $term;
    }

    public static function hydrate(WP_Term $term, bool $withFields = true, bool $withMeta = true): static
    {
        $data = [
            'id' => $term->term_id,
            'name' => $term->name,
            'slug' => $term->slug,
            'description' => $term->description,
            'parent' => $term->parent,
            'count' => $term->count,
            'taxonomy' => $term->taxonomy,
            'term_group' => $term->term_group,
            'term_taxonomy_id' => $term->term_taxonomy_id,
        ];

        return new static(static::transform($data, $term), $term);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected static function transform(array $data, WP_Term $term): array
    {
        return $data;
    }

    public function resolveFromHierarchy(callable $resolver): mixed
    {
        $term = $this;

        while ($term) {
            $value = $resolver($term);

            if ($value !== null && $value !== false && $value !== '' && $value !== []) {
                return $value;
            }

            $next = $term->parent();

            if (! $next || $next->id === $term->id) {
                break;
            }

            $term = $next;
        }

        return null;
    }

    public function parent(): ?static
    {
        if ((int) $this->parent === 0) {
            return $this;
        }

        $parent = get_term($this->parent, $this->taxonomy);

        if (! $parent || is_wp_error($parent)) {
            return null;
        }

        return static::hydrate($parent);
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
        return $this->getAttribute($key);
    }

    public function __set(string $key, mixed $value): void
    {
        $this->setAttribute($key, $value);
    }

    public function __isset(string $key): bool
    {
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
        return $this->attributes;
    }

    public function refresh(): static
    {
        if (! $this->originalTerm) {
            return $this;
        }

        $refreshed = static::hydrate($this->originalTerm);
        $this->attributes = $refreshed->attributes;

        return $this;
    }

    public function getOriginalTerm(): ?WP_Term
    {
        return $this->originalTerm;
    }

    public function isParent(): bool
    {
        return (int) ($this->parent ?? 0) === 0;
    }

    public function permalink(): string
    {
        $link = get_term_link($this->id, $this->taxonomy);

        return is_string($link) ? $link : '';
    }
}
