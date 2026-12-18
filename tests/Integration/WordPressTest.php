<?php

use App\PostTypes\Event;
use App\Taxonomies\Genre;
use Sleak\Query\Builders\MetaQueryGroup;
use Sleak\Query\Registration\PostType;
use Sleak\Query\Registration\Taxonomy;
use Sleak\Query\Registry\EntityRegistry;

beforeEach(function () {
    if (! getenv('WP_TESTS_DIR')) {
        test()->markTestSkipped('Set WP_TESTS_DIR to run WordPress integration tests.');
    }
});

test('first forces content and paginateIds returns ids', function () {
    EntityRegistry::useMaps([
        'event' => Event::class,
        'post' => Event::class,
    ]);

    if (! post_type_exists('event')) {
        register_post_type('event', ['public' => true]);
    }

    $id = wp_insert_post([
        'post_type' => 'event',
        'post_status' => 'publish',
        'post_title' => 'Launch',
        'post_content' => 'Hello',
    ]);

    expect($id)->toBeInt()->not->toBe(0);

    $first = Event::query()->where('post_status', 'publish')->first();

    expect($first)->not->toBeNull()
        ->and($first->title)->toBe('Launch')
        ->and($first->content)->toContain('Hello');

    $page = Event::query()->paginateIds(10, 1);

    expect($page['ids'])->toContain($id)
        ->and($page['pagination']['total'])->toBeGreaterThan(0);

    expect(Event::query()->count())->toBeGreaterThan(0);
})->group('integration');

test('registration classes built after init register at once', function () {
    expect(did_action('init'))->toBeGreaterThan(0);

    $type = new class extends PostType
    {
        protected static $post_type_slug = 'late_event';

        protected function getLabels(): array
        {
            return [];
        }

        protected function getDescription(): string
        {
            return '';
        }

        protected function getColumns(): array
        {
            return [];
        }
    };

    $taxonomy = new class extends Taxonomy
    {
        protected static $taxonomy_slug = 'late_genre';

        protected static $object_type = ['late_event'];

        protected function getLabels(): array
        {
            return [];
        }

        protected function getDescription(): string
        {
            return '';
        }

        protected function getColumns(): array
        {
            return [];
        }
    };

    expect(post_type_exists('late_event'))->toBeTrue()
        ->and(taxonomy_exists('late_genre'))->toBeTrue();
})->group('integration');

test('terms keep the assigned order with term_order on a sorted taxonomy', function () {
    EntityRegistry::useMaps(['post' => Event::class], ['ranked_country' => Genre::class]);

    register_taxonomy('ranked_country', 'post', ['sort' => true]);

    $ids = array_map(
        fn (string $name) => wp_insert_term($name, 'ranked_country')['term_id'],
        ['Sweden', 'Austria', 'Norway'],
    );

    $post = wp_insert_post(['post_title' => 'Ranked', 'post_status' => 'publish']);
    wp_set_object_terms($post, $ids, 'ranked_country');

    $entity = Event::hydrate(get_post($post));

    expect($entity->terms('ranked_country')->map(fn ($term) => $term->name)->all())
        ->toBe(['Austria', 'Norway', 'Sweden'])
        ->and($entity->terms('ranked_country', 'term_order')->map(fn ($term) => $term->name)->all())
        ->toBe(['Sweden', 'Austria', 'Norway']);
})->group('integration');

test('term queries return a list when WordPress drops terms', function () {
    EntityRegistry::useMaps(['post' => Event::class], ['genre' => Genre::class]);

    register_taxonomy('genre', 'post', ['hierarchical' => true]);

    $empty = wp_insert_term('Aaa empty', 'genre')['term_id'];
    $used = wp_insert_term('Bbb used', 'genre')['term_id'];

    $post = wp_insert_post(['post_title' => 'Tagged', 'post_status' => 'publish']);
    wp_set_object_terms($post, [$used], 'genre');

    $terms = Genre::query()->all(['hide_empty' => true, 'hierarchical' => true]);

    expect(array_is_list($terms->all()))->toBeTrue()
        ->and($terms->map(fn ($term) => $term->id)->all())->not->toContain($empty);
})->group('integration');

test('orderByMeta sorts numerically with a NUMERIC type and leaves out posts without the key', function () {
    EntityRegistry::useMaps(['event' => Event::class]);

    if (! post_type_exists('event')) {
        register_post_type('event', ['public' => true]);
    }

    $ids = [];

    foreach (['Ten' => '10', 'Nine' => '9', 'Hundred' => '100'] as $title => $rank) {
        $ids[$title] = wp_insert_post(['post_type' => 'event', 'post_title' => $title, 'post_status' => 'publish']);
        update_post_meta($ids[$title], 'rank', $rank);
    }

    $unranked = wp_insert_post(['post_type' => 'event', 'post_title' => 'Unranked', 'post_status' => 'publish']);

    $ranked = fn () => Event::query()->set('post__in', [...array_values($ids), $unranked]);

    expect($ranked()->orderByMeta('rank', 'ASC', 'NUMERIC')->all()->map(fn ($post) => $post->title)->all())
        ->toBe(['Nine', 'Ten', 'Hundred'])
        ->and($ranked()->orderByMeta('rank', 'ASC')->all()->map(fn ($post) => $post->title)->all())
        ->toBe(['Ten', 'Hundred', 'Nine']);
})->group('integration');

test('nested meta groups compare dates and keep posts without an end date', function () {
    EntityRegistry::useMaps(['event' => Event::class]);

    if (! post_type_exists('event')) {
        register_post_type('event', ['public' => true]);
    }

    $posts = [
        'Ongoing' => ['end_date' => '20991231'],
        'Ended' => ['end_date' => '20000101'],
        'Open' => ['end_date' => ''],
        'Undated' => [],
    ];

    $ids = [];

    foreach ($posts as $title => $meta) {
        $ids[] = $id = wp_insert_post(['post_type' => 'event', 'post_title' => $title, 'post_status' => 'publish']);

        foreach ($meta as $key => $value) {
            update_post_meta($id, $key, $value);
        }
    }

    $titles = Event::query()
        ->set('post__in', $ids)
        ->whereMetaGroup(fn (MetaQueryGroup $query) => $query
            ->whereMeta('end_date', '20260101', '>=', 'DATE')
            ->whereMeta('end_date', '')
            ->whereMeta('end_date', null, 'NOT EXISTS'), 'OR')
        ->orderBy('title', 'ASC')
        ->all()
        ->map(fn ($post) => $post->title)
        ->all();

    expect($titles)->toBe(['Ongoing', 'Open', 'Undated']);
})->group('integration');

test('whereIn and where on ID filter the posts', function () {
    EntityRegistry::useMaps(['event' => Event::class]);

    if (! post_type_exists('event')) {
        register_post_type('event', ['public' => true]);
    }

    $ids = array_map(
        fn (string $title) => wp_insert_post(['post_type' => 'event', 'post_title' => $title, 'post_status' => 'publish']),
        ['One', 'Two', 'Three'],
    );

    $titles = fn ($query) => $query->orderBy('title', 'ASC')->all()->map(fn ($post) => $post->title)->all();

    expect($titles(Event::query()->whereIn('ID', [$ids[0], $ids[2]])))->toBe(['One', 'Three'])
        ->and($titles(Event::query()->where('ID', $ids[1])))->toBe(['Two'])
        ->and($titles(Event::query()->whereIn('ID', [])))->toBe([]);
})->group('integration');

