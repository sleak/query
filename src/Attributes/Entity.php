<?php

namespace Sleak\Query\Attributes;

#[\Attribute(\Attribute::TARGET_CLASS)]
class Entity
{
    public function __construct(
        public string $entityClass
    ) {}
}
