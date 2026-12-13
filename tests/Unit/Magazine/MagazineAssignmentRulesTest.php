<?php

namespace Tests\Unit\Magazine;

use App\Domain\Magazine\MagazineArticleAssignment;
use App\Domain\Magazine\MagazineArticleRole;
use App\Domain\Magazine\MagazineAssignmentMode;
use App\Domain\Magazine\MagazineAssignmentRules;
use App\Domain\Magazine\MagazineEditionPeriod;
use App\Domain\Magazine\MagazineEditionStatus;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MagazineAssignmentRulesTest extends TestCase
{
    public function test_automatic_uses_dhaka_half_open_period(): void
    {
        $rules = new MagazineAssignmentRules;
        $period = MagazineEditionPeriod::weekly(2026, 50);
        $asOf = new DateTimeImmutable('2026-12-15T00:00:00+06:00');
        $rules->assertEligible($period, MagazineAssignmentMode::Automatic, 'published', true, new DateTimeImmutable('2026-12-06T18:00:00Z'), null, $asOf);
        $this->expectException(InvalidArgumentException::class);
        $rules->assertEligible($period, MagazineAssignmentMode::Automatic, 'published', true, $period->endExclusive, null, $asOf);
    }

    public function test_manual_explicit_override_allows_outside_period(): void
    {
        $period = MagazineEditionPeriod::monthly(2026, 12);
        (new MagazineAssignmentRules)->assertEligible($period, MagazineAssignmentMode::Manual, 'published', true, new DateTimeImmutable('2026-11-01T00:00:00Z'), null, $period->endExclusive, true);
        $this->addToAssertionCount(1);
    }

    public function test_manual_outside_period_requires_confirmation(): void
    {
        $period = MagazineEditionPeriod::monthly(2026, 12);
        $this->expectException(InvalidArgumentException::class);
        (new MagazineAssignmentRules)->assertEligible($period, MagazineAssignmentMode::Manual, 'published', true, $period->start->modify('-1 second'), null, $period->endExclusive);
    }

    public function test_automatic_cannot_override_period(): void
    {
        $period = MagazineEditionPeriod::monthly(2026, 12);
        $this->expectException(InvalidArgumentException::class);
        (new MagazineAssignmentRules)->assertEligible($period, MagazineAssignmentMode::Automatic, 'published', true, $period->start, null, $period->endExclusive, true);
    }

    public function test_ineligible_articles_rejected_in_both_modes(): void
    {
        $period = MagazineEditionPeriod::monthly(2026, 12);
        $asOf = $period->start->modify('+1 day');
        $rules = new MagazineAssignmentRules;
        foreach (MagazineAssignmentMode::cases() as $mode) {
            foreach ([
                ['draft', true, $period->start, null],
                ['scheduled', true, $period->start, null],
                ['published', false, $period->start, null],
                ['published', true, null, null],
                ['published', true, $asOf->modify('+1 second'), null],
                ['published', true, $period->start, $asOf->modify('+1 second')],
            ] as [$status, $active, $published, $scheduled]) {
                try {
                    $rules->assertEligible($period, $mode, $status, $active, $published, $scheduled, $asOf);
                    $this->fail('Ineligible article accepted.');
                } catch (InvalidArgumentException) {
                    $this->addToAssertionCount(1);
                }
            }
        }
    }

    public function test_publication_and_schedule_at_reference_are_allowed(): void
    {
        $period = MagazineEditionPeriod::monthly(2026, 12);
        (new MagazineAssignmentRules)->assertEligible($period, MagazineAssignmentMode::Manual, 'published', true, $period->start, $period->start, $period->start);
        $this->addToAssertionCount(1);
    }

    public function test_only_draft_is_editable(): void
    {
        $rules = new MagazineAssignmentRules;
        $rules->assertEditable(MagazineEditionStatus::Draft);
        foreach ([MagazineEditionStatus::Published, MagazineEditionStatus::Archived] as $status) {
            try {
                $rules->assertEditable($status);
                $this->fail('Non-draft editable.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_duplicate_article_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new MagazineAssignmentRules)->assertUnique([new MagazineArticleAssignment(1, MagazineArticleRole::Standard, 1), new MagazineArticleAssignment(1, MagazineArticleRole::Featured, 2)]);
    }

    public function test_duplicate_position_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new MagazineAssignmentRules)->assertUnique([new MagazineArticleAssignment(1, MagazineArticleRole::Standard, 1), new MagazineArticleAssignment(2, MagazineArticleRole::Featured, 1)]);
    }

    public function test_positions_and_ids_match_supported_schema_range(): void
    {
        $this->assertSame(4294967295, (new MagazineArticleAssignment(1, MagazineArticleRole::Highlighted, 4294967295))->position);
        foreach ([[0, 1], [1, 0], [-1, 1], [1, -1], [1, 4294967296]] as [$id, $position]) {
            try {
                new MagazineArticleAssignment($id, MagazineArticleRole::Standard, $position);
                $this->fail('Invalid identity or position accepted.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_automatic_append_preserves_existing_curation(): void
    {
        $rules = new MagazineAssignmentRules;
        $existing = [new MagazineArticleAssignment(1, MagazineArticleRole::Featured, 3), new MagazineArticleAssignment(2, MagazineArticleRole::Highlighted, 5)];
        $new = new MagazineArticleAssignment(3, MagazineArticleRole::Standard, 6);
        $this->assertSame([...$existing, $new], $rules->appendAutomatic(MagazineEditionStatus::Draft, $existing, [$new]));
        $this->assertSame($existing, $rules->appendAutomatic(MagazineEditionStatus::Draft, $existing, []));
        $rules->assertUnique([$existing[0]]);
        $rules->assertUnique([$existing[0]]); // Same article may belong to another edition.
    }

    public function test_automatic_cannot_replace_or_promote_existing_curation(): void
    {
        $rules = new MagazineAssignmentRules;
        $existing = [new MagazineArticleAssignment(1, MagazineArticleRole::Featured, 5)];
        foreach ([
            [new MagazineArticleAssignment(1, MagazineArticleRole::Standard, 6)],
            [new MagazineArticleAssignment(2, MagazineArticleRole::Standard, 4)],
            [new MagazineArticleAssignment(2, MagazineArticleRole::Featured, 6)],
            [new MagazineArticleAssignment(2, MagazineArticleRole::Standard, 7), new MagazineArticleAssignment(3, MagazineArticleRole::Standard, 6)],
        ] as $additions) {
            try {
                $rules->appendAutomatic(MagazineEditionStatus::Draft, $existing, $additions);
                $this->fail('Unsafe automatic additions accepted.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
