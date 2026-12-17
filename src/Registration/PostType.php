<?php

namespace Sleak\Query\Registration;

use Sleak\Query\Events\PostTypeRegistered;
use Sleak\Query\Support\PackageConfig;

abstract class PostType
{
    /** @var string */
    protected static $post_type_slug = '';

    /** @var bool */
    protected static $public = false;

    /** @var bool */
    protected static $publicly_queryable = false;

    /** @var bool */
    protected static $show_ui = true;

    /** @var bool|string */
    protected static $show_in_menu = '';

    /** @var bool */
    protected static $show_in_rest = true;

    /** @var list<string> */
    protected static $supports = ['title', 'revisions'];

    /** @var list<string> */
    protected static $taxonomies = [];

    /** @var string */
    protected static $menu_icon = '';

    /** @var bool|string */
    protected static $has_archive = false;

    /** @var bool */
    protected static $hierarchical = false;

    /** @var bool|array<string, mixed> */
    protected static $rewrite = false;

    /** @var int|null */
    protected static $menu_position = null;

    /** @var string */
    protected static $capability_type = 'post';

    /** @var bool|string */
    protected static $query_var = false;

    public function __construct()
    {
        if (function_exists('event')) {
            event(new PostTypeRegistered($this));
        }

        if (! function_exists('add_action')) {
            return;
        }

        if (function_exists('did_action') && did_action('init')) {
            $this->registerPostType();
        } else {
            add_action('init', [$this, 'registerPostType']);
        }

        add_filter('manage_'.static::$post_type_slug.'_posts_columns', [$this, 'customColumns']);
        add_action('manage_'.static::$post_type_slug.'_posts_custom_column', [$this, 'customColumnContent'], 10, 2);
    }

    public function registerPostType(): void
    {
        register_post_type(static::$post_type_slug, $this->registrationArgs());
    }

    /**
     * The arguments passed to register_post_type(): the statics, then getArgs() on top.
     *
     * @return array<string, mixed>
     */
    protected function registrationArgs(): array
    {
        $args = [
            'labels' => $this->getLabels(),
            'description' => $this->getDescription(),
            'public' => static::$public,
            'publicly_queryable' => static::$publicly_queryable,
            'show_ui' => static::$show_ui,
            'show_in_menu' => static::$show_in_menu,
            'show_in_rest' => static::$show_in_rest,
            'query_var' => static::$query_var,
            'rewrite' => static::$rewrite,
            'capability_type' => static::$capability_type,
            'has_archive' => static::$has_archive,
            'hierarchical' => static::$hierarchical,
            'menu_position' => static::$menu_position,
            'supports' => static::$supports,
            'taxonomies' => static::$taxonomies,
            'menu_icon' => static::$menu_icon,
        ];

        return array_replace($args, $this->getArgs());
    }

    /**
     * Any other register_post_type() argument, merged over the statics.
     *
     * @return array<string, mixed>
     */
    protected function getArgs(): array
    {
        return [];
    }

    /**
     * @param  array<string, string>  $columns
     * @return array<string, string>
     */
    public function customColumns(array $columns): array
    {
        unset($columns['date']);

        foreach ($this->getColumns() as $col) {
            $this->arraySpliceAssoc($columns, $col['priority'], 0, [$col['slug'] => $col['title']]);
        }

        $domain = PackageConfig::textDomain();
        $columns['date'] = function_exists('translate')
            ? translate('Date', $domain)
            : 'Date';

        return $columns;
    }

    public function customColumnContent(string $column, int $post_id): void
    {
        $methodSuffix = str_replace('_', '', ucwords($column, '_'));
        $method = 'renderColumn'.$methodSuffix;

        if (method_exists($this, $method)) {
            $this->$method($post_id);
        }
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $replacement
     */
    protected function arraySpliceAssoc(array &$input, int|string $offset, int|string $length, array $replacement = []): void
    {
        $replacement = (array) $replacement;
        $keyIndices = array_flip(array_keys($input));

        if (isset($input[$offset]) && is_string($offset)) {
            $offset = $keyIndices[$offset];
        }

        if (isset($input[$length]) && is_string($length)) {
            $length = $keyIndices[$length] - $offset;
        }

        $input = array_slice($input, 0, $offset, true) + $replacement + array_slice($input, $offset + $length, null, true);
    }

    /**
     * @return array<string, string>
     */
    abstract protected function getLabels(): array;

    abstract protected function getDescription(): string;

    /**
     * @return list<array{slug: string, title: string, priority: int}>
     */
    abstract protected function getColumns(): array;

    public function slug(): string
    {
        return (string) static::$post_type_slug;
    }

    /**
     * Variant view overrides for this post type, keyed by variant name.
     *
     * @return array<string, string>
     */
    public function entryViews(): array
    {
        return [];
    }
}
