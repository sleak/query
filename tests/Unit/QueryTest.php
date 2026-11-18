<?php

use App\PostTypes\Event;
use App\PostTypes\Ghost;
use App\PostTypes\Post;
use App\PostTypes\Shows\Show;
use App\Taxonomies\Genre;
use App\Taxonomies\Topics\Topic;
use Sleak\Query\Builders\PostQueryBuilder;
use Sleak\Query\Builders\TermQueryBuilder;
use Sleak\Query\Collections\PostCollection;
use Sleak\Query\Contracts\FieldResolver;
use Sleak\Query\Exceptions\UnmappedEntityException;
use Sleak\Query\Fields\AcfFieldResolver;
use Sleak\Query\Fields\NullFieldResolver;
use Sleak\Query\Registry\EntityRegistry;
use Sleak\Query\TermEntity;

test('whereMeta omits the value for EXISTS', function () {
    $builder = new PostQueryBuilder(Event::class);

    $builder->whereMeta('featured', null, 'EXISTS');

    expect($builder->getQueryArgs()['meta_query'][0])->toBe([
        'key' => 'featured',
        'compare' => 'EXISTS',
    ]);
});

test('post fields and meta take different where paths', function () {
    $builder = (new PostQueryBuilder(Event::class))
        ->where('post_status', 'publish')
        ->whereIn('ID', [1, 2])
        ->where('featured', 'yes');

    $args = $builder->getQueryArgs();

    expect($args['post_status'])->toBe('publish')
        ->and($args['ID'])->toBe([1, 2])
        ->and($args['meta_query'][0]['key'])->toBe('featured')
        ->and($args['meta_query'][0]['value'])->toBe('yes');
});

test('whereTax builds a tax query', function () {
    $builder = (new PostQueryBuilder(Event::class))->whereTax('category', [3], 'term_id', 'IN');

    expect($builder->getQueryArgs()['tax_query'][0])->toMatchArray([
        'taxonomy' => 'category',
        'field' => 'term_id',
        'terms' => [3],
        'operator' => 'IN',
    ]);
});

test('scopes are forwarded to the entity', function () {
    $builder = Event::query()->featured();

    expect($builder)->toBeInstanceOf(PostQueryBuilder::class)
        ->and($builder->getQueryArgs()['meta_query'][0]['key'])->toBe('featured');
});

test('term limit uses number', function () {
    $builder = (new TermQueryBuilder(Genre::class))->limit(5)->where('slug', 'news');

    expect($builder->getQueryArgs()['number'])->toBe(5)
        ->and($builder->getQueryArgs()['slug'])->toBe('news');
});

test('post collection paginates without wordpress', function () {
    $page = (new PostCollection([1, 2, 3, 4, 5]))->paginate(2, 2);

    expect($page->items())->toBe([3, 4])
        ->and($page->total())->toBe(5);
});

test('discovery maps a flat registration class and throws when unmapped', function () {
    EntityRegistry::clear();

    expect(Event::postType())->toBe('event')
        ->and(Show::postType())->toBe('show')
        ->and(Genre::taxonomy())->toBe('genre')
        ->and(Topic::taxonomy())->toBe('topic')
        ->and(EntityRegistry::postClass('post'))->toBe(Post::class);

    Event::flushTypeCache();
    EntityRegistry::clear();

    expect(fn () => Ghost::postType())->toThrow(UnmappedEntityException::class);
});

test('hierarchy stops on an empty value', function () {
    $child = new class(['id' => 2, 'parent' => 0, 'taxonomy' => 'genre']) extends TermEntity {};

    expect($child->isParent())->toBeTrue()
        ->and($child->resolveFromHierarchy(fn () => ''))->toBeNull()
        ->and($child->resolveFromHierarchy(fn () => 'cover'))->toBe('cover');
});

test('field resolvers return arrays', function () {
    expect((new NullFieldResolver)->fields(1))->toBe([])
        ->and((new AcfFieldResolver)->fields(1))->toBe([])
        ->and(app(FieldResolver::class))->toBeInstanceOf(NullFieldResolver::class);
});
