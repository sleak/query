# Discovery

The provider scans `query.paths.post_types` and `query.paths.taxonomies` one directory deep. A non-abstract subclass of `Registration\PostType` or `Registration\Taxonomy` is booted, then `#[Entity]` supplies the entity class and the static slug supplies the map key.

`make:posttype Car` writes `app/PostTypes/Cars/PostType.php` and `app/PostTypes/Cars/Car.php`. `make:taxonomy Genre` writes `app/Taxonomies/Genres/Taxonomy.php` and `app/Taxonomies/Genres/Genre.php`. Built-in `Post`, `Page`, `Attachment`, `Category`, and `Tag` stay as files directly in those folders and are listed in `query.builtins`.

Builtins are merged first. A discovered slug replaces a builtin with the same key.

The map is cached for one day under `sleak_query_entity_map` when `query.cache` is true. `query:clear` and `PostFactory::clearCache()` forget it.

Class names are not turned into slugs. `CaseStudy` does not become `casestudy`.

A registration class registers on `init`. When it is built after `init` has fired, for example when Acorn boots after WordPress in a test kernel, it registers at once.

The `register_post_type()` and `register_taxonomy()` arguments come from protected statics on the registration class. `Taxonomy` also has `$show_admin_column`, `$show_in_quick_edit` (both `true`), `$meta_box_cb` (`null` keeps WordPress' term box, `false` removes it) and `$sort`. Any other argument goes in `getArgs()`, which is merged over the statics:

```php
protected function getArgs(): array
{
    return ['show_in_nav_menus' => false];
}
```
