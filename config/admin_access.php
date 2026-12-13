<?php

return [
    'permissions' => [
        'dashboard.view',
        'users.manage',
        'news.manage',
        'news.manage.all',
        'news.manage.own',
        'taxonomy.manage',
        'videos.manage',
        'comments.moderate',
        'locations.manage',
        'frontend.manage',
        'magazine.manage',
        'analytics.view',
        'settings.manage',
        'ads.manage',
        'pages.manage',
        'seo.manage',
        'system.manage',
    ],

    'roles' => [
        'Admin' => [
            'dashboard.view',
            'users.manage',
            'news.manage',
            'news.manage.all',
            'taxonomy.manage',
            'videos.manage',
            'comments.moderate',
            'locations.manage',
            'frontend.manage',
            'magazine.manage',
            'analytics.view',
            'settings.manage',
            'ads.manage',
            'pages.manage',
            'seo.manage',
            'system.manage',
        ],
        'Editor' => [
            'dashboard.view',
            'news.manage',
            'news.manage.all',
            'taxonomy.manage',
            'videos.manage',
            'comments.moderate',
            'magazine.manage',
            'pages.manage',
        ],
        'Seo Expert' => [
            'dashboard.view',
            'analytics.view',
            'seo.manage',
        ],
        'Reporter' => [
            'dashboard.view',
            'news.manage',
            'news.manage.own',
        ],
        'Subscriber' => [
            'dashboard.view',
        ],
    ],

    'route_permissions' => [
        'dashboard' => 'dashboard.view',
        'admin.system.cache.clear' => 'system.manage',
        'admin.dashboard' => 'dashboard.view',

        'admin.users.' => 'users.manage',

        'admin.news-posts.' => 'news.manage',
        'admin.uploads.' => 'news.manage',

        'admin.categories.' => 'taxonomy.manage',
        'admin.subcategories.' => 'taxonomy.manage',
        'admin.tags.' => 'taxonomy.manage',

        'admin.news-comments.analytics' => 'analytics.view',
        'admin.news-comments.analytics.' => 'analytics.view',
        'admin.news-comments.' => 'comments.moderate',

        'admin.video-posts.' => 'videos.manage',
        'admin.video-categories.' => 'videos.manage',

        'admin.divisions.' => 'locations.manage',
        'admin.districts.' => 'locations.manage',
        'admin.upazilas.' => 'locations.manage',
        'admin.unions.' => 'locations.manage',

        'admin.homepage-builder' => 'frontend.manage',
        'admin.homepage-builder.' => 'frontend.manage',
        'admin.homepage-designs.' => 'frontend.manage',
        'admin.header-designs.' => 'frontend.manage',
        'admin.lead-designs.' => 'frontend.manage',
        'admin.menus' => 'frontend.manage',
        'admin.menus.' => 'frontend.manage',
        'admin.logos.' => 'frontend.manage',
        'admin.frontend-settings.' => 'frontend.manage',
        'admin.fallback-image.' => 'frontend.manage',

        'admin.magazine-editions.' => 'magazine.manage',
        'admin.magazine-workspace.' => 'magazine.manage',

        'admin.authors.analytics' => 'analytics.view',
        'admin.analytics-config.' => 'analytics.view',
        'admin.analytics.dashboard' => 'analytics.view',
        'admin.pro.analytics.dashboard' => 'analytics.view',

        'admin.advertisements.' => 'ads.manage',

        'admin.office-info.' => 'settings.manage',
        'admin.mail-config.' => 'settings.manage',
        'admin.social-connections.' => 'settings.manage',

        'admin.pages.' => 'pages.manage',

        'admin.settings.seo' => 'seo.manage',
        'admin.settings.seo.' => 'seo.manage',
        'admin.social-card-templates.' => 'seo.manage',
    ],
];
