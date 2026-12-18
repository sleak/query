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
use Sleak\Query\PostEntity;
use Sleak\Query\Registration\PostType;
use Sleak\Query\Registration\Taxonomy;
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
        ->and($args['post__in'])->toBe([1, 2])
        ->and($args)->not->toHaveKey('ID')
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

test('excerpt and fields stay unloaded until they are read', function () {
    $entity = new class(['id' => 9, 'title' => 'Card']) extends PostEntity {};
    $attributes = new ReflectionProperty($entity, 'attributes');
    $excerptResolved = new ReflectionProperty($entity, 'excerptResolved');
    $fieldsResolved = new ReflectionProperty($entity, 'fieldsResolved');

    expect($attributes->getValue($entity))->not->toHaveKey('excerpt')
        ->and($attributes->getValue($entity))->not->toHaveKey('fields')
        ->and($excerptResolved->getValue($entity))->toBeFalse()
        ->and($fieldsResolved->getValue($entity))->toBeFalse();

    expect($entity->excerpt)->toBe('')
        ->and($excerptResolved->getValue($entity))->toBeTrue()
        ->and($fieldsResolved->getValue($entity))->toBeFalse();

    expect($entity->fields)->toBeNull()
        ->and($fieldsResolved->getValue($entity))->toBeTrue()
        ->and($entity->toArray())->toHaveKey('excerpt');

    $skipped = new class(['id' => 10]) extends PostEntity {};
    (new ReflectionProperty($skipped, 'withFields'))->setValue($skipped, false);
    (new ReflectionProperty($skipped, 'withMeta'))->setValue($skipped, false);

    expect($skipped->fields)->toBeNull()
        ->and((new ReflectionProperty($skipped, 'fieldsResolved'))->getValue($skipped))->toBeFalse()
        ->and($skipped->toArray())->not->toHaveKey('fields')
        ->and($skipped->toArray())->toHaveKey('excerpt');
});

test('discovery reuses the cached registration classes', function () {
    config(['query.cache' => true]);
    EntityRegistry::clear();

    expect(Event::postType())->toBe('event');

    (new ReflectionProperty(EntityRegistry::class, 'map'))->setValue(null, null);
    (new ReflectionProperty(EntityRegistry::class, 'booted'))->setValue(null, false);
    Event::flushTypeCache();

    config([
        'query.paths.post_types' => '/missing/post-types',
        'query.paths.taxonomies' => '/missing/taxonomies',
    ]);

    EntityRegistry::discover();

    expect(Event::postType())->toBe('event')
        ->and(Show::postType())->toBe('show')
        ->and(Genre::taxonomy())->toBe('genre');

    EntityRegistry::clear();
});

test('taxonomy arguments come from the statics and getArgs', function () {
    $defaults = new class extends Taxonomy
    {
        protected static $taxonomy_slug = 'genre';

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

        public function args(): array
        {
            return $this->registrationArgs();
        }
    };

    expect($defaults->args())
        ->toMatchArray(['show_admin_column' => true, 'show_in_quick_edit' => true, 'meta_box_cb' => null])
        ->not->toHaveKey('sort');

    $fixed = new class extends Taxonomy
    {
        protected static $taxonomy_slug = 'country';

        protected static $show_admin_column = false;

        protected static $show_in_quick_edit = false;

        protected static $meta_box_cb = false;

        protected static $sort = true;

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

        protected function getArgs(): array
        {
            return ['show_in_nav_menus' => false, 'public' => false];
        }

        public function args(): array
        {
            return $this->registrationArgs();
        }
    };

    expect($fixed->args())->toMatchArray([
        'show_admin_column' => false,
        'show_in_quick_edit' => false,
        'meta_box_cb' => false,
        'sort' => true,
        'show_in_nav_menus' => false,
        'public' => false,
    ]);
});

test('post type getArgs is merged over the statics', function () {
    $type = new class extends PostType
    {
        protected static $post_type_slug = 'event';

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

        protected function getArgs(): array
        {
            return ['public' => true, 'template' => [['core/paragraph']]];
        }

        public function args(): array
        {
            return $this->registrationArgs();
        }
    };

    expect($type->args())
        ->toMatchArray(['public' => true, 'template' => [['core/paragraph']]])
        ->and($type->args()['supports'])->toBe(['title', 'revisions']);
});

test('post fields map to the WP_Query arguments that read them', function () {
    $single = (new PostQueryBuilder(Event::class))
        ->where('ID', 5)
        ->where('post_author', 2)
        ->where('post_name', 'launch')
        ->where('post_title', 'Launch')
        ->where('post_parent', 9)
        ->getQueryArgs();

    $lists = (new PostQueryBuilder(Event::class))
        ->whereIn('ID', [3 => 5, 4 => 6])
        ->whereIn('post_author', [2])
        ->whereIn('post_name', ['launch'])
        ->whereIn('post_parent', [9])
        ->whereIn('post_status', ['publish', 'draft'])
        ->getQueryArgs();

    expect($single)->toBe(['p' => 5, 'author' => 2, 'name' => 'launch', 'title' => 'Launch', 'post_parent' => 9])
        ->and($lists)->toBe([
            'post__in' => [5, 6],
            'author__in' => [2],
            'post_name__in' => ['launch'],
            'post_parent__in' => [9],
            'post_status' => ['publish', 'draft'],
        ]);
});

test('whereIn with no values matches no posts', function () {
    $args = (new PostQueryBuilder(Event::class))->whereIn('post_author', [])->getQueryArgs();

    expect($args)->toBe(['post__in' => [0]]);
});
