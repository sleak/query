<?php

namespace Sleak\Query\Events;

use Sleak\Query\Registration\PostType;

class PostTypeRegistered
{
    public function __construct(
        public PostType $postType
    ) {}
}
