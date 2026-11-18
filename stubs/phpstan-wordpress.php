<?php

if (! class_exists('WP_Post')) {
    class WP_Post
    {
        public int $ID = 0;

        public string $post_title = '';

        public string $post_name = '';

        public string $post_content = '';

        public string $post_status = '';

        public string $post_type = '';

        public int|string $post_author = 0;

        public string $post_date = '';

        public string $post_modified = '';

        public int $post_parent = 0;

        public int $menu_order = 0;

        public int $comment_count = 0;

        public string $post_mime_type = '';
    }
}

if (! class_exists('WP_Term')) {
    class WP_Term
    {
        public int $term_id = 0;

        public string $name = '';

        public string $slug = '';

        public string $description = '';

        public int $parent = 0;

        public int $count = 0;

        public string $taxonomy = '';

        public int $term_group = 0;

        public int $term_taxonomy_id = 0;
    }
}

if (! class_exists('WP_Query')) {
    class WP_Query
    {
        public int $found_posts = 0;

        public int $max_num_pages = 0;

        /**
         * @param  array<string, mixed>  $args
         */
        public function __construct(array $args = []) {}

        public function get_posts(): array
        {
            return [];
        }

        public function get(string $key): mixed
        {
            return null;
        }
    }
}

if (! class_exists('WP_Term_Query')) {
    class WP_Term_Query
    {
        /**
         * @param  array<string, mixed>  $args
         */
        public function __construct(array $args = []) {}

        public function get_terms(): mixed
        {
            return [];
        }
    }
}

if (! class_exists('WP_Error')) {
    class WP_Error {}
}

if (! function_exists('get_post')) {
    function get_post(mixed $post = null): mixed
    {
        return null;
    }
}

if (! function_exists('apply_filters')) {
    function apply_filters(string $hook, mixed $value): mixed
    {
        return $value;
    }
}

if (! function_exists('get_the_excerpt')) {
    function get_the_excerpt(mixed $post = null): string
    {
        return '';
    }
}

if (! function_exists('get_the_date')) {
    function get_the_date(string $format = '', mixed $post = null): string
    {
        return '';
    }
}

if (! function_exists('get_post_time')) {
    function get_post_time(string $format = 'U', bool $gmt = false, mixed $post = null): string
    {
        return '';
    }
}

if (! function_exists('get_the_modified_date')) {
    function get_the_modified_date(string $format = '', mixed $post = null): string
    {
        return '';
    }
}

if (! function_exists('get_post_modified_time')) {
    function get_post_modified_time(string $format = 'U', bool $gmt = false, mixed $post = null): string
    {
        return '';
    }
}

if (! function_exists('get_post_thumbnail_id')) {
    function get_post_thumbnail_id(mixed $post = null): int
    {
        return 0;
    }
}

if (! function_exists('get_post_meta')) {
    function get_post_meta(int $postId): array
    {
        return [];
    }
}

if (! function_exists('get_permalink')) {
    function get_permalink(mixed $post = null): string
    {
        return '';
    }
}

if (! function_exists('wp_get_attachment_image_url')) {
    function wp_get_attachment_image_url(int $attachmentId, mixed $size = 'thumbnail'): string|false
    {
        return false;
    }
}

if (! function_exists('wp_get_attachment_image')) {
    function wp_get_attachment_image(int $attachmentId, mixed $size = 'thumbnail', bool $icon = false, array $attr = []): string
    {
        return '';
    }
}

if (! function_exists('wp_get_post_terms')) {
    function wp_get_post_terms(int $postId, string $taxonomy): mixed
    {
        return [];
    }
}

if (! function_exists('is_wp_error')) {
    function is_wp_error(mixed $thing): bool
    {
        return $thing instanceof WP_Error;
    }
}

if (! function_exists('get_userdata')) {
    function get_userdata(int $userId): mixed
    {
        return null;
    }
}

if (! function_exists('get_avatar')) {
    function get_avatar(mixed $id, int $size = 96, string $default = '', string $alt = '', array $args = []): string
    {
        return '';
    }
}

if (! function_exists('date_i18n')) {
    function date_i18n(string $format, mixed $timestamp = false): string
    {
        return '';
    }
}

if (! function_exists('get_option')) {
    function get_option(string $option, mixed $default = false): mixed
    {
        return $default;
    }
}

if (! function_exists('get_term')) {
    function get_term(mixed $term, string $taxonomy = ''): mixed
    {
        return null;
    }
}

if (! function_exists('get_term_link')) {
    function get_term_link(mixed $term, string $taxonomy = ''): string|WP_Error
    {
        return '';
    }
}

if (! function_exists('add_action')) {
    function add_action(string $hook, callable $callback, int $priority = 10, int $acceptedArgs = 1): void {}
}

if (! function_exists('add_filter')) {
    function add_filter(string $hook, callable $callback, int $priority = 10, int $acceptedArgs = 1): void {}
}

if (! function_exists('register_post_type')) {
    function register_post_type(string $postType, array $args = []): void {}
}

if (! function_exists('register_taxonomy')) {
    function register_taxonomy(string $taxonomy, mixed $objectType, array $args = []): void {}
}

if (! function_exists('__')) {
    function __(string $text, string $domain = 'default'): string
    {
        return $text;
    }
}

if (! function_exists('_x')) {
    function _x(string $text, string $context, string $domain = 'default'): string
    {
        return $text;
    }
}

if (! function_exists('get_fields')) {
    function get_fields(mixed $id = null): array|false
    {
        return [];
    }
}
