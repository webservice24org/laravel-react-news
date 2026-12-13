<?php

declare(strict_types=1);

namespace Tests\Feature\Homepage;

use App\Domain\Homepage\HomepageLayoutKey;
use App\Models\HomeSection;
use App\Services\Frontend\HomepageSectionRepository;
use App\Services\News\NewsService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use ValueError;

class HomepageSectionRepositoryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
    }

    protected function tearDown(): void
    {
        try {
            DB::rollBack();
        } finally {
            parent::tearDown();
        }
    }

    private function section(HomepageLayoutKey $key, int $order, bool $active): int
    {
        return (int) DB::table('home_sections')->insertGetId([
            'homepage_layout_id' => app(HomepageSectionRepository::class)->layoutId($key),
            'type' => 'category-grid',
            'content_type' => 'news',
            'limit' => 5,
            'order' => $order,
            'status' => $active,
        ]);
    }

    public function test_admin_queries_isolate_layouts_and_include_inactive(): void
    {
        $repo = app(HomepageSectionRepository::class);
        $a = $this->section(HomepageLayoutKey::ClassicNews, 2, false);
        $b = $this->section(HomepageLayoutKey::ClassicNews, 1, true);
        $c = $this->section(HomepageLayoutKey::MagazineEdition, 1, true);
        $d = $this->section(HomepageLayoutKey::MagazineEdition, 1, false);
        $ids = [$a, $b, $c, $d];
        $this->assertEquals([$b, $a], $repo->forAdmin(HomepageLayoutKey::ClassicNews)->whereIn('id', $ids)->pluck('id')->all());
        $this->assertEquals([$c, $d], $repo->forAdmin(HomepageLayoutKey::MagazineEdition)->whereIn('id', $ids)->pluck('id')->all());
    }

    public function test_public_queries_exclude_inactive_and_other_layouts(): void
    {
        $repo = app(HomepageSectionRepository::class);
        $a = $this->section(HomepageLayoutKey::ClassicNews, 1, true);
        $b = $this->section(HomepageLayoutKey::ClassicNews, 1, false);
        $c = $this->section(HomepageLayoutKey::MagazineEdition, 1, true);
        $d = $this->section(HomepageLayoutKey::MagazineEdition, 1, false);
        $ids = [$a, $b, $c, $d];
        $this->assertEquals([$a], $repo->forPublic(HomepageLayoutKey::ClassicNews)->whereIn('id', $ids)->pluck('id')->all());
        $this->assertEquals([$c], $repo->forPublic(HomepageLayoutKey::MagazineEdition)->whereIn('id', $ids)->pluck('id')->all());
    }

    public function test_equal_positions_use_id_as_tie_breaker(): void
    {
        $a = $this->section(HomepageLayoutKey::ClassicNews, 1, true);
        $b = $this->section(HomepageLayoutKey::ClassicNews, 1, true);
        $this->assertEquals([$a, $b], app(HomepageSectionRepository::class)->forPublic(HomepageLayoutKey::ClassicNews)->whereIn('id', [$a, $b])->pluck('id')->all());
    }

    public function test_model_resolves_its_owner(): void
    {
        $id = $this->section(HomepageLayoutKey::MagazineEdition, 1, false);
        $this->assertSame('magazine-edition', HomeSection::query()->findOrFail($id)->homepageLayout()->firstOrFail()->getRawOriginal('key'));
    }

    public function test_unknown_layout_key_is_rejected(): void
    {
        $this->expectException(ValueError::class);
        HomepageLayoutKey::from('unknown-layout');
    }

    public function test_existing_news_service_reads_only_active_classic_sections(): void
    {
        $a = $this->section(HomepageLayoutKey::ClassicNews, 1, true);
        $b = $this->section(HomepageLayoutKey::ClassicNews, 1, false);
        $c = $this->section(HomepageLayoutKey::MagazineEdition, 1, true);
        $ids = app(NewsService::class)->homepageSections()->pluck('id')->all();
        $this->assertContains($a, $ids);
        $this->assertNotContains($b, $ids);
        $this->assertNotContains($c, $ids);
    }
}
