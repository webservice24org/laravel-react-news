<?php

namespace App\Domain\Magazine;

use InvalidArgumentException;

final readonly class MagazineArticleAssignment
{
    public function __construct(
        public int $newsPostId,
        public MagazineArticleRole $role,
        public int $position,
    ) {
        if ($newsPostId < 1 || $position < 1 || $position > 4294967295) {
            throw new InvalidArgumentException('Invalid article assignment identity or position.');
        }
    }
}
