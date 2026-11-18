<?php

namespace Sleak\Query\Support;

class PackageConfig
{
    public static function get(string $key, mixed $default = null): mixed
    {
        if (function_exists('config')) {
            return config($key, $default);
        }

        return $default;
    }

    public static function textDomain(): string
    {
        return (string) static::get('query.text_domain', 'sleak');
    }
}
