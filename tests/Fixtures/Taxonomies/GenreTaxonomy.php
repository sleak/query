<?php

namespace App\Taxonomies;

use Sleak\Query\Attributes\Entity;
use Sleak\Query\Registration\Taxonomy;

#[Entity(Genre::class)]
class GenreTaxonomy extends Taxonomy
{
    protected static $taxonomy_slug = 'genre';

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
