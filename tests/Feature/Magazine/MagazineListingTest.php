<?php

namespace Tests\Feature\Magazine;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MagazineListingTest extends TestCase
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

    private function draft(int $month, string $title): void
    {
        $id = (int) $this->postJson(self::BASE, ['type' => 'monthly', 'year' => 2026, 'month' => $month])->assertCreated()->json('data.id');
        $this->patchJson(self::BASE.'/'.$id, ['version' => 1, 'title' => $title])->assertOk();
    }

    public function test_search_precedes_pagination_and_combines_filters(): void
    {
        $this->draft(1, 'Economy special');
        $this->draft(2, 'Economy report');
        $this->draft(3, 'Other news');
        $this->getJson(self::BASE.'?search=Economy&type=monthly&status=draft&year=2026&per_page=1&page=2')
            ->assertOk()->assertJsonPath('total', 2)->assertJsonPath('data.0.edition_key', 'monthly-2026-01');
        $this->getJson(self::BASE.'?search=monthly-2026-02')->assertOk()->assertJsonPath('total', 1);
        $this->getJson(self::BASE.'?search=Economy&type=weekly')->assertOk()->assertJsonPath('total', 0);
    }

    public function test_search_treats_sql_wildcards_as_literal_and_is_read_only(): void
    {
        $this->draft(1, '100%_special!');
        $this->draft(2, '100 ordinary');
        $before = DB::table('magazine_editions')->orderBy('id')->get()->toJson();
        $events = DB::table('magazine_edition_events')->orderBy('id')->get()->toJson();
        $this->getJson(self::BASE.'?'.http_build_query(['search' => '%_']))->assertOk()->assertJsonPath('total', 1);
        $this->getJson(self::BASE.'?'.http_build_query(['search' => "' OR 1=1 --"]))->assertOk()->assertJsonPath('total', 0);
        $this->assertSame($before, DB::table('magazine_editions')->orderBy('id')->get()->toJson());
        $this->assertSame($events, DB::table('magazine_edition_events')->orderBy('id')->get()->toJson());
    }

    public function test_invalid_search_and_mutation_search_are_rejected(): void
    {
        $this->getJson(self::BASE.'?search='.str_repeat('a', 101))->assertUnprocessable();
        $this->getJson(self::BASE.'?search%5B%5D=a')->assertUnprocessable();
        $this->postJson(self::BASE, ['type' => 'monthly', 'year' => 2026, 'month' => 1, 'search' => 'x'])->assertUnprocessable();
        $this->assertSame(0, DB::table('magazine_editions')->count());
    }
}
