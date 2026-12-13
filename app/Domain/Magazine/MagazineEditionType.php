<?php

namespace App\Domain\Magazine;

enum MagazineEditionType: string
{
    case Weekly = 'weekly';
    case Monthly = 'monthly';
}
