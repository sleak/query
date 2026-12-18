<?php

namespace Sleak\Query\Concerns;

use Closure;
use Sleak\Query\Builders\MetaQueryGroup;
use Sleak\Query\Builders\TaxQueryGroup;

trait BuildsQueryArgs
{
    /**
     * The current query arguments.
     *
     * @var array<string, mixed>
     */
    protected $queryArgs = [];

    /**
     * Add a meta query. EXISTS and NOT EXISTS omit the value. `$type` sets the
     * cast WordPress compares with (NUMERIC, DATE, DATETIME, CHAR, DECIMAL, ...).
     *
     * @return $this
     */
    public function whereMeta(string $key, mixed $value, string $compare = '=', ?string $type = null)
    {
        $this->addMetaClause(MetaQueryGroup::clause($key, $value, $compare, $type));

        return $this;
    }

    /**
     * Add a nested meta query group. The callback receives a `MetaQueryGroup`
     * whose clauses are joined by `$relation` (AND or OR). Groups can nest.
     *
     * @param  Closure(MetaQueryGroup): mixed  $callback
     * @return $this
     */
    public function whereMetaGroup(Closure $callback, string $relation = 'AND')
    {
        $group = MetaQueryGroup::build($callback, $relation);

        if ($group !== null) {
            $this->addMetaClause($group);
        }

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
        $this->addTaxClause(TaxQueryGroup::clause($taxonomy, $terms, $field, $operator));

        return $this;
    }

    /**
     * Add a nested tax query group. The callback receives a `TaxQueryGroup`
     * whose clauses are joined by `$relation` (AND or OR). Groups can nest.
     *
     * @param  Closure(TaxQueryGroup): mixed  $callback
     * @return $this
     */
    public function whereTaxGroup(Closure $callback, string $relation = 'AND')
    {
        $group = TaxQueryGroup::build($callback, $relation);

        if ($group !== null) {
            $this->addTaxClause($group);
        }

        return $this;
    }

    /**
     * Order by a field. Replaces the current order, unless `orderByMeta()` has
     * started a list of orders, in which case it adds the next one.
     *
     * @return $this
     */
    public function orderBy(string $orderby, string $order = 'DESC')
    {
        if (is_array($this->queryArgs['orderby'] ?? null)) {
            $this->queryArgs['orderby'][$orderby] = strtoupper($order);

            return $this;
        }

        $this->queryArgs['orderby'] = $orderby;
        $this->queryArgs['order'] = strtoupper($order);

        return $this;
    }

    /**
     * Order by a meta value. Adds a named `meta_query` clause (`key EXISTS`, so
     * entries without the key are left out) and orders by that clause name.
     * Earlier orders stay first, so call it in order of priority.
     *
     * @return $this
     */
    public function orderByMeta(string $key, string $order = 'ASC', ?string $type = null)
    {
        $clause = $this->metaOrderClause($key);

        $this->addMetaClause(MetaQueryGroup::clause($key, null, 'EXISTS', $type), $clause);

        $orderby = $this->queryArgs['orderby'] ?? null;

        if (is_string($orderby) && $orderby !== '') {
            $current = strtoupper((string) ($this->queryArgs['order'] ?? 'DESC'));
            $fields = preg_split('/\s+/', trim($orderby)) ?: [];
            $orderby = array_fill_keys($fields, $current);
        }

        $orderby = is_array($orderby) ? $orderby : [];
        $orderby[$clause] = strtoupper($order);

        $this->queryArgs['orderby'] = $orderby;
        unset($this->queryArgs['order']);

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

    /**
     * The `meta_query` clause name `orderByMeta()` uses for a key.
     */
    protected function metaOrderClause(string $key): string
    {
        return 'orderby_'.preg_replace('/[^A-Za-z0-9_]/', '_', $key);
    }

    /**
     * @param  array<int|string, mixed>  $clause
     */
    protected function addMetaClause(array $clause, ?string $name = null): void
    {
        if (! isset($this->queryArgs['meta_query'])) {
            $this->queryArgs['meta_query'] = [
                'relation' => 'AND',
            ];
        }

        if ($name === null) {
            $this->queryArgs['meta_query'][] = $clause;
        } else {
            $this->queryArgs['meta_query'][$name] = $clause;
        }
    }

    /**
     * @param  array<int|string, mixed>  $clause
     */
    protected function addTaxClause(array $clause): void
    {
        if (! isset($this->queryArgs['tax_query'])) {
            $this->queryArgs['tax_query'] = [
                'relation' => 'AND',
            ];
        }

        $this->queryArgs['tax_query'][] = $clause;
    }
}
