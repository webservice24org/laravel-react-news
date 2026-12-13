<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $document = [
            'canvas' => ['width' => 1254, 'height' => 1254],
            'background' => [
                'type' => 'image',
                'color' => '#d40000',
                'image' => '/images/social-cards/bazarzatkaran-template.jpg',
            ],
            'elements' => [
                [
                    'id' => 'bazarzatkaran-featured-image',
                    'type' => 'image',
                    'variable' => 'featured_image',
                    'text' => '',
                    'x' => 50,
                    'y' => 156,
                    'width' => 1155,
                    'height' => 852,
                    'color' => '#ffffff',
                    'background' => 'transparent',
                    'fontSize' => 0,
                    'radius' => 0,
                    'borderRadius' => '128px 165px 8px 125px',
                ],
                [
                    'id' => 'bazarzatkaran-editable-headline',
                    'type' => 'title',
                    'variable' => 'title',
                    'text' => '',
                    'x' => 77,
                    'y' => 811,
                    'width' => 1100,
                    'height' => 174,
                    'color' => '#ffffff',
                    'background' => 'rgba(82, 0, 0, 0.86)',
                    'fontSize' => 52,
                    'fontWeight' => 700,
                    'radius' => 18,
                    'textAlign' => 'center',
                ],
            ],
        ];

        DB::table('social_card_templates')->insertOrIgnore([
            'name' => 'Bazarzatkaran News Social Card',
            'slug' => 'bazarzatkaran-news-card',
            'description' => 'Bazarzatkaran branded card with an editable article headline and featured image.',
            'width' => 1254,
            'height' => 1254,
            'background_type' => 'image',
            'background_color' => '#d40000',
            'background_image' => 'images/social-cards/bazarzatkaran-template.jpg',
            'preview_image' => 'images/social-cards/bazarzatkaran-template.jpg',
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
            ->where('slug', 'bazarzatkaran-news-card')
            ->delete();
    }
};
