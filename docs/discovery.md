# Discovery

The provider scans `query.paths.post_types` and `query.paths.taxonomies` at depth 0. A non-abstract subclass of `Registration\PostType` or `Registration\Taxonomy` is booted, then `#[Entity]` supplies the entity class and the static slug supplies the map key.

Builtins are merged first. A discovered slug replaces a builtin with the same key.

The map is cached for one day under `sleak_query_entity_map` when `query.cache` is true. `query:clear` and `PostFactory::clearCache()` forget it.

Class names are not turned into slugs. `CaseStudy` does not become `casestudy`.
