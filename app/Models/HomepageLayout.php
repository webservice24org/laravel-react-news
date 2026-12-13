<?php

namespace App\Models;

use App\Domain\Homepage\HomepageLayoutStatus;
use Illuminate\Database\Eloquent\Model;

class HomepageLayout extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'status' => HomepageLayoutStatus::class,
            'settings' => 'array',
        ];
    }
}
