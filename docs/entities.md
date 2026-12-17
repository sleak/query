# Entities

`PostEntity` and `TermEntity` hydrate a `WP_Post` or `WP_Term`. The theme extends them.

`postType()` and `taxonomy()` read the registry. They throw `UnmappedEntityException` when the class is not in `config('query.builtins')` and no `#[Entity]` registration points at it.

`PostFactory::make()` hydrates from the post map and falls back to the `post` builtin. An unknown type with no builtin returns the raw `WP_Post`. `TermFactory::make()` returns null when the taxonomy is not mapped.

`terms(string $taxonomy, string $orderby = 'name')` on a post entity hydrates the term map into a `TermCollection`. The default reads the object term cache, ordered by name. Any other `orderby` (`term_order`, `none`, `term_id`, ...) goes through `wp_get_object_terms()`. `term_order` keeps the order the terms were assigned in only when the taxonomy is registered with `sort => true` (`protected static $sort = true` on the registration class).

Query results (`PostQuery::get()`, `all()` on both builders) are lists. `WP_Term_Query` can drop terms without reindexing, so term results are reindexed.
