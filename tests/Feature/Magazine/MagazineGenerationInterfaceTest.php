<?php

namespace Tests\Feature\Magazine;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MagazineGenerationInterfaceTest extends TestCase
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

    public function test_confirmed_generation_preserves_existing_and_replays(): void
    {
        $preview = $this->getJson(self::BASE.'/generation-preview')->assertOk()->assertJsonCount(2, 'data');
        $keys = ['expected_weekly_key' => $preview->json('data.0.key'), 'expected_monthly_key' => $preview->json('data.1.key')];
        $this->assertSame(0, DB::table('magazine_editions')->count());
        $this->postJson(self::BASE.'/generate', $keys)->assertCreated()->assertJsonPath('data.0.edition_key', $keys['expected_weekly_key'])->assertJsonPath('data.1.edition_key', $keys['expected_monthly_key']);
        $this->postJson(self::BASE.'/generate', $keys)->assertOk();
        $this->assertSame(2, DB::table('magazine_editions')->count());
        $this->assertSame(2, DB::table('magazine_edition_events')->count());
        $this->getJson(self::BASE.'/generation-preview')->assertOk()->assertJsonPath('data.0.exists', true)->assertJsonPath('data.1.exists', true);
    }

    public function test_stale_or_partial_confirmation_is_read_only(): void
    {
        $this->postJson(self::BASE.'/generate', ['expected_weekly_key' => 'weekly-1900-w01'])->assertUnprocessable();
        $this->postJson(self::BASE.'/generate', ['expected_weekly_key' => 'weekly-1900-w01', 'expected_monthly_key' => 'monthly-1900-01'])->assertConflict()->assertJsonPath('code', 'generation_preview_stale');
        $this->assertSame(0, DB::table('magazine_editions')->count());
        $this->assertSame(0, DB::table('magazine_edition_events')->count());
    }
}
