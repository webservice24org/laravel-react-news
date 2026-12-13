<?php

declare(strict_types=1);

namespace App\Domain\Homepage;

enum HomepageLayoutCapability: string
{
    case Builder = 'builder';
    case LeadDesign = 'lead-design';
    case EditionSelector = 'edition-selector';
    case Advertisements = 'advertisements';
}
