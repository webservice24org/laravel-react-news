<?php

namespace Tests\Feature\Magazine;

use App\Domain\Magazine\MagazineEditionPeriod;
use App\Models\MagazineEdition;
use App\Models\MagazineEditionEvent;
use App\Services\Magazine\MagazineEditionDraftService;
use App\Services\Magazine\MagazineEditionGenerationService;
use DateTimeImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

final class MagazineEditionGenerationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    private function service(): MagazineEditionGenerationService
    {
        return $this->app->make(MagazineEditionGenerationService::class);
    }

    public function test_preview_is_read_only_and_uses_dhaka_boundary(): void
    {
        $rows = $this->service()->preview(new DateTimeImmutable('2026-12-06T18:00:00Z'));
        $this->assertSame(['weekly-2026-w50', 'monthly-2026-12'], array_column($rows, 'key'));
        $this->assertSame([false, false], array_column($rows, 'exists'));
        $this->assertSame(0, MagazineEdition::query()->count());
        $this->assertSame(0, MagazineEditionEvent::query()->count());
    }

    public function test_reference_date_crosses_iso_year_without_changing_month_identity(): void
    {
        $service = $this->service();
        $rows = $service->preview($service->reference('2027-01-01'));
        $this->assertSame(['weekly-2026-w53', 'monthly-2027-01'], array_column($rows, 'key'));
        $this->assertSame('2027-01-03', $rows[0]['end']);
    }

    public function test_leap_month_and_invalid_reference_date(): void
    {
        $service = $this->service();
        $rows = $service->preview($service->reference('2028-02-29'));
        $this->assertSame('2028-02-29', $rows[1]['end']);
        $this->expectException(InvalidArgumentException::class);
        $service->reference('2027-02-29');
    }

    public function test_generation_creates_two_drafts_and_two_audit_events(): void
    {
        $service = $this->service();
        $service->generate($service->reference('2026-12-08'));
        $this->assertSame(2, MagazineEdition::query()->where('status', 'draft')->where('version', 1)->whereNull('published_at')->count());
        $this->assertSame(2, MagazineEditionEvent::query()->where('action', 'create')->whereNull('actor_id')->count());
    }

    public function test_repeated_generation_preserves_exact_records(): void
    {
        $service = $this->service();
        $date = $service->reference('2026-12-08');
        $service->generate($date);
        $before = DB::table('magazine_editions')->orderBy('id')->get()->toJson();
        $events = DB::table('magazine_edition_events')->orderBy('id')->get()->toJson();
        $service->generate($date);
        $this->assertSame($before, DB::table('magazine_editions')->orderBy('id')->get()->toJson());
        $this->assertSame($events, DB::table('magazine_edition_events')->orderBy('id')->get()->toJson());
        $this->assertSame([true, true], array_column($service->preview($date), 'exists'));
    }

    public function test_existing_published_edition_is_preserved(): void
    {
        $edition = (new MagazineEditionDraftService)->ensureDraft(MagazineEditionPeriod::monthly(2026, 12));
        DB::table('magazine_editions')->where('id', $edition->getKey())->update(['status' => 'published', 'published_at' => '2026-12-01 00:00:00', 'title' => 'Editorial title', 'version' => 2]);
        $before = $edition->refresh()->getRawOriginal();
        $service = $this->service();
        $service->generate($service->reference('2026-12-08'));
        $this->assertSame($before, $edition->refresh()->getRawOriginal());
        $this->assertSame(2, MagazineEditionEvent::query()->count());
    }

    public function test_second_audit_failure_rolls_back_entire_generation(): void
    {
        $dispatcher = MagazineEditionEvent::getEventDispatcher();
        $this->assertNotNull($dispatcher);
        MagazineEditionEvent::setEventDispatcher(clone $dispatcher);
        $calls = 0;
        try {
            MagazineEditionEvent::creating(function () use (&$calls) {
                return ++$calls !== 2;
            });
            try {
                $service = $this->service();
                $service->generate($service->reference('2026-12-08'));
                $this->fail('Expected audit cancellation.');
            } catch (RuntimeException $exception) {
                $this->assertSame('Edition audit creation was cancelled.', $exception->getMessage());
            }
        } finally {
            MagazineEditionEvent::setEventDispatcher($dispatcher);
        }
        $this->assertSame(2, $calls);
        $this->assertSame(0, MagazineEdition::query()->count());
        $this->assertSame(0, MagazineEditionEvent::query()->count());
    }

    public function test_command_dry_run_and_invalid_date_do_not_write(): void
    {
        $this->artisan('magazine:generate-drafts', ['--date' => '2026-12-08', '--dry-run' => true])->assertSuccessful();
        $this->artisan('magazine:generate-drafts', ['--date' => '2026-02-30'])->assertExitCode(1);
        $this->assertSame(0, MagazineEdition::query()->count());
        $this->assertSame(0, MagazineEditionEvent::query()->count());
    }

    public function test_command_generation_preserves_classic_state(): void
    {
        $tables = ['homepage_settings', 'homepage_layouts', 'homepage_layout_activations', 'home_sections'];
        $before = [];
        foreach ($tables as $table) {
            $before[$table] = DB::table($table)->orderBy('id')->get()->toJson();
        }
        $this->artisan('magazine:generate-drafts', ['--date' => '2026-12-08'])->assertSuccessful();
        $this->assertSame(2, MagazineEdition::query()->count());
        foreach ($tables as $table) {
            $this->assertSame($before[$table], DB::table($table)->orderBy('id')->get()->toJson());
        }
        $this->assertSame(0, DB::table('magazine_edition_articles')->count());
    }

    public function test_default_reference_uses_current_instant_in_dhaka(): void
    {
        $this->travelTo(Carbon::parse('2026-12-31 18:00:00', 'UTC'));
        try {
            $this->assertSame('2027-01-01', $this->service()->reference()->format('Y-m-d'));
        } finally {
            $this->travelBack();
        }
    }
}
