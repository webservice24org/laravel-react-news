<?php

namespace App\Domain\Magazine;

enum MagazineEditionStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';
}
