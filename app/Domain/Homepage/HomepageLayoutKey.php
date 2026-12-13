<?php

declare(strict_types=1);

namespace App\Domain\Homepage;

enum HomepageLayoutKey: string
{
    case ClassicNews = 'classic-news';
    case MagazineEdition = 'magazine-edition';
    case SimpleMagazine = 'simple-magazine';
}
