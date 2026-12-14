<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Social Card Download Template
    |--------------------------------------------------------------------------
    |
    | Set SOCIAL_CARD_DOWNLOAD_TEMPLATE_SLUG to select an explicit template
    | for this deployment. When blank, the application resolves the template
    | from the request hostname.
    |
    */

    'download_template_slug' => env('SOCIAL_CARD_DOWNLOAD_TEMPLATE_SLUG'),

    /*
    |--------------------------------------------------------------------------
    | Local Development Template
    |--------------------------------------------------------------------------
    |
    | localhost has no brand in its hostname. This setting chooses the local
    | development template and can be changed to another active template slug.
    |
    */

    'local_template_slug' => env(
        'SOCIAL_CARD_LOCAL_TEMPLATE_SLUG',
        'bazarzatkaran-news-card'
    ),
];
