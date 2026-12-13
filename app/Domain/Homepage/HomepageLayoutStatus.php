<?php

declare(strict_types=1);

namespace App\Domain\Homepage;

enum HomepageLayoutStatus: string
{
    case Draft = 'draft';
    case Ready = 'ready';
}
