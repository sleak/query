<?php

namespace Sleak\Query\Exceptions;

use RuntimeException;

class UnmappedEntityException extends RuntimeException
{
    public function __construct(string $entityClass)
    {
        parent::__construct(
            "No slug is registered for [{$entityClass}]. Add it to config('query.builtins') or link it with #[Entity] on a registration class."
        );
    }
}
