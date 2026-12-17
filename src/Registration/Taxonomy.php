<?php

namespace Sleak\Query\Registration;

abstract class Taxonomy
{
    /** @var string */
    protected static $taxonomy_slug = '';

    /** @var list<string> */
    protected static $object_type = ['post'];

    /** @var bool */
    protected static $public = true;

    /** @var bool */
    protected static $show_ui = true;

    /** @var bool */
    protected static $show_in_rest = true;

    /** @var bool */
    protected static $hierarchical = false;

    /** @var bool|array<string, mixed> */
    protected static $rewrite = true;

    /** @var bool|string */
    protected static $query_var = true;

    /** @var bool */
    protected static $show_admin_column = true;

    /** @var bool */
    protected static $show_in_quick_edit = true;

    /**
     * Null keeps WordPress' term box, false removes it, a callable renders its own.
     *
     * @var bool|callable|null
     */
    protected static $meta_box_cb = null;

    /**
     * True stores the order terms are assigned in, for terms($taxonomy, 'term_order').
     *
     * @var bool|null
     */
    protected static $sort = null;

    public function __construct()
    {
        if (! function_exists('add_action')) {
            return;
        }

        if (function_exists('did_action') && did_action('init')) {
            $this->registerTaxonomy();
        } else {
            add_action('init', [$this, 'registerTaxonomy']);
        }

        add_filter('manage_edit-'.static::$taxonomy_slug.'_columns', [$this, 'customColumns']);
        add_action('manage_'.static::$taxonomy_slug.'_custom_column', [$this, 'customColumnContent'], 10, 3);
    }

    public function registerTaxonomy(): void
    {
        register_taxonomy(static::$taxonomy_slug, static::$object_type, $this->registrationArgs());
    }

    /**
     * The arguments passed to register_taxonomy(): the statics, then getArgs() on top.
     *
     * @return array<string, mixed>
     */
    protected function registrationArgs(): array
    {
        $args = [
            'labels' => $this->getLabels(),
            'description' => $this->getDescription(),
            'public' => static::$public,
            'show_ui' => static::$show_ui,
            'show_in_rest' => static::$show_in_rest,
            'hierarchical' => static::$hierarchical,
            'rewrite' => static::$rewrite,
            'query_var' => static::$query_var,
            'show_admin_column' => static::$show_admin_column,
            'show_in_quick_edit' => static::$show_in_quick_edit,
            'meta_box_cb' => static::$meta_box_cb,
        ];

        if (static::$sort !== null) {
            $args['sort'] = static::$sort;
        }

        $restBase = $this->getRestBase();

        if ($restBase !== null) {
            $args['rest_base'] = $restBase;
        }

        return array_replace($args, $this->getArgs());
    }

    /**
     * Any other register_taxonomy() argument, merged over the statics.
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
        foreach ($this->getColumns() as $col) {
            $this->arraySpliceAssoc($columns, $col['priority'], 0, [$col['slug'] => $col['title']]);
        }

        return $columns;
    }

    public function customColumnContent(string $content, string $column, int $term_id): void
    {
        $methodSuffix = str_replace('_', '', ucwords($column, '_'));
        $method = 'renderColumn'.$methodSuffix;

        if (method_exists($this, $method)) {
            $this->$method($term_id);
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

    protected function getRestBase(): ?string
    {
        return null;
    }

    /**
     * @return list<array{slug: string, title: string, priority: int}>
     */
    abstract protected function getColumns(): array;
}
