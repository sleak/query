# Commands

`make:posttype {name}` writes `app/PostTypes/{Plural}/PostType.php` and `app/PostTypes/{Plural}/{Name}.php`.

`make:taxonomy {name}` writes `app/Taxonomies/{Plural}/Taxonomy.php` and `app/Taxonomies/{Plural}/{Name}.php`.

Both commands prompt for the WordPress registration flags. The text domain comes from `config('query.text_domain')`. Pass `--force` to overwrite.

`query:clear` clears the entity map cache.
