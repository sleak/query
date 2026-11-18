# Changelog

## Unreleased

- Initial release of the WordPress query layer: `PostEntity`, `TermEntity`, builders, factories, `#[Entity]` discovery, and `make:posttype` / `make:taxonomy`.
- Custom post types and taxonomies are generated in a plural folder (`app/PostTypes/Cars/PostType.php`, `app/Taxonomies/Genres/Taxonomy.php`). Built-in entities stay in the theme.
