<?php

namespace Tests\Feature\Homepage;

use App\Domain\Homepage\HomepageLayoutStatus;
use App\Models\HomepageLayout;
use App\Models\HomepageSetting;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HomepageDatabaseFoundationTest extends TestCase
{
    public function test_initial_layouts_and_selection(): void
    {
        $classic = HomepageLayout::query()->where('key', 'classic-news')->firstOrFail();
        $magazine = HomepageLayout::query()->where('key', 'magazine-edition')->firstOrFail();
        $simpleMagazine = HomepageLayout::query()->where('key', 'simple-magazine')->firstOrFail();
        $this->assertSame(HomepageLayoutStatus::Ready, $classic->status);
        $this->assertSame(HomepageLayoutStatus::Draft, $magazine->status);
        $this->assertSame(HomepageLayoutStatus::Ready, $simpleMagazine->status);
        $setting = HomepageSetting::current();
        $this->assertNotNull($setting);
        $this->assertSame($classic->getKey(), $setting->active_layout_id);
        $this->assertSame(1, $setting->version);
        $this->assertTrue($setting->activeLayout()->firstOrFail()->is($classic));
        $this->assertSame(1, HomepageSetting::query()->count());
    }

    public function test_duplicate_layout_key_is_rejected(): void
    {
        $this->expectException(QueryException::class);
        DB::transaction(function (): void {
            DB::table('homepage_layouts')->insert(['key' => 'classic-news', 'status' => 'ready']);
            throw new \LogicException('Duplicate key was accepted.');
        });
    }

    public function test_second_settings_identity_is_rejected(): void
    {
        $id = HomepageSetting::query()->findOrFail(1)->active_layout_id;
        $this->expectException(QueryException::class);
        DB::transaction(function () use ($id): void {
            DB::table('homepage_settings')->insert(['id' => 2, 'active_layout_id' => $id]);
            throw new \LogicException('Second settings identity was accepted.');
        });
    }

    public function test_active_layout_cannot_be_deleted(): void
    {
        $id = HomepageSetting::query()->findOrFail(1)->active_layout_id;
        $this->expectException(QueryException::class);
        DB::transaction(function () use ($id): void {
            DB::table('homepage_layouts')->where('id', $id)->delete();
            throw new \LogicException('Active layout deletion was accepted.');
        });
    }
}
