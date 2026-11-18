<?php

namespace Sleak\Query\Fields;

use Sleak\Query\Contracts\FieldResolver;

class NullFieldResolver implements FieldResolver
{
    public function fields(int $id): array
    {
        return [];
    }
}
