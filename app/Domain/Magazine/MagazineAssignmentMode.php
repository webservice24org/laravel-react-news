<?php

namespace App\Domain\Magazine;

enum MagazineAssignmentMode: string
{
    case Automatic = 'automatic';
    case Manual = 'manual';
}
