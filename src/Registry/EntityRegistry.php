<?php

namespace Sleak\Query\Registry;

use ReflectionClass;
use Sleak\Query\Attributes\Entity;
use Sleak\Query\PostEntity;
use Sleak\Query\Registration\PostType;
use Sleak\Query\Registration\Taxonomy;
use Sleak\Query\Support\PackageConfig;
use Sleak\Query\TermEntity;
use Symfony\Component\Finder\Finder;
use Throwable;

class EntityRegistry
{
    public const CACHE_KEY = 'sleak_query_entity_map';

    /**
     * @var array{posts: array<string, class-string>, terms: array<string, class-string>}|null
     */
    protected static ?array $map = null;

    protected static bool $booted = false;

    /**
     * Reflect registration classes, store the slug maps, then boot each class.
     */
    public static function discover(): void
    {
        $cached = static::cached();

        if ($cached !== null && isset($cached['classes']) && is_array($cached['classes'])) {
            static::$map = [
                'posts' => $cached['posts'],
                'terms' => $cached['terms'],
            ];
            static::bootClassNames($cached['classes']);

            return;
        }

        $reflections = [
            'post_types' => static::registrationClasses('post_types', PostType::class),
            'taxonomies' => static::registrationClasses('taxonomies', Taxonomy::class),
        ];

        static::$map = static::buildMap($reflections);
        static::remember(static::$map, static::classNames($reflections));
        static::bootReflections($reflections);
    }

    /**
     * @return array<string, class-string>
     */
    public static function postMap(): array
    {
        return static::map()['posts'];
    }

    /**
     * @return array<string, class-string>
     */
    public static function termMap(): array
    {
        return static::map()['terms'];
    }

    public static function postClass(string $slug): ?string
    {
        return static::postMap()[$slug] ?? null;
    }

    public static function termClass(string $slug): ?string
    {
        return static::termMap()[$slug] ?? null;
    }

    public static function slugFor(string $entityClass): ?string
    {
        foreach (static::postMap() as $slug => $class) {
            if ($class === $entityClass) {
                return $slug;
            }
        }

        foreach (static::termMap() as $slug => $class) {
            if ($class === $entityClass) {
                return $slug;
            }
        }

        return null;
    }

    public static function clear(): void
    {
        static::$map = null;
        static::$booted = false;
        PostEntity::flushTypeCache();
        TermEntity::flushTypeCache();

        if (! PackageConfig::get('query.cache', true)) {
            return;
        }

        try {
            if (function_exists('app') && app()->bound('cache')) {
                app('cache')->forget(static::CACHE_KEY);
            }
        } catch (Throwable) {
        }
    }

    /**
     * Replace the in-memory map. Used by tests that do not scan the theme.
     *
     * @param  array<string, class-string>  $posts
     * @param  array<string, class-string>  $terms
     */
    public static function useMaps(array $posts, array $terms = []): void
    {
        static::$map = [
            'posts' => $posts,
            'terms' => $terms,
        ];
        static::$booted = true;
    }

    /**
     * @return array{posts: array<string, class-string>, terms: array<string, class-string>}
     */
    protected static function map(): array
    {
        if (static::$map !== null) {
            return static::$map;
        }

        $cached = static::cached();

        if ($cached !== null) {
            static::$map = [
                'posts' => $cached['posts'],
                'terms' => $cached['terms'],
            ];

            return static::$map;
        }

        static::discover();

        return static::$map ?? ['posts' => [], 'terms' => []];
    }

    /**
     * @param  array{post_types: list<ReflectionClass<object>>, taxonomies: list<ReflectionClass<object>>}|null  $reflections
     * @return array{posts: array<string, class-string>, terms: array<string, class-string>}
     */
    protected static function buildMap(?array $reflections = null): array
    {
        $posts = [];
        $terms = [];

        foreach ((array) PackageConfig::get('query.builtins', []) as $slug => $class) {
            if (! is_string($slug) || ! is_string($class) || ! class_exists($class)) {
                continue;
            }

            if (is_a($class, TermEntity::class, true)) {
                $terms[$slug] = $class;
            } elseif (is_a($class, PostEntity::class, true)) {
                $posts[$slug] = $class;
            }
        }

        $postReflections = $reflections['post_types'] ?? static::registrationClasses('post_types', PostType::class);
        $termReflections = $reflections['taxonomies'] ?? static::registrationClasses('taxonomies', Taxonomy::class);

        foreach ($postReflections as $reflection) {
            $linked = static::linkedEntity($reflection);

            $slug = $reflection->getStaticPropertyValue('post_type_slug');

            if (! is_string($slug) || $slug === '' || $linked === null) {
                continue;
            }

            $posts[$slug] = $linked;
        }

        foreach ($termReflections as $reflection) {
            $linked = static::linkedEntity($reflection);
            $slug = $reflection->getStaticPropertyValue('taxonomy_slug');

            if (! is_string($slug) || $slug === '' || $linked === null) {
                continue;
            }

            $terms[$slug] = $linked;
        }

        return [
            'posts' => $posts,
            'terms' => $terms,
        ];
    }

