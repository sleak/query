<?php

namespace Sleak\Query\Builders;

use Closure;

/**
 * A nested `meta_query` group. `whereMetaGroup()` passes one to its callback.
 */
final class MetaQueryGroup
{
    /**
     * @var array<int|string, mixed>
     */
    protected array $clauses = [];

    public function __construct(protected string $relation = 'AND') {}

    /**
     * Add a meta clause to the group. EXISTS and NOT EXISTS omit the value.
     *
     * @return $this
     */
    public function whereMeta(string $key, mixed $value, string $compare = '=', ?string $type = null): static
    {
        $this->clauses[] = self::clause($key, $value, $compare, $type);

        return $this;
    }

    /**
     * Add a nested group whose clauses are joined by `$relation`.
     *
     * @param  Closure(MetaQueryGroup): mixed  $callback
     * @return $this
     */
    public function whereMetaGroup(Closure $callback, string $relation = 'AND'): static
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
     * Run `$callback` on a new group and return its `meta_query` array, or null when it is empty.
     *
     * @param  Closure(MetaQueryGroup): mixed  $callback
     * @return array<int|string, mixed>|null
     */
    public static function build(Closure $callback, string $relation = 'AND'): ?array
    {
        $group = new self(strtoupper($relation));
        $callback($group);

        return $group->isEmpty() ? null : $group->toArray();
    }

    /**
     * One `meta_query` clause. `$type` is the cast WordPress applies (NUMERIC, DATE, DATETIME, ...).
     *
     * @return array<string, mixed>
     */
    public static function clause(string $key, mixed $value, string $compare = '=', ?string $type = null): array
    {
        $clause = [
            'key' => $key,
            'compare' => $compare,
        ];

        if (! in_array(strtoupper($compare), ['EXISTS', 'NOT EXISTS'], true)) {
            $clause['value'] = $value;
        }

        if ($type !== null) {
            $clause['type'] = strtoupper($type);
        }

        return $clause;
    }
}
