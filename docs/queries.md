# Queries

`whereMeta()`, `whereTax()` and their groups build WordPress' own `meta_query` and `tax_query` arrays. Nothing is added to the SQL by filters, so every condition is one `WP_Query` (or `WP_Term_Query`) understands.

## Meta conditions

`whereMeta(string $key, mixed $value, string $compare = '=', ?string $type = null)` adds a clause to the top-level `meta_query`, whose relation is `AND`. `EXISTS` and `NOT EXISTS` omit the value. `$type` is the cast WordPress compares with: `NUMERIC`, `DATE`, `DATETIME`, `TIME`, `CHAR`, `DECIMAL`, `SIGNED`, `UNSIGNED` or `BINARY`.

ACF date pickers store `Ymd`. Compare those as `NUMERIC`:

```php
Event::query()->whereMeta('start_date', ['20261201', '20261231'], 'BETWEEN', 'NUMERIC');
```

## Groups

`whereMetaGroup(Closure $callback, string $relation = 'AND')` adds a nested group. The callback gets a `MetaQueryGroup` with the same `whereMeta()` and `whereMetaGroup()`, and its clauses are joined by `$relation` (`AND` or `OR`). Groups nest to any depth. An empty group adds nothing.

A date on or after today, or empty:

```php
use Sleak\Query\Builders\MetaQueryGroup;

Call::query()->whereMetaGroup(fn (MetaQueryGroup $query) => $query
    ->whereMeta('deadline', date('Y-m-d'), '>=', 'DATE')
    ->whereMeta('deadline', '')
    ->whereMeta('deadline', null, 'NOT EXISTS'), 'OR');
```

An end date that has passed, or no end date and a start date that has passed:

```php
$today = date('Ymd');

Event::query()->whereMetaGroup(fn (MetaQueryGroup $query) => $query
    ->whereMetaGroup(fn (MetaQueryGroup $ended) => $ended
        ->whereMeta('end_date', '', '!=')
        ->whereMeta('end_date', $today, '<', 'NUMERIC'))
    ->whereMetaGroup(fn (MetaQueryGroup $started) => $started
        ->whereMetaGroup(fn (MetaQueryGroup $noEnd) => $noEnd
            ->whereMeta('end_date', null, 'NOT EXISTS')
            ->whereMeta('end_date', ''), 'OR')
        ->whereMeta('start_date', $today, '<', 'NUMERIC')), 'OR');
```

An empty string cast to `NUMERIC` is `0`, so `end_date < today` also matches an empty end date. The `!= ''` clause keeps those out of the first branch.

`whereTaxGroup()` does the same for `tax_query`, with a `TaxQueryGroup` that has `whereTax()` and `whereTaxGroup()`.

## Ordering by meta

`orderByMeta(string $key, string $order = 'ASC', ?string $type = null)` adds a named `meta_query` clause, `orderby_{key}`, that checks the key `EXISTS`, and orders by that clause. Entries without the key are left out. It combines with other meta conditions. Characters other than letters, digits and `_` become `_` in the name. Two keys that end up with the same name, such as `event-date` and `event_date`, get `orderby_event_date` and `orderby_event_date_2`.

On posts the order becomes a list, so several orders apply in the order they are called. An earlier `orderBy()` stays first, and an `orderBy()` after `orderByMeta()` adds the next order instead of replacing it. A multi-field `orderBy('menu_order title')` adds each field:

```php
Event::query()
    ->orderByMeta('start_date', 'ASC', 'NUMERIC')
    ->orderBy('title', 'ASC');
```

`WP_Term_Query` takes a single order, so on terms `orderByMeta()` replaces the order.

Distinct value lists and ordering empty values last are not `WP_Query` features and are not part of the builder.

## Post fields

On posts, `where()` and `whereIn()` with a post column set the `WP_Query` argument for it, and any other key becomes a meta clause. `ID` becomes `p` or `post__in`, `post_author` becomes `author` or `author__in`, `post_name` becomes `name` or `post_name__in`, `post_title` becomes `title`, and `post_parent` takes `post_parent__in` for a list. `post_status` and `post_type` take a single value or a list as they are. `whereIn()` with an empty list matches no posts, where WordPress would read an empty `post__in` as no restriction.

```php
Event::query()->whereIn('ID', $ids)->all();
```
