<?php

use App\PostTypes\Event;
use App\Taxonomies\Genre;
use Sleak\Query\Builders\MetaQueryGroup;
use Sleak\Query\Builders\PostQueryBuilder;
use Sleak\Query\Builders\TaxQueryGroup;
use Sleak\Query\Builders\TermQueryBuilder;

test('whereMeta keeps its clause shape without a type', function () {
    $builder = (new PostQueryBuilder(Event::class))->whereMeta('featured', 'yes');

    expect($builder->getQueryArgs()['meta_query'])->toBe([
        'relation' => 'AND',
        ['key' => 'featured', 'compare' => '=', 'value' => 'yes'],
    ]);
});

test('whereMeta sets the type in upper case', function () {
    $builder = (new PostQueryBuilder(Event::class))->whereMeta('price', 10, '>', 'numeric');

    expect($builder->getQueryArgs()['meta_query'][0])->toBe([
        'key' => 'price',
        'compare' => '>',
        'value' => 10,
        'type' => 'NUMERIC',
    ]);
});

test('a date meta within a month compares Ymd values as numbers', function () {
    $builder = (new PostQueryBuilder(Event::class))
        ->whereMeta('start_date', ['20261201', '20261231'], 'BETWEEN', 'NUMERIC');

    expect($builder->getQueryArgs()['meta_query'])->toBe([
        'relation' => 'AND',
        [
            'key' => 'start_date',
            'compare' => 'BETWEEN',
            'value' => ['20261201', '20261231'],
            'type' => 'NUMERIC',
        ],
    ]);
});

test('a date meta on or after today, or empty, is an OR group', function () {
    $builder = (new PostQueryBuilder(Event::class))
        ->where('post_status', 'publish')
        ->whereMetaGroup(fn (MetaQueryGroup $query) => $query
            ->whereMeta('deadline', '2026-12-18', '>=', 'DATE')
            ->whereMeta('deadline', '')
            ->whereMeta('deadline', null, 'NOT EXISTS'), 'or');

    expect($builder->getQueryArgs()['meta_query'])->toBe([
        'relation' => 'AND',
        [
            'relation' => 'OR',
            ['key' => 'deadline', 'compare' => '>=', 'value' => '2026-12-18', 'type' => 'DATE'],
            ['key' => 'deadline', 'compare' => '=', 'value' => ''],
            ['key' => 'deadline', 'compare' => 'NOT EXISTS'],
        ],
    ]);
});

test('groups nest: end date passed, or no end date and start date passed', function () {
    $today = '20261218';

    $builder = (new PostQueryBuilder(Event::class))
        ->whereMetaGroup(fn (MetaQueryGroup $query) => $query
            ->whereMetaGroup(fn (MetaQueryGroup $ended) => $ended
                ->whereMeta('end_date', '', '!=')
                ->whereMeta('end_date', $today, '<', 'NUMERIC'))
            ->whereMetaGroup(fn (MetaQueryGroup $started) => $started
                ->whereMetaGroup(fn (MetaQueryGroup $noEnd) => $noEnd
                    ->whereMeta('end_date', null, 'NOT EXISTS')
                    ->whereMeta('end_date', ''), 'OR')
                ->whereMeta('start_date', $today, '<', 'NUMERIC')), 'OR');

    expect($builder->getQueryArgs()['meta_query'])->toBe([
        'relation' => 'AND',
        [
            'relation' => 'OR',
            [
                'relation' => 'AND',
                ['key' => 'end_date', 'compare' => '!=', 'value' => ''],
                ['key' => 'end_date', 'compare' => '<', 'value' => $today, 'type' => 'NUMERIC'],
            ],
            [
                'relation' => 'AND',
                [
                    'relation' => 'OR',
                    ['key' => 'end_date', 'compare' => 'NOT EXISTS'],
                    ['key' => 'end_date', 'compare' => '=', 'value' => ''],
                ],
                ['key' => 'start_date', 'compare' => '<', 'value' => $today, 'type' => 'NUMERIC'],
            ],
        ],
    ]);
});

test('an empty group adds nothing', function () {
    $builder = (new PostQueryBuilder(Event::class))
        ->whereMetaGroup(fn (MetaQueryGroup $query) => null)
        ->whereTaxGroup(fn (TaxQueryGroup $query) => null);

    expect($builder->getQueryArgs())->toBe([]);
});

