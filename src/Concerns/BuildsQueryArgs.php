<?php

namespace Sleak\Query\Concerns;

trait BuildsQueryArgs
{
    /**
     * The current query arguments.
     *
     * @var array<string, mixed>
     */
    protected $queryArgs = [];

    /**
     * Add a meta query. EXISTS and NOT EXISTS omit the value.
     *
     * @return $this
     */
    public function whereMeta(string $key, mixed $value, string $compare = '=')
    {
        if (! isset($this->queryArgs['meta_query'])) {
            $this->queryArgs['meta_query'] = [
                'relation' => 'AND',
            ];
        }

        $metaQuery = [
            'key' => $key,
            'compare' => $compare,
        ];

        if (! in_array(strtoupper($compare), ['EXISTS', 'NOT EXISTS'], true)) {
            $metaQuery['value'] = $value;
        }

        $this->queryArgs['meta_query'][] = $metaQuery;

        return $this;
    }

    /**
     * Add a tax query.
     *
     * @param  array<int, mixed>|string  $terms
     * @return $this
     */
    public function whereTax(string $taxonomy, array|string $terms, string $field = 'term_id', string $operator = 'IN')
    {
        if (! isset($this->queryArgs['tax_query'])) {
            $this->queryArgs['tax_query'] = [
                'relation' => 'AND',
            ];
        }

        $this->queryArgs['tax_query'][] = [
            'taxonomy' => $taxonomy,
            'field' => $field,
            'terms' => is_array($terms) ? $terms : [$terms],
            'operator' => $operator,
        ];

        return $this;
    }

    /**
     * @return $this
     */
    public function orderBy(string $orderby, string $order = 'DESC')
    {
        $this->queryArgs['orderby'] = $orderby;
        $this->queryArgs['order'] = strtoupper($order);

        return $this;
    }

    /**
     * @return $this
     */
    public function limit(int $limit)
    {
        $this->queryArgs['posts_per_page'] = $limit;

        return $this;
    }

    /**
     * @return $this
     */
    public function offset(int $offset)
    {
        $this->queryArgs['offset'] = $offset;

        return $this;
    }

    /**
     * @return $this
     */
    public function page(int $page)
    {
        $this->queryArgs['paged'] = $page;

        return $this;
    }

    /**
     * @param  string|array<int, string>  $status
     * @return $this
     */
    public function status(string|array $status)
    {
        $this->queryArgs['post_status'] = is_array($status) ? $status : [$status];

        return $this;
    }

    /**
     * @return $this
     */
    public function set(string $key, mixed $value)
    {
        $this->queryArgs[$key] = $value;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getQueryArgs(): array
    {
        return $this->queryArgs;
    }

    /**
     * @return $this
     */
    public function reset()
    {
        $this->queryArgs = [];

        return $this;
    }
}
