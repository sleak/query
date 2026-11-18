<?php

namespace App\Taxonomies\Topics;

use Sleak\Query\Attributes\Entity;
use Sleak\Query\Registration\Taxonomy as TaxonomyRegistration;

#[Entity(Topic::class)]
class Taxonomy extends TaxonomyRegistration
{
    protected static $taxonomy_slug = 'topic';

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
