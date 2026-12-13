<?php

namespace Tests\Feature\NewsComments;

use App\Models\User;
use App\Services\NewsComments\NewsCommentAnalyticsExportService;
use App\Services\NewsComments\NewsCommentAnalyticsFilters;
use App\Services\NewsComments\NewsCommentAnalyticsService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class NewsCommentAnalyticsExportAccuracyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('Admin', 'web');

        CarbonImmutable::setTestNow(
            '2026-10-30 12:00:00'
        );
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    private function admin(): User
    {
        $user = User::factory()->create();

        $user->assignRole('Admin');

        return $user;
    }

    private function filters(array $values = []): NewsCommentAnalyticsFilters
    {
        return NewsCommentAnalyticsFilters::fromValidated([
            'period' => 'custom',
            'date_from' => '2026-10-01',
            'date_to' => '2026-10-10',
            ...$values,
        ]);
    }

    private function csv(
        string $report,
        array $params = []
    ): string {
        $response = $this
            ->actingAs($this->admin())
            ->get(route(
                'admin.news-comments.analytics.export',
                [
                    'report' => $report,
                    'period' => 'custom',
                    'date_from' => '2026-10-01',
                    'date_to' => '2026-10-10',
                    ...$params,
                ]
            ));

        $response->assertOk();

        return $response->streamedContent();
    }

    /**
     * @return list<list<string|null>>
     */
    private function rows(string $csv): array
    {
        $csv = preg_replace(
            '/^\xEF\xBB\xBF/',
            '',
            $csv
        ) ?? $csv;

        $stream = fopen('php://temp', 'w+');

        if ($stream === false) {
            throw new \RuntimeException(
                'Unable to create CSV test stream.'
            );
        }

        fwrite($stream, $csv);
        rewind($stream);

        $rows = [];

        while (($row = fgetcsv($stream)) !== false) {
            $rows[] = $row;
        }

        fclose($stream);

        return $rows;
    }

    public function test_all_six_report_types_download(): void
    {
        foreach ([
            'summary',
            'submissions',
            'moderations',
            'moderators',
            'articles',
            'comparison',
        ] as $report) {
            $csv = $this->csv($report, [
                'compare' => 1,
            ]);

            $this->assertStringStartsWith(
                "\xEF\xBB\xBF",
                $csv
            );

            $this->assertNotEmpty(
                $this->rows($csv)
            );
        }
    }

    public function test_submission_csv_matches_analytics_service(): void
    {
        $filters = $this->filters();

        $analytics = app(
            NewsCommentAnalyticsService::class
        )->dashboard($filters);

        $rows = $this->rows(
            $this->csv('submissions')
        );

        $this->assertCount(
            count($analytics['submission_trend']) + 1,
            $rows
        );

        foreach ($analytics['submission_trend'] as $index => $item) {
            $this->assertSame(
                (string) $item['date'],
                $rows[$index + 1][0]
            );

            $this->assertSame(
                (string) $item['count'],
                $rows[$index + 1][1]
            );
        }
    }

    public function test_moderation_csv_matches_analytics_service(): void
    {
        $analytics = app(
            NewsCommentAnalyticsService::class
        )->dashboard($this->filters());

        $rows = $this->rows(
            $this->csv('moderations')
        );

        $this->assertCount(
            count($analytics['moderation_trend']) + 1,
            $rows
        );

        foreach ($analytics['moderation_trend'] as $index => $item) {
            $this->assertSame(
                (string) $item['date'],
                $rows[$index + 1][0]
            );

            $this->assertSame(
                (string) $item['count'],
                $rows[$index + 1][1]
            );
        }
    }

    public function test_custom_period_has_inclusive_daily_rows(): void
    {
        $rows = $this->rows(
            $this->csv('submissions')
        );

        $this->assertCount(11, $rows);

        $this->assertSame(
            '2026-10-01',
            $rows[1][0]
        );

        $this->assertSame(
            '2026-10-10',
            $rows[10][0]
        );
    }

    public function test_summary_contains_all_status_metrics(): void
    {
        $rows = $this->rows(
            $this->csv('summary')
        );

        $labels = array_column($rows, 0);

        foreach ([
            'মোট মন্তব্য',
            'অপেক্ষমাণ',
            'অনুমোদিত',
            'প্রত্যাখ্যাত',
            'লুকানো',
        ] as $label) {
            $this->assertContains(
                $label,
                $labels
            );
        }
    }

    public function test_csv_formula_injection_is_escaped(): void
    {
        $service = app(
            NewsCommentAnalyticsExportService::class
        );

        $method = new \ReflectionMethod(
            $service,
            'cell'
        );

        foreach ([
            '=1+1',
            '+SUM(1,2)',
            '@SUM(1,2)',
            "\t=1+1",
            "\r=1+1",
            "\n=1+1",
        ] as $value) {
            $this->assertSame(
                "'".$value,
                $method->invoke($service, $value)
            );
        }

        $this->assertSame(
            '-15',
            $method->invoke($service, -15)
        );
    }

    public function test_invalid_custom_dates_cannot_export(): void
    {
        $this->actingAs($this->admin())
            ->get(route(
                'admin.news-comments.analytics.export',
                [
                    'report' => 'summary',
                    'period' => 'custom',
                ]
            ))
            ->assertSessionHasErrors([
                'date_from',
                'date_to',
            ]);
    }
}
