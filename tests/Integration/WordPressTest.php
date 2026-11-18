<?php

use App\PostTypes\Event;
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
