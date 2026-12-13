<?php

namespace Database\Factories;

use App\Models\NewsPost;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<NewsPost>
 */
class NewsPostFactory extends Factory
{
    protected $model = NewsPost::class;

    public function definition(): array
    {
        $title = fake()->unique()->sentence(8);

        return [
            'user_id' => User::factory(),

            'top_title' => null,
            'news_title' => $title,
            'hanger_title' => null,

            'slug' => Str::slug($title).'-'.fake()->unique()->numerify('######'),

            'news_description' => fake()->paragraphs(3, true),

            'news_thumbnail' => 'news/test-placeholder.jpg',
            'thumbnail_caption' => null,

            'meta_title' => $title,
            'meta_description' => fake()->sentence(15),

            'is_lead' => false,
            'is_sub_lead' => false,

            'view_count' => 0,

            'status' => 'published',

            'scheduled_at' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (): array => [
            'status' => 'published',
            'scheduled_at' => null,
        ]);
    }

    public function draft(): static
    {
        return $this->state(fn (): array => [
            'status' => 'draft',
        ]);
    }

    public function lead(): static
    {
        return $this->state(fn (): array => [
            'is_lead' => true,
        ]);
    }
}
