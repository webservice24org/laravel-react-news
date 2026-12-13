<?php

namespace Tests\Feature\Magazine;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MagazinePolishInterfaceTest extends TestCase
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

    public function test_listing_returns_cover_metadata_and_preserves_rows(): void
    {
        $id = $this->edition(2);
        $before = DB::table('magazine_editions')->orderBy('id')->get()->toJson();
        $events = DB::table('magazine_edition_events')->orderBy('id')->get()->toJson();
        $this->getJson(self::BASE.'?per_page=10')->assertOk()->assertJsonPath('data.0.id', $id)->assertJsonPath('data.0.cover_image', null)->assertJsonPath('data.0.version', 1)->assertJsonStructure(['data' => [['period_start', 'period_end', 'slug', 'description', 'cover_image']]]);
        $this->assertSame($before, DB::table('magazine_editions')->orderBy('id')->get()->toJson());
        $this->assertSame($events, DB::table('magazine_edition_events')->orderBy('id')->get()->toJson());
    }

    public function test_non_admin_cannot_read_listing_or_history(): void
    {
        $id = $this->edition(2);
        $this->actingAs(User::factory()->create());
        $this->getJson(self::BASE)->assertForbidden();
        $this->getJson(self::BASE.'/'.$id.'/history')->assertForbidden();
    }
}
