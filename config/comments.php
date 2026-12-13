<?php

use App\Models\User;
use RyanChandler\Comments\Models\Comment;

return [

    'model' => Comment::class,

    /** @phpstan-ignore-next-line */
    'user' => User::class,

];
