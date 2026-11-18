<?php

namespace App\PostTypes;

use Sleak\Query\Attributes\Entity;
use Sleak\Query\Registration\PostType;

#[Entity(Event::class)]
class EventType extends PostType
{
    protected static $post_type_slug = 'event';

    protected function getLabels(): array
    {
        return [];
    }

    protected function getDescription(): string
    {
        return '';
    }

    protected function getColumns(): array
    {
        return [];
    }
}