test('orderByMeta orders by a named EXISTS clause beside other conditions', function () {
    $builder = (new PostQueryBuilder(Event::class))
        ->whereMeta('featured', 'yes')
        ->orderByMeta('start-date', 'asc', 'numeric');

    $args = $builder->getQueryArgs();

    expect($args['meta_query'])->toBe([
        'relation' => 'AND',
        ['key' => 'featured', 'compare' => '=', 'value' => 'yes'],
        'orderby_start_date' => ['key' => 'start-date', 'compare' => 'EXISTS', 'type' => 'NUMERIC'],
    ])
        ->and($args['orderby'])->toBe(['orderby_start_date' => 'ASC'])
        ->and($args)->not->toHaveKey('order');
});

test('orderByMeta keeps an earlier orderBy first and orderBy then adds to the list', function () {
    $builder = (new PostQueryBuilder(Event::class))
        ->orderBy('menu_order title', 'asc')
        ->orderByMeta('start_date', 'DESC')
        ->orderBy('date');

    expect($builder->getQueryArgs()['orderby'])->toBe([
        'menu_order' => 'ASC',
        'title' => 'ASC',
        'orderby_start_date' => 'DESC',
        'date' => 'DESC',
    ]);
});

test('orderBy after orderByMeta adds each field of a multi-field order', function () {
    $builder = (new PostQueryBuilder(Event::class))
        ->orderByMeta('start_date', 'DESC')
        ->orderBy('menu_order  title', 'asc');

    expect($builder->getQueryArgs()['orderby'])->toBe([
        'orderby_start_date' => 'DESC',
        'menu_order' => 'ASC',
        'title' => 'ASC',
    ]);
});

test('orderByMeta keeps keys that sanitize to the same clause name apart', function () {
    $builder = (new PostQueryBuilder(Event::class))
        ->orderByMeta('event-date', 'DESC')
        ->orderByMeta('event_date')
        ->orderByMeta('event-date', 'ASC');

    $args = $builder->getQueryArgs();

    expect($args['meta_query']['orderby_event_date']['key'])->toBe('event-date')
        ->and($args['meta_query']['orderby_event_date_2']['key'])->toBe('event_date')
        ->and($args['orderby'])->toBe([
            'orderby_event_date' => 'ASC',
            'orderby_event_date_2' => 'ASC',
        ]);
});

test('orderBy still replaces the order without orderByMeta', function () {
    $builder = (new PostQueryBuilder(Event::class))->orderBy('date')->orderBy('title', 'asc');

    expect($builder->getQueryArgs())->toMatchArray(['orderby' => 'title', 'order' => 'ASC']);
});

test('term orderByMeta sets a single order by the clause name', function () {
    $builder = (new TermQueryBuilder(Genre::class))
        ->orderBy('name')
        ->orderByMeta('position', 'asc', 'NUMERIC');

    $args = $builder->getQueryArgs();

    expect($args['meta_query']['orderby_position'])->toBe(['key' => 'position', 'compare' => 'EXISTS', 'type' => 'NUMERIC'])
        ->and($args['orderby'])->toBe('orderby_position')
        ->and($args['order'])->toBe('ASC');
});

test('whereTaxGroup nests tax clauses', function () {
    $builder = (new PostQueryBuilder(Event::class))
        ->whereTax('category', 'news', 'slug')
        ->whereTaxGroup(fn (TaxQueryGroup $query) => $query
            ->whereTax('genre', [3, 4])
            ->whereTaxGroup(fn (TaxQueryGroup $nested) => $nested
                ->whereTax('genre', [5])
                ->whereTax('post_tag', 'featured', 'slug')), 'OR');

    expect($builder->getQueryArgs()['tax_query'])->toBe([
        'relation' => 'AND',
        ['taxonomy' => 'category', 'field' => 'slug', 'terms' => ['news'], 'operator' => 'IN'],
        [
            'relation' => 'OR',
            ['taxonomy' => 'genre', 'field' => 'term_id', 'terms' => [3, 4], 'operator' => 'IN'],
            [
                'relation' => 'AND',
                ['taxonomy' => 'genre', 'field' => 'term_id', 'terms' => [5], 'operator' => 'IN'],
                ['taxonomy' => 'post_tag', 'field' => 'slug', 'terms' => ['featured'], 'operator' => 'IN'],
            ],
        ],
    ]);
});
