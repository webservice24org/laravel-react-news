<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $document = [
            'canvas' => ['width' => 1080, 'height' => 1080],
            'background' => [
                'type' => 'image',
                'color' => '#c40000',
                'image' => '/images/social-cards/dhaka71-template.jpg',
            ],
            'elements' => [
                [
                    'id' => 'dhaka71-featured-image',
                    'type' => 'image',
                    'variable' => 'featured_image',
                    'text' => '',
                    'x' => 56,
                    'y' => 122,
                    'width' => 968,
                    'height' => 611,
                    'color' => '#ffffff',
                    'background' => 'transparent',
                    'fontSize' => 0,
                    'radius' => 0,
                    'borderRadius' => '0 180px 0 180px',
                ],
                [
                    'id' => 'dhaka71-news-title',
                    'type' => 'title',
                    'variable' => 'title',
                    'text' => '',
                    'x' => 52,
                    'y' => 770,
                    'width' => 976,
                    'height' => 190,
                    'color' => '#ffffff',
                    'background' => 'transparent',
                    'fontSize' => 56,
                    'radius' => 0,
                    'textAlign' => 'center',
                ],
            ],
        ];

        DB::table('social_card_templates')->insertOrIgnore([
            'name' => 'Dhaka71 News Social Card',
            'slug' => 'dhaka71-news-card',
            'description' => 'Reusable Dhaka71 design for downloading a news card with its headline and thumbnail.',
            'width' => 1080,
            'height' => 1080,
            'background_type' => 'image',
            'background_color' => '#c40000',
            'background_image' => 'images/social-cards/dhaka71-template.jpg',
            'preview_image' => 'images/social-cards/dhaka71-template.jpg',
            'template_json' => json_encode($document, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            'status' => true,
            'is_default' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('social_card_templates')
            ->where('slug', 'dhaka71-news-card')
            ->delete();
    }
};
