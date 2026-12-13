<?php

namespace App\Domain\Magazine;

enum MagazineArticleRole: string
{
    case Featured = 'featured';
    case Highlighted = 'highlighted';
    case Standard = 'standard';
}
