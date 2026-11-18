<?php

return [
    'paths' => [
        'post_types' => function_exists('app_path') ? app_path('PostTypes') : null,
        'taxonomies' => function_exists('app_path') ? app_path('Taxonomies') : null,
    ],

    /*
    | Built-in slugs that WordPress registers itself. The theme points these
    | at its own entity classes so sites can add methods without forking
    | the package. Custom types come from #[Entity] on registration classes.
    */
    'builtins' => [],

    'cache' => true,

    'text_domain' => 'sleak',
];
