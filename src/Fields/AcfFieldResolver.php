<?php

namespace Sleak\Query\Fields;

use Sleak\Query\Contracts\FieldResolver;

class AcfFieldResolver implements FieldResolver
{
    public function fields(int $id): array
    {
        if (! function_exists('get_fields')) {
            return [];
        }

        $fields = get_fields($id);

        return is_array($fields) ? $fields : [];
    }
}
