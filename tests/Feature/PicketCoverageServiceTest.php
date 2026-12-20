<?php

namespace Tests\Feature;

use App\Models\AcademicCalendarEvent;
use App\Models\PicketSchedulePeriod;
use App\Services\PicketCoverageService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Migrasi repo tidak bisa membangun skema dari nol, jadi tes ini membuat
 * hanya tabel yang dipakai PicketCoverageService (sqlite :memory:).
 */
class PicketCoverageServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', DB::getDriverName(), 'Tes ini hanya boleh jalan di sqlite.');

        Schema::create('madrasahs', function (Blueprint $t) {
            $t->id();
            $t->string('hari_kbm')->nullable();
        });
        Schema::create('holidays', function (Blueprint $t) {
            $t->id();
            $t->date('date');
            $t->boolean('is_active')->default(true);
        });
        Schema::create('academic_calendar_events', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('school_id');
            $t->string('name');
            $t->string('event_type');
            $t->date('start_date');
            $t->date('end_date');
            $t->boolean('is_active')->default(true);
            $t->string('approval_status')->default('pending');
            $t->timestamps();
        });
        Schema::create('picket_schedule_periods', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('school_id');
            $t->boolean('is_active')->default(true);
            $t->date('start_date');
            $t->date('end_date');
            $t->timestamps();
        });
        Schema::create('picket_schedule_submissions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('picket_schedule_period_id');
            $t->unsignedBigInteger('user_id');
            $t->json('selected_dates');
            $t->string('approval_status')->default('pending');
        });
    }

    private function event(string $type = AcademicCalendarEvent::TYPE_SEMESTER_HOLIDAY): AcademicCalendarEvent
    {
        // Senin 2026-12-21 s.d. Minggu 2026-12-27
        return AcademicCalendarEvent::unguarded(fn () => AcademicCalendarEvent::create([
            'school_id' => 1, 'name' => 'Libur Semester', 'event_type' => $type,
            'start_date' => '2026-12-21', 'end_date' => '2026-12-27',
        ]));
    }

    private function submission(int $periodId, int $userId, array $dates, string $status = 'pending'): void
    {
        DB::table('picket_schedule_submissions')->insert([
            'picket_schedule_period_id' => $periodId, 'user_id' => $userId,
            'selected_dates' => json_encode($dates), 'approval_status' => $status,
        ]);
    }

    public function test_five_day_school_needs_picket_monday_to_friday_only(): void
    {
        DB::table('madrasahs')->insert(['id' => 1, 'hari_kbm' => '5']);
        $event = $this->event();

        $this->assertSame(
            ['2026-12-21', '2026-12-22', '2026-12-23', '2026-12-24', '2026-12-25'],
            app(PicketCoverageService::class)->uncoveredDatesForEvent($event)
        );
    }

    public function test_six_day_school_includes_saturday_and_national_holiday_is_excluded(): void
    {
        DB::table('madrasahs')->insert(['id' => 1, 'hari_kbm' => '6']);
        DB::table('holidays')->insert(['date' => '2026-12-25', 'is_active' => true]);

        $this->assertSame(
            ['2026-12-21', '2026-12-22', '2026-12-23', '2026-12-24', '2026-12-26'],
            app(PicketCoverageService::class)->uncoveredDatesForEvent($this->event())
        );
    }

    public function test_assigned_picket_dates_are_covered_and_rejected_ones_are_not(): void
    {
        DB::table('madrasahs')->insert(['id' => 1, 'hari_kbm' => '5']);
        DB::table('picket_schedule_periods')->insert(['id' => 1, 'school_id' => 1, 'start_date' => '2026-12-21', 'end_date' => '2026-12-27']);
        $this->submission(1, 10, ['2026-12-21', '2026-12-22', '2026-12-23']);
        $this->submission(1, 11, ['2026-12-24'], 'rejected');

        $this->assertSame(
            ['2026-12-24', '2026-12-25'],
            app(PicketCoverageService::class)->uncoveredDatesForEvent($this->event())
        );
    }

    public function test_non_semester_event_has_no_requirement(): void
    {
        DB::table('madrasahs')->insert(['id' => 1, 'hari_kbm' => '5']);

        $this->assertSame([], app(PicketCoverageService::class)
            ->uncoveredDatesForEvent($this->event(AcademicCalendarEvent::TYPE_ACADEMIC_HOLIDAY)));
    }

    public function test_period_check_uses_submitted_assignments(): void
    {
        DB::table('madrasahs')->insert(['id' => 1, 'hari_kbm' => '5']);
        $this->event();
        $period = PicketSchedulePeriod::unguarded(fn () => PicketSchedulePeriod::create([
            'school_id' => 1, 'start_date' => '2026-12-21', 'end_date' => '2026-12-27',
        ]));
        $service = app(PicketCoverageService::class);

        $this->assertSame(
            ['2026-12-24', '2026-12-25'],
            $service->uncoveredDatesForPeriod($period, [10 => ['2026-12-21', '2026-12-22', '2026-12-23']])
        );
        $this->assertSame([], $service->uncoveredDatesForPeriod($period, [
            10 => ['2026-12-21', '2026-12-22', '2026-12-23'], 11 => ['2026-12-24', '2026-12-25'],
        ]));
    }
}
