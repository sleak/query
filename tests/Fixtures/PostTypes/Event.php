<?php

namespace App\PostTypes;

use Sleak\Query\Builders\PostQueryBuilder;
use Sleak\Query\PostEntity;

class Event extends PostEntity
{
    public static function scopeFeatured(PostQueryBuilder $query): PostQueryBuilder
    {
        return $query->where('featured', true);
    }
}
