# Changelog

## Unreleased

## 1.3.0 - 2026-12-18

- `whereMeta()` takes a fourth `$type` argument, the cast WordPress compares with (`NUMERIC`, `DATE`, ...).
- `whereMetaGroup()` and `whereTaxGroup()` add nested `meta_query` and `tax_query` groups joined by `AND` or `OR`.
- `orderByMeta()` orders by a named meta clause. On posts it combines with `orderBy()` into a list of orders.
- `where()` and `whereIn()` on `ID`, `post_author`, `post_name`, `post_title` and `post_parent` set the `WP_Query` argument that reads them (`p`, `post__in`, `author__in`, ...). `whereIn('ID', ...)` used to set `ID`, which `WP_Query` ignores, so it did not filter. `whereIn()` with no values matches no posts.

## 1.2.0 - 2026-12-17

- Post types and taxonomies register at once when their registration class is built after `init` has fired.
- `Taxonomy` has `$show_admin_column`, `$show_in_quick_edit`, `$meta_box_cb` and `$sort` statics. The first two still default to `true`.
- `PostType` and `Taxonomy` merge `getArgs()` over the statics, for any other registration argument.
- `PostEntity::terms()` takes an `orderby`. `term_order` keeps the assigned order on a taxonomy registered with `sort => true`.
- Term query results are lists. `WP_Term_Query` could leave gaps in the keys, and `first()` could read a key that was not there.

## 1.1.1 - 2026-12-02

- The release skill lives in `.agents/skills`. Claude Code reads it through `.claude/skills`.

## 1.1.0 - 2026-12-02

- PHP 8.4 is the only supported version.
- Tests run on Pest 5.3. The WordPress suite installs PHPUnit polyfills 4.0.0 beside Composer, because that release rejects PHPUnit 13.

## 1.0.2 - 2026-11-30

- Requires PHP 8.3 and Laravel 13, which Acorn 6 already requires. `sleak/support` is installed from Packagist, with no path repository.
- Shared bug and feature-request templates, Dependabot, and a release workflow on `v*` tags.
- The WordPress integration suite boots WordPress before Laravel's translation helper.

## 1.0.1 - 2026-11-30

- `PostEntity` and `TermEntity`, query builders, factories, and `#[Entity]` discovery.
- `make:posttype` and `make:taxonomy` generate a plural folder. Built-in entities stay in the theme.
- Excerpts, fields, and meta load on first read. The entity registry is cached for the request.
