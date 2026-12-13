<?php

namespace Tests\Feature\Magazine;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MagazineDraftInterfaceTest extends TestCase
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

    public function test_creation_status_and_listing_refresh_contract(): void
    {
        $input = ['type' => 'weekly', 'year' => 2026, 'week' => 53];
        $id = $this->postJson(self::BASE, $input)->assertCreated()->assertJsonPath('data.edition_key', 'weekly-2026-w53')->assertJsonPath('data.version', 1)->json('data.id');
        $this->postJson(self::BASE, $input)->assertOk()->assertJsonPath('data.id', $id);
        $this->getJson(self::BASE.'?search=weekly-2026-w53&type=weekly')->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $id);
        $this->assertSame(1, DB::table('magazine_edition_events')->count());
    }

    public function test_invalid_week_and_valid_leap_month(): void
    {
        $this->postJson(self::BASE, ['type' => 'weekly', 'year' => 2025, 'week' => 53])->assertUnprocessable();
        $this->assertSame(0, DB::table('magazine_editions')->count());
        $this->postJson(self::BASE, ['type' => 'monthly', 'year' => 2028, 'month' => 2])->assertCreated()->assertJsonPath('data.edition_key', 'monthly-2028-02')->assertJsonPath('data.status', 'draft');
        $this->assertSame(1, DB::table('magazine_edition_events')->count());
    }
}
