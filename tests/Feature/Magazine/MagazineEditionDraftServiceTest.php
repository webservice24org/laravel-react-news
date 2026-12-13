<?php

namespace Tests\Feature\Magazine;

use App\Domain\Magazine\MagazineEditionPeriod;
use App\Domain\Magazine\MagazineEditionStatus;
use App\Models\MagazineEdition;
use App\Models\MagazineEditionEvent;
use App\Models\User;
use App\Services\Magazine\MagazineEditionDraftService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

final class MagazineEditionDraftServiceTest extends TestCase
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

    public function test_weekly_creation_has_canonical_identity_and_audit(): void
    {
        $period = MagazineEditionPeriod::weekly(2026, 53);
        $edition = (new MagazineEditionDraftService)->ensureDraft($period)->refresh();
        $this->assertSame($period->key, $edition->edition_key);
        $this->assertSame($period->key, $edition->slug);
        $this->assertSame(MagazineEditionStatus::Draft, $edition->status);
        $this->assertSame(1, $edition->version);
        $this->assertSame('2027-01-03', $edition->period_end->format('Y-m-d'));
        $this->assertNull($edition->published_at);
        $this->assertNull($edition->archived_at);
        $this->assertSame('magazine-edition', $edition->layout()->firstOrFail()->key);
        $event = $edition->events()->sole();
        $this->assertSame('create', $event->action);
        $this->assertSame(0, $event->previous_version);
        $this->assertSame(1, $event->new_version);
        $this->assertNull($event->before_snapshot);
        $this->assertNull($event->actor_id);
        $this->assertSame($period->key, $event->after_snapshot['edition_key']);
        $this->assertSame('draft', $event->after_snapshot['status']);
    }

    public function test_monthly_and_weekly_can_be_created_independently(): void
    {
        $service = new MagazineEditionDraftService;
        $monthly = $service->ensureDraft(MagazineEditionPeriod::monthly(2028, 2))->refresh();
        $weekly = $service->ensureDraft(MagazineEditionPeriod::weekly(2028, 9));
        $this->assertNotSame($monthly->id, $weekly->id);
        $this->assertSame('2028-02-29', $monthly->period_end->format('Y-m-d'));
        $this->assertNull($monthly->week);
        $this->assertSame(2, MagazineEdition::query()->count());
        $this->assertSame(2, MagazineEditionEvent::query()->count());
    }

    public function test_repeated_creation_is_an_exact_noop(): void
    {
        $service = new MagazineEditionDraftService;
        $period = MagazineEditionPeriod::weekly(2026, 53);
        $first = $service->ensureDraft($period)->refresh();
        $before = $first->getRawOriginal();
        $events = $first->events()->get()->toArray();
        $second = $service->ensureDraft($period)->refresh();
        $this->assertSame($before, $second->getRawOriginal());
        $this->assertSame($events, $second->events()->get()->toArray());
        $this->assertSame(1, MagazineEdition::query()->count());
    }

    public function test_existing_editorial_changes_and_publication_are_not_overwritten(): void
    {
        $service = new MagazineEditionDraftService;
        $period = MagazineEditionPeriod::monthly(2026, 12);
        $edition = $service->ensureDraft($period);
        DB::table('magazine_editions')->where('id', $edition->id)->update([
            'title' => 'Editorial title',
            'status' => 'published',
            'published_at' => '2026-12-01 00:00:00',
            'version' => 2,
        ]);
        $before = $edition->refresh()->getRawOriginal();
        $this->assertSame($before, $service->ensureDraft($period)->refresh()->getRawOriginal());
        $this->assertSame(1, $edition->events()->count());
    }

    public function test_explicit_actor_is_recorded(): void
    {
        $actor = User::factory()->create();
        $edition = (new MagazineEditionDraftService)->ensureDraft(MagazineEditionPeriod::monthly(2026, 12), $actor->id)->refresh();
        $this->assertSame($actor->id, (int) $edition->created_by);
        $this->assertSame($actor->id, (int) $edition->updated_by);
        $this->assertSame($actor->id, (int) $edition->events()->sole()->actor_id);
    }

    public function test_invalid_actor_does_not_create_records(): void
    {
        try {
            (new MagazineEditionDraftService)->ensureDraft(MagazineEditionPeriod::monthly(2026, 12), 0);
            $this->fail('Invalid actor was accepted.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame('Invalid edition actor.', $exception->getMessage());
        }
        $this->assertSame(0, MagazineEdition::query()->count());
        $this->assertSame(0, MagazineEditionEvent::query()->count());
    }

    public function test_conflicting_slug_is_not_mistaken_for_idempotent_replay(): void
    {
        $service = new MagazineEditionDraftService;
        $other = $service->ensureDraft(MagazineEditionPeriod::monthly(2026, 11));
        $period = MagazineEditionPeriod::monthly(2026, 12);
        DB::table('magazine_editions')->where('id', $other->id)->update(['slug' => $period->key]);
        try {
            $service->ensureDraft($period);
            $this->fail('Slug collision was accepted.');
        } catch (QueryException $exception) {
            $this->assertSame(1062, (int) ($exception->errorInfo[1] ?? 0));
        }
        $this->assertSame(1, MagazineEdition::query()->count());
        $this->assertSame(1, MagazineEditionEvent::query()->count());
    }

    public function test_audit_failure_rolls_back_created_edition(): void
    {
        $dispatcher = MagazineEditionEvent::getEventDispatcher();
        $this->assertNotNull($dispatcher);
        MagazineEditionEvent::setEventDispatcher(clone $dispatcher);
        try {
            MagazineEditionEvent::creating(fn () => false);
            try {
                (new MagazineEditionDraftService)->ensureDraft(MagazineEditionPeriod::monthly(2026, 12));
                $this->fail('Audit failure did not stop creation.');
            } catch (RuntimeException $exception) {
                $this->assertSame('Edition audit creation was cancelled.', $exception->getMessage());
            }
        } finally {
            MagazineEditionEvent::setEventDispatcher($dispatcher);
        }
        $this->assertSame(0, MagazineEdition::query()->count());
        $this->assertSame(0, MagazineEditionEvent::query()->count());
    }

    public function test_outer_transaction_can_rollback_both_records(): void
    {
        DB::beginTransaction();
        try {
            (new MagazineEditionDraftService)->ensureDraft(MagazineEditionPeriod::monthly(2026, 12));
            $this->assertSame(1, MagazineEdition::query()->count());
            $this->assertSame(1, MagazineEditionEvent::query()->count());
        } finally {
            DB::rollBack();
        }
        $this->assertSame(0, MagazineEdition::query()->count());
        $this->assertSame(0, MagazineEditionEvent::query()->count());
    }

    public function test_draft_creation_does_not_change_homepage_selection_or_history(): void
    {
        $tables = ['homepage_settings', 'homepage_layouts', 'homepage_layout_activations', 'home_sections'];
        $before = [];
        foreach ($tables as $table) {
            $before[$table] = DB::table($table)->orderBy('id')->get()->toJson();
        }
        (new MagazineEditionDraftService)->ensureDraft(MagazineEditionPeriod::monthly(2026, 12));
        foreach ($tables as $table) {
            $this->assertSame($before[$table], DB::table($table)->orderBy('id')->get()->toJson());
        }
        $this->assertSame(0, DB::table('magazine_edition_articles')->count());
    }
}
