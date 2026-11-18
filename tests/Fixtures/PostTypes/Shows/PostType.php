<?php

namespace App\PostTypes\Shows;

use Sleak\Query\Attributes\Entity;
use Sleak\Query\Registration\PostType as PostTypeRegistration;

#[Entity(Show::class)]
class PostType extends PostTypeRegistration
{
    protected static $post_type_slug = 'show';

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
