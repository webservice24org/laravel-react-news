<?php

namespace Tests\Feature\Homepage;

use App\Models\HomeSection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HomepageSectionOwnershipTest extends TestCase
{
    public function test_existing_sections_have_classic_ownership(): void
    {
        $classicId = DB::table('homepage_layouts')->where('key', 'classic-news')->value('id');
        $this->assertNotNull($classicId);
        $this->assertFalse(DB::table('home_sections')->whereNull('homepage_layout_id')->orWhere('homepage_layout_id', '!=', $classicId)->exists());
    }

    public function test_legacy_model_writer_defaults_to_classic(): void
    {
        DB::beginTransaction();

        try {
            $section = HomeSection::create([
                'type' => 'category-grid',
                'content_type' => 'news',
                'limit' => 5,
                'order' => 1,
                'status' => false,
            ]);
            $classicId = DB::table('homepage_layouts')->where('key', 'classic-news')->value('id');
            $this->assertNotNull($classicId);
            $this->assertEquals($classicId, DB::table('home_sections')->where('id', $section->getKey())->value('homepage_layout_id'));
        } finally {
            DB::rollBack();
        }
    }

    public function test_invalid_owner_is_rejected(): void
    {
        $invalidId = (int) DB::table('homepage_layouts')->max('id') + 1;
        $this->expectException(QueryException::class);
        DB::transaction(function () use ($invalidId): void {
            DB::table('home_sections')->insert([
                'type' => 'category-grid',
                'content_type' => 'news',
                'limit' => 5,
                'order' => 1,
                'status' => false,
                'homepage_layout_id' => $invalidId,
            ]);
            throw new \LogicException('Invalid owner was accepted.');
        });
    }
}
