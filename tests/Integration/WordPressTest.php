<?php

use App\PostTypes\Event;
use App\Taxonomies\Genre;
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
