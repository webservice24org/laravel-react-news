<?php

namespace Tests\Feature\Magazine;

use App\Services\Magazine\MagazineEditionSchedule;
use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

final class MagazineEditionScheduleTest extends TestCase
{
    public function test_scheduler_is_disabled_by_default(): void
    {
        $this->assertFalse(config('magazine.scheduler_enabled'));
        $schedule = app(Schedule::class);
        foreach ($schedule->events() as $event) {
            $this->assertStringNotContainsString('magazine:generate-drafts', (string) $event->command);
        }
    }

    public function test_explicit_disabled_setting_does_not_register(): void
    {
        config(['magazine.scheduler_enabled' => false, 'cache.default' => 'database']);
        $schedule = new Schedule;
        MagazineEditionSchedule::register($schedule);
        $this->assertCount(0, $schedule->events());
    }

    public function test_enabled_schedule_uses_dhaka_and_both_mutexes(): void
    {
        config(['magazine.scheduler_enabled' => true, 'cache.default' => 'database']);
        $schedule = new Schedule;
        MagazineEditionSchedule::register($schedule);
        $this->assertCount(1, $schedule->events());
        $event = $schedule->events()[0];
        $this->assertStringContainsString('magazine:generate-drafts', (string) $event->command);
        $this->assertSame('5 0 * * *', $event->expression);
        $this->assertSame('Asia/Dhaka', $event->timezone);
        $this->assertTrue($event->withoutOverlapping);
        $this->assertTrue($event->onOneServer);
        $this->assertSame(10, $event->expiresAt);
    }

    public function test_redis_store_is_supported(): void
    {
        config(['magazine.scheduler_enabled' => true, 'cache.default' => 'redis']);
        $schedule = new Schedule;
        MagazineEditionSchedule::register($schedule);
        $this->assertCount(1, $schedule->events());
    }

    public function test_unsupported_cache_drivers_fail_closed(): void
    {
        foreach (['array', 'file', 'failover', 'null', 'missing'] as $store) {
            config(['magazine.scheduler_enabled' => true, 'cache.default' => $store]);
            $schedule = new Schedule;
            MagazineEditionSchedule::register($schedule);
            $this->assertCount(0, $schedule->events());
        }
    }
}
