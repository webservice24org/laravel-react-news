<?php

namespace Database\Seeders;

use App\Models\SocialCardTemplate;
use Illuminate\Database\Seeder;

class SocialCardTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        SocialCardTemplate::create([

            'name' => 'Default News',

            'slug' => 'default-news',

            'width' => 1200,

            'height' => 630,

            'background_type' => 'color',

            'background_color' => '#111827',

            'template_json' => [
                'elements' => [
                    [
                        'type' => 'logo',
                        'x' => 40,
                        'y' => 40,
                        'width' => 140,
                        'height' => 140,
                    ],
                    [
                        'type' => 'title',
                        'x' => 60,
                        'y' => 240,
                        'width' => 650,
                        'fontSize' => 56,
                        'fontWeight' => '700',
                        'color' => '#ffffff',
                    ],
                    [
                        'type' => 'image',
                        'x' => 760,
                        'y' => 50,
                        'width' => 390,
                        'height' => 530,
                    ],
                ],
            ],

        ]);
    }
}
