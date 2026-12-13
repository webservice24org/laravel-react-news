<?php

namespace Tests\Feature\Magazine;

use App\Domain\Magazine\MagazineEditionPeriod;
use App\Models\MagazineEdition;
use App\Models\MagazineEditionEvent;
use App\Models\User;
use App\Services\Magazine\MagazineEditionDraftService;
use App\Services\Magazine\MagazineEditionMetadataService;
use DomainException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

final class MagazineEditionMetadataTest extends TestCase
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

    private function edition(): MagazineEdition
    {
        return (new MagazineEditionDraftService)->ensureDraft(MagazineEditionPeriod::monthly(2026, 12))->refresh();
    }

    private function actor(): int
    {
        return (int) User::factory()->create()->id;
    }

    private function reject(MagazineEdition $edition, int $actor, array $patch, string $exceptionClass, int $version = 1): void
    {
        $before = $edition->refresh()->getRawOriginal();
        $events = $edition->events()->get()->toArray();
        try {
            (new MagazineEditionMetadataService)->update($edition->id, $version, $patch, $actor);
            $this->fail('Invalid metadata update was accepted.');
        } catch (DomainException|InvalidArgumentException|RuntimeException $exception) {
            $this->assertInstanceOf($exceptionClass, $exception);
        }
        $this->assertSame($before, $edition->refresh()->getRawOriginal());
        $this->assertSame($events, $edition->events()->get()->toArray());
    }

    public function test_metadata_update_records_exact_before_and_after_snapshots(): void
    {
        $edition = $this->edition();
        $actor = $this->actor();
        Storage::fake('public');
        Storage::disk('public')->put('magazine-covers/cover.webp', 'fixture');
        $before = $edition->getRawOriginal();
        $updated = (new MagazineEditionMetadataService)->update($edition->id, 1, [
            'title' => 'ডিসেম্বর সংস্করণ',
            'slug' => 'december-edition',
            'description' => 'Editorial description',
            'cover_image' => 'magazine-covers/cover.webp',
        ], $actor);
        $this->assertSame(2, $updated->version);
        $this->assertSame('ডিসেম্বর সংস্করণ', $updated->title);
        $this->assertSame('december-edition', $updated->slug);
        $this->assertSame('Editorial description', $updated->description);
        $this->assertSame('magazine-covers/cover.webp', $updated->cover_image);
        $this->assertSame($actor, (int) $updated->updated_by);
        $event = $updated->events()->where('new_version', 2)->sole();
        $this->assertSame('update_metadata', $event->action);
        $this->assertSame(1, $event->previous_version);
        $this->assertSame(2, $event->new_version);
        $this->assertSame($actor, (int) $event->actor_id);
        $this->assertEquals($before, $event->before_snapshot);
        $this->assertEquals($updated->getRawOriginal(), $event->after_snapshot);
        foreach (['edition_key', 'edition_type', 'year', 'month', 'week', 'period_start', 'period_end', 'homepage_layout_id', 'status', 'created_by', 'published_at', 'archived_at'] as $field) {
            $this->assertSame($before[$field], $updated->getRawOriginal($field));
        }
    }

    public function test_partial_update_and_nullable_fields(): void
    {
        $edition = $this->edition();
        $actor = $this->actor();
        Storage::fake('public');
        Storage::disk('public')->put('magazine-covers/cover.png', 'fixture');
        $service = new MagazineEditionMetadataService;
        $service->update($edition->id, 1, ['description' => 'Text', 'cover_image' => 'magazine-covers/cover.png'], $actor);
        $updated = $service->update($edition->id, 2, ['description' => null, 'cover_image' => null], $actor);
        $this->assertNull($updated->description);
        $this->assertNull($updated->cover_image);
        $this->assertSame($edition->title, $updated->title);
        $this->assertSame(3, $updated->version);
        Storage::disk('public')->assertExists('magazine-covers/cover.png');
    }

    public function test_current_version_noop_preserves_all_rows(): void
    {
        $edition = $this->edition();
        $actor = $this->actor();
        $before = $edition->getRawOriginal();
        $service = new MagazineEditionMetadataService;
        $this->assertSame($before, $service->update($edition->id, 1, ['title' => ' '.$edition->title.' '], $actor)->getRawOriginal());
        $this->assertSame($before, $service->update($edition->id, 1, [], $actor)->getRawOriginal());
        $this->assertSame(1, $edition->events()->count());
    }

    public function test_stale_version_is_rejected_even_for_identical_metadata(): void
    {
        $edition = $this->edition();
        $actor = $this->actor();
        (new MagazineEditionMetadataService)->update($edition->id, 1, ['title' => 'New title'], $actor);
        $this->reject($edition, $actor, ['title' => 'New title'], DomainException::class);
        $this->reject($edition, $actor, ['title' => 'Overwrite'], DomainException::class);
    }

    public function test_canonical_identity_and_lifecycle_fields_are_not_editable(): void
    {
        $edition = $this->edition();
        $actor = $this->actor();
        foreach (['edition_key', 'edition_type', 'year', 'month', 'week', 'period_start', 'period_end', 'homepage_layout_id', 'status', 'version', 'created_by', 'updated_by', 'published_at', 'archived_at'] as $field) {
            $this->reject($edition, $actor, [$field => null, 'title' => 'Changed'], InvalidArgumentException::class);
        }
    }

    public function test_invalid_metadata_values_are_rejected(): void
    {
        $edition = $this->edition();
        $actor = $this->actor();
        foreach ([['title' => ' '], ['title' => str_repeat('অ', 256)], ['title' => null], ['title' => 123], ['slug' => 'Bad Slug'], ['slug' => str_repeat('a', 192)], ['slug' => '../x'], ['description' => str_repeat('অ', 20001)], ['description' => "bad\x01"], ['description' => []]] as $patch) {
            $this->reject($edition, $actor, $patch, InvalidArgumentException::class);
        }
    }

    public function test_unsafe_or_missing_cover_references_are_rejected(): void
    {
        $edition = $this->edition();
        $actor = $this->actor();
        Storage::fake('public');
        foreach (['https://example.test/image.png', '/storage/magazine-covers/cover.png', 'magazine-covers/../cover.png', 'magazine-covers/a.svg', 'news-images/a.png', 'magazine-covers/missing.webp', 'magazine-covers/a.php.png', 'magazine-covers/a%2fb.png'] as $path) {
            $this->reject($edition, $actor, ['cover_image' => $path], InvalidArgumentException::class);
        }
    }

    public function test_slug_collision_and_reserved_future_identity_are_rejected(): void
    {
        $edition = $this->edition();
        $actor = $this->actor();
        $other = (new MagazineEditionDraftService)->ensureDraft(MagazineEditionPeriod::monthly(2026, 11));
        (new MagazineEditionMetadataService)->update($other->id, 1, ['slug' => 'taken-slug'], $actor);
        $this->reject($edition, $actor, ['slug' => 'taken-slug'], DomainException::class);
        $this->reject($edition, $actor, ['slug' => 'monthly-2027-01'], InvalidArgumentException::class);
        $this->reject($edition, $actor, ['slug' => 'weekly-2027-w01'], InvalidArgumentException::class);
        $this->assertSame(3, MagazineEditionEvent::query()->count());
    }

    public function test_published_and_archived_slugs_are_immutable(): void
    {
        $edition = $this->edition();
        $actor = $this->actor();
        DB::table('magazine_editions')->where('id', $edition->id)->update(['status' => 'published', 'published_at' => '2026-12-01 00:00:00']);
        $this->reject($edition, $actor, ['slug' => 'changed-slug'], DomainException::class);
        DB::table('magazine_editions')->where('id', $edition->id)->update(['status' => 'archived', 'archived_at' => '2026-12-02 00:00:00']);
        $this->reject($edition, $actor, ['slug' => 'changed-slug'], DomainException::class);
        $updated = (new MagazineEditionMetadataService)->update($edition->id, 1, ['title' => 'Corrected title'], $actor);
        $this->assertSame('monthly-2026-12', $updated->slug);
        $this->assertSame('archived', $updated->status->value);
    }

    public function test_invalid_actor_and_missing_edition_are_rejected(): void
    {
        $edition = $this->edition();
        $this->reject($edition, 0, ['title' => 'Changed'], InvalidArgumentException::class);
        $this->reject($edition, PHP_INT_MAX, ['title' => 'Changed'], InvalidArgumentException::class);
        $actor = $this->actor();
        $this->expectException(ModelNotFoundException::class);
        (new MagazineEditionMetadataService)->update(PHP_INT_MAX, 1, ['title' => 'Changed'], $actor);
    }

    public function test_audit_failure_rolls_back_metadata_update(): void
    {
        $edition = $this->edition();
        $actor = $this->actor();
        $dispatcher = MagazineEditionEvent::getEventDispatcher();
        $this->assertNotNull($dispatcher);
        MagazineEditionEvent::setEventDispatcher(clone $dispatcher);
        try {
            MagazineEditionEvent::creating(fn () => false);
            $this->reject($edition, $actor, ['title' => 'Changed'], RuntimeException::class);
        } finally {
            MagazineEditionEvent::setEventDispatcher($dispatcher);
        }
    }

    public function test_metadata_does_not_change_assignments_or_classic_state(): void
    {
        $edition = $this->edition();
        $actor = $this->actor();
        $article = DB::table('news_posts')->insertGetId([
            'user_id' => $actor,
            'news_title' => 'Metadata regression news',
            'slug' => 'metadata-regression-'.bin2hex(random_bytes(8)),
            'news_description' => 'Regression body',
            'news_thumbnail' => 'test.jpg',
            'status' => 'draft',
        ]);
        DB::table('magazine_edition_articles')->insert(['magazine_edition_id' => $edition->id, 'news_post_id' => $article, 'position' => 1]);
        $tables = ['homepage_settings', 'homepage_layouts', 'homepage_layout_activations', 'home_sections', 'magazine_edition_articles', 'news_posts'];
        $before = [];
        foreach ($tables as $table) {
            $before[$table] = DB::table($table)->orderBy('id')->get()->toJson();
        }
        (new MagazineEditionMetadataService)->update($edition->id, 1, ['title' => 'Changed'], $actor);
        foreach ($tables as $table) {
            $this->assertSame($before[$table], DB::table($table)->orderBy('id')->get()->toJson());
        }
        $this->assertSame('Changed', (new MagazineEditionDraftService)->ensureDraft(MagazineEditionPeriod::monthly(2026, 12))->title);
    }
}
