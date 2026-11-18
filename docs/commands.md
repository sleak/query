# Commands

`make:posttype {name}` writes `app/PostTypes/{Name}Type.php` and `app/PostTypes/{Name}.php`.

`make:taxonomy {name}` writes `app/Taxonomies/{Name}Taxonomy.php` and `app/Taxonomies/{Name}.php`.

Both commands prompt for the WordPress registration flags. The text domain comes from `config('query.text_domain')`. Pass `--force` to overwrite.

`query:clear` clears the entity map cache.
