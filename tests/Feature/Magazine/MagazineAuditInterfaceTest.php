<?php

namespace Tests\Feature\Magazine;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MagazineAuditInterfaceTest extends TestCase
{
    private const BASE = '/admin/magazine-editions';

    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('Admin', 'web'));
        $this->actingAs($user);
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    private function edition(int $month): int
    {
        return (int) $this->postJson(self::BASE, ['type' => 'monthly', 'year' => 2028, 'month' => $month])->assertCreated()->json('data.id');
    }

    public function test_timeline_filters_and_snapshot_comparison_are_read_only(): void
    {
        $id = $this->edition(2);
        $url = self::BASE.'/'.$id;
        $this->patchJson($url, ['version' => 1, 'description' => 'Editorial notes'])->assertOk();
        $before = DB::table('magazine_edition_events')->orderBy('id')->get()->toJson();
        $editionBefore = DB::table('magazine_editions')->orderBy('id')->get()->toJson();
        $event = $this->getJson($url.'/history?per_page=1')->assertOk()->assertJsonPath('total', 2)->assertJsonPath('last_page', 2)->assertJsonPath('data.0.new_version', 2)->json('data.0.id');
        $this->getJson($url.'/history/'.$event)->assertOk()->assertJsonPath('data.edition_id', $id)->assertJsonPath('data.actor.type', 'administrator')->assertJsonPath('data.changed_fields.description.before', null)->assertJsonPath('data.changed_fields.description.after', 'Editorial notes')->assertJsonPath('data.before_snapshot.version', 1)->assertJsonPath('data.after_snapshot.version', 2)->assertJsonMissingPath('data.actor.email');
        $this->getJson($url.'/history?action=create&per_page=1')->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.before_snapshot', null);
        $this->getJson($url.'/history?per_page=1&page=2')->assertOk()->assertJsonPath('data.0.new_version', 1);
        $this->assertSame($before, DB::table('magazine_edition_events')->orderBy('id')->get()->toJson());
        $this->assertSame($editionBefore, DB::table('magazine_editions')->orderBy('id')->get()->toJson());
    }

    public function test_historical_cover_references_survive_removal_and_detail_is_scoped(): void
    {
        Storage::fake('public');
        $id = $this->edition(2);
        $other = $this->edition(3);
        $url = self::BASE.'/'.$id;
        $cover = 'magazine-covers/history-cover.webp';
        Storage::disk('public')->put($cover, 'fixture');
        $this->patchJson($url, ['version' => 1, 'cover_image' => $cover])->assertOk();
        $this->patchJson($url, ['version' => 2, 'cover_image' => null])->assertOk();
        $event = $this->getJson($url.'/history?action=update_metadata')->assertOk()->assertJsonPath('total', 2)->assertJsonPath('data.0.changed_fields.cover_image.before', $cover)->assertJsonPath('data.0.changed_fields.cover_image.after', null)->json('data.0.id');
        $this->getJson($url.'/history/'.$event)->assertOk()->assertJsonPath('data.before_snapshot.cover_image', $cover)->assertJsonPath('data.after_snapshot.cover_image', null);
        $this->getJson(self::BASE.'/'.$other.'/history/'.$event)->assertNotFound();
        Storage::disk('public')->assertExists($cover);
        $this->assertSame(4, DB::table('magazine_edition_events')->count());
    }
}
