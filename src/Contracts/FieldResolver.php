<?php

namespace Sleak\Query\Contracts;

interface FieldResolver
{
    /**
     * Field values for a post or term, keyed by field name.
     *
     * @return array<string, mixed>
     */
    public function fields(int $id): array;
}
