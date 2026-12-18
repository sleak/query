<?php

namespace Sleak\Query\Builders;

use BadMethodCallException;
use Sleak\Query\Collections\TermCollection;
use Sleak\Query\Concerns\BuildsQueryArgs;
use Sleak\Query\TermEntity;
use WP_Term;
use WP_Term_Query;

class TermQueryBuilder
{
    use BuildsQueryArgs;

    protected string $modelClass;

    /**
     * @param  class-string<TermEntity>  $modelClass
     */
    public function __construct(string $modelClass)
    {
        $this->modelClass = $modelClass;
    }

    /**
     * @return $this
     */
    public function where(string $key, mixed $value, string $compare = '=')
    {
        $termFields = ['term_id', 'name', 'slug', 'term_group', 'term_taxonomy_id', 'taxonomy', 'description', 'parent', 'count'];

        if (in_array($key, $termFields, true)) {
            switch ($key) {
                case 'term_id':
                    $this->queryArgs['include'] = is_array($value) ? $value : [$value];
                    break;
                case 'name':
                    $this->queryArgs['name'] = $value;
                    break;
                case 'slug':
                    $this->queryArgs['slug'] = $value;
                    break;
                case 'parent':
                    $this->queryArgs['parent'] = $value;
                    break;
                case 'taxonomy':
                    $this->queryArgs['taxonomy'] = $value;
                    break;
                case 'description':
                    $this->queryArgs['search'] = $value;
                    break;
                case 'count':
                    break;
                default:
                    $this->queryArgs[$key] = $value;
                    break;
            }
        } else {
            return $this->whereMeta($key, $value, $compare);
        }

        return $this;
    }

    /**
     * @param  array<int, mixed>  $values
     * @return $this
     */
    public function whereIn(string $key, array $values)
    {
        $termFields = ['term_id', 'name', 'slug', 'term_group', 'term_taxonomy_id', 'taxonomy', 'description', 'parent', 'count'];

        if (in_array($key, $termFields, true)) {
            switch ($key) {
                case 'term_id':
                    $this->queryArgs['include'] = $values;
                    break;
                case 'slug':
                    $this->queryArgs['slug'] = $values;
                    break;
                case 'parent':
                    $this->queryArgs['parent'] = $values;
                    break;
                default:
                    $this->queryArgs[$key] = $values;
                    break;
            }
        } else {
            return $this->whereMeta($key, $values, 'IN');
        }

        return $this;
    }

    /**
     * @return $this
     */
    public function limit(int $limit)
    {
        $this->queryArgs['number'] = $limit;

        return $this;
    }

    /**
     * Order by a meta value. `WP_Term_Query` takes a single order, so this
     * replaces any earlier order. Terms without the key are left out.
     *
     * @return $this
     */
    public function orderByMeta(string $key, string $order = 'ASC', ?string $type = null)
    {
        $clause = $this->metaOrderClause($key);

        $this->addMetaClause(MetaQueryGroup::clause($key, null, 'EXISTS', $type), $clause);

        $this->queryArgs['orderby'] = $clause;
        $this->queryArgs['order'] = strtoupper($order);

        return $this;
    }

    /**
     * @param  array<string, mixed>  $args
     */
    public function all(array $args = []): TermCollection
    {
        $terms = $this->termsFrom($this->buildQuery($args));

        $hydrated = array_map(function ($term) {
            return $this->hydrate($term);
        }, $terms);

        return new TermCollection($hydrated);
    }

    public function first(): ?TermEntity
    {
        $terms = $this->termsFrom($this->buildQuery(['number' => 1]));

        return $terms === [] ? null : $this->hydrate($terms[0]);
    }

    /**
     * @return array{data: array<int, TermEntity>, pagination: array<string, mixed>}
     */
    public function paginate(int $perPage = 10, int $page = 1): array
    {
        $savedQueryArgs = $this->queryArgs;

        $query = $this->buildQuery([
            'number' => $perPage,
            'offset' => ($page - 1) * $perPage,
        ]);

        $terms = $this->termsFrom($query);

        $this->queryArgs = $savedQueryArgs;
        $countQuery = $this->buildQuery(['fields' => 'count']);
        $total = $countQuery->get_terms();
        $total = is_wp_error($total) ? 0 : (int) $total;
        $totalPages = $perPage > 0 ? (int) ceil($total / $perPage) : 0;

        return [
            'data' => array_map(function ($term) {
                return $this->hydrate($term);
            }, $terms),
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
        $savedQueryArgs = $this->queryArgs;
        $query = $this->buildQuery(['fields' => 'count']);
        $result = $query->get_terms();
        $this->queryArgs = $savedQueryArgs;

        return is_wp_error($result) ? 0 : (int) $result;
    }

    /**
     * @param  array<string, mixed>  $args
     */
    protected function buildQuery(array $args = []): WP_Term_Query
    {
        $modelClass = $this->modelClass;
        $taxonomy = $modelClass::taxonomy();

        $defaults = [
            'taxonomy' => $taxonomy,
            'hide_empty' => false,
            'number' => 0,
        ];

        $metaQuery = null;

        if (isset($this->queryArgs['meta_query'])) {
            $metaQuery = $this->queryArgs['meta_query'];
            unset($this->queryArgs['meta_query']);
        }

        $mergedArgs = array_merge($defaults, $this->queryArgs, $args);

        if (isset($mergedArgs['posts_per_page']) && ! isset($mergedArgs['number'])) {
            $mergedArgs['number'] = $mergedArgs['posts_per_page'];
            unset($mergedArgs['posts_per_page']);
        }

        if ($metaQuery) {
            $mergedArgs['meta_query'] = $metaQuery;
        }

        $this->queryArgs = [];

        return new WP_Term_Query($mergedArgs);
    }

    /**
     * WP_Term_Query can unset terms it filters out (for example empty terms in a
     * hierarchical query), so the result is reindexed into a list.
     *
     * @return list<WP_Term>
     */
    protected function termsFrom(WP_Term_Query $query): array
    {
        $terms = $query->get_terms();

        if (is_wp_error($terms) || ! is_array($terms)) {
            return [];
        }

        return array_values($terms);
    }

    protected function hydrate(WP_Term $term): TermEntity
    {
        $modelClass = $this->modelClass;

        return $modelClass::hydrate($term);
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
}
