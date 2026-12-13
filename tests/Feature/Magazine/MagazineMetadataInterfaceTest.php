<?php

namespace Tests\Feature\Magazine;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MagazineMetadataInterfaceTest extends TestCase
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

    public function test_editor_load_save_and_stale_reload_contract(): void
    {
        $id = $this->postJson(self::BASE, ['type' => 'monthly', 'year' => 2028, 'month' => 2])->assertCreated()->json('data.id');
        $url = self::BASE.'/'.$id;
        $this->getJson($url)->assertOk()->assertJsonPath('data.version', 1);
        $this->patchJson($url, ['version' => 1, 'title' => 'Updated title'])->assertOk()->assertJsonPath('data.version', 2);
        $this->patchJson($url, ['version' => 1, 'title' => 'Stale title'])->assertConflict()->assertJsonPath('code', 'stale_version');
        $this->getJson($url)->assertOk()->assertJsonPath('data.title', 'Updated title')->assertJsonPath('data.version', 2);
        $this->patchJson($url, ['version' => 2, 'title' => 'Updated title'])->assertOk()->assertJsonPath('data.version', 2);
        $this->assertSame(2, DB::table('magazine_edition_events')->count());
    }

    public function test_editor_nullable_fields_and_identity_rejection(): void
    {
        $id = $this->postJson(self::BASE, ['type' => 'weekly', 'year' => 2026, 'week' => 50])->assertCreated()->json('data.id');
        $url = self::BASE.'/'.$id;
        $this->patchJson($url, ['version' => 1, 'description' => 'Editorial note'])->assertOk()->assertJsonPath('data.version', 2);
        $this->patchJson($url, ['version' => 2, 'description' => null])->assertOk()->assertJsonPath('data.description', null)->assertJsonPath('data.version', 3);
        $this->patchJson($url, ['version' => 3, 'status' => 'published'])->assertUnprocessable();
        $this->getJson($url)->assertOk()->assertJsonPath('data.status', 'draft')->assertJsonPath('data.version', 3);
        $this->assertSame(3, DB::table('magazine_edition_events')->count());
    }
}
