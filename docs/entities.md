# Entities

`PostEntity` and `TermEntity` hydrate a `WP_Post` or `WP_Term`. The theme extends them.

`postType()` and `taxonomy()` read the registry. They throw `UnmappedEntityException` when the class is not in `config('query.builtins')` and no `#[Entity]` registration points at it.

`PostFactory::make()` hydrates from the post map and falls back to the `post` builtin. An unknown type with no builtin returns the raw `WP_Post`. `TermFactory::make()` returns null when the taxonomy is not mapped.

`terms(string $taxonomy)` on a post entity hydrates the term map into a `TermCollection`.
