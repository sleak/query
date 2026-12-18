<?php

namespace Sleak\Query\Builders;

use Closure;

/**
 * A nested `tax_query` group. `whereTaxGroup()` passes one to its callback.
 */
final class TaxQueryGroup
{
    /**
     * @var array<int, mixed>
     */
    protected array $clauses = [];

    public function __construct(protected string $relation = 'AND') {}

    /**
     * Add a tax clause to the group.
     *
     * @param  array<int, mixed>|string  $terms
     * @return $this
     */
    public function whereTax(string $taxonomy, array|string $terms, string $field = 'term_id', string $operator = 'IN'): static
    {
        $this->clauses[] = self::clause($taxonomy, $terms, $field, $operator);

        return $this;
    }

    /**
     * Add a nested group whose clauses are joined by `$relation`.
     *
     * @param  Closure(TaxQueryGroup): mixed  $callback
     * @return $this
     */
    public function whereTaxGroup(Closure $callback, string $relation = 'AND'): static
    {
        $group = self::build($callback, $relation);

        if ($group !== null) {
            $this->clauses[] = $group;
        }

        return $this;
    }

    public function isEmpty(): bool
    {
        return $this->clauses === [];
    }

    /**
     * @return array<int|string, mixed>
     */
    public function toArray(): array
    {
        return ['relation' => $this->relation, ...$this->clauses];
    }

    /**
     * Run `$callback` on a new group and return its `tax_query` array, or null when it is empty.
     *
     * @param  Closure(TaxQueryGroup): mixed  $callback
     * @return array<int|string, mixed>|null
     */
    public static function build(Closure $callback, string $relation = 'AND'): ?array
    {
        $group = new self(strtoupper($relation));
        $callback($group);

        return $group->isEmpty() ? null : $group->toArray();
    }

    /**
     * One `tax_query` clause.
     *
     * @param  array<int, mixed>|string  $terms
     * @return array<string, mixed>
     */
    public static function clause(string $taxonomy, array|string $terms, string $field = 'term_id', string $operator = 'IN'): array
    {
        return [
            'taxonomy' => $taxonomy,
            'field' => $field,
            'terms' => is_array($terms) ? $terms : [$terms],
            'operator' => $operator,
        ];
    }
}