    /**
     * @param  array{post_types?: list<ReflectionClass<object>>, taxonomies?: list<ReflectionClass<object>>}  $reflections
     */
    protected static function bootReflections(array $reflections): void
    {
        if (static::$booted) {
            return;
        }

        static::$booted = true;

        foreach ($reflections as $items) {
            foreach ($items as $reflection) {
                static::bootClass($reflection->getName());
            }
        }
    }

    /**
     * @param  array<string, list<class-string>>  $classes
     */
    protected static function bootClassNames(array $classes): void
    {
        if (static::$booted) {
            return;
        }

        static::$booted = true;

        foreach ($classes as $names) {
            if (! is_array($names)) {
                continue;
            }

            foreach ($names as $className) {
                if (is_string($className)) {
                    static::bootClass($className);
                }
            }
        }
    }

    protected static function bootClass(string $className): void
    {
        if (! class_exists($className)) {
            return;
        }

        if (function_exists('app')) {
            app()->make($className);

            return;
        }

        (new ReflectionClass($className))->newInstance();
    }

    /**
     * @param  array<string, list<ReflectionClass<object>>>  $reflections
     * @return array<string, list<class-string>>
     */
    protected static function classNames(array $reflections): array
    {
        $names = [];

        foreach ($reflections as $key => $items) {
            $names[$key] = array_map(
                fn (ReflectionClass $reflection) => $reflection->getName(),
                $items
            );
        }

        return $names;
    }

    /**
     * @param  class-string  $baseClass
     * @return list<ReflectionClass<object>>
     */
    protected static function registrationClasses(string $pathKey, string $baseClass): array
    {
        $path = PackageConfig::get('query.paths.'.$pathKey);

        if (! is_string($path) || ! is_dir($path)) {
            return [];
        }

        $folder = $pathKey === 'taxonomies' ? 'Taxonomies' : 'PostTypes';
        $namespace = function_exists('app') ? app()->getNamespace() : 'App\\';
        $finder = (new Finder)->files()->in($path)->depth('< 2')->name('*.php');
        $classes = [];

        foreach ($finder as $file) {
            $relative = ltrim(str_replace($path, '', $file->getPathname()), DIRECTORY_SEPARATOR);
            $className = $namespace.$folder.'\\'.str_replace(
                [DIRECTORY_SEPARATOR, '.php'],
                ['\\', ''],
                $relative
            );

            if (! class_exists($className)) {
                continue;
            }

            $reflection = new ReflectionClass($className);

            if ($reflection->isAbstract() || ! $reflection->isSubclassOf($baseClass)) {
                continue;
            }

            $classes[] = $reflection;
        }

        return $classes;
    }

    /**
     * @param  ReflectionClass<object>  $reflection
     * @return class-string|null
     */
    protected static function linkedEntity(ReflectionClass $reflection): ?string
    {
        $attributes = $reflection->getAttributes(Entity::class);

        if ($attributes === []) {
            return null;
        }

        $entityClass = $attributes[0]->newInstance()->entityClass;

        if (! is_string($entityClass) || ! class_exists($entityClass)) {
            return null;
        }

        return $entityClass;
    }

    /**
     * @return array{posts: array<string, class-string>, terms: array<string, class-string>}|null
     */
    protected static function cached(): ?array
    {
        if (! PackageConfig::get('query.cache', true)) {
            return null;
        }

        try {
            if (! function_exists('app') || ! app()->bound('cache')) {
                return null;
            }

            $cached = app('cache')->get(static::CACHE_KEY);

            if (! is_array($cached) || ! isset($cached['posts'], $cached['terms'])) {
                return null;
            }

            return $cached;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  array{posts: array<string, class-string>, terms: array<string, class-string>}  $map
     * @param  array<string, list<class-string>>  $classes
     */
    protected static function remember(array $map, array $classes = []): void
    {
        if (! PackageConfig::get('query.cache', true)) {
            return;
        }

        try {
            if (function_exists('app') && app()->bound('cache')) {
                app('cache')->put(static::CACHE_KEY, [
                    'posts' => $map['posts'],
                    'terms' => $map['terms'],
                    'classes' => $classes,
                ], now()->addDay());
            }
        } catch (Throwable) {
        }
    }
}
