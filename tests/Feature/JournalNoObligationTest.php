<?php

namespace Tests\Feature;

use App\Models\TeachingSchedule;
use App\Models\User;
use App\Services\AcademicCalendarEventService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class JournalNoObligationTest extends TestCase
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
        Schema::create('picket_schedule_periods', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('school_id');
            $t->boolean('is_active')->default(true);
            $t->string('approval_status')->default('pending');
            $t->date('start_date');
            $t->date('end_date');
        });
        Schema::create('picket_schedule_submissions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('picket_schedule_period_id');
            $t->unsignedBigInteger('user_id');
            $t->json('selected_dates');
            $t->string('approval_status')->default('pending');
            $t->timestamp('approved_at')->nullable();
        });

        DB::table('madrasahs')->insert(['id' => 1, 'hari_kbm' => '5']);
    }

    private function teacher(): User
    {
        $u = new User();
        $u->forceFill(['id' => 10, 'role' => 'tenaga_pendidik', 'madrasah_id' => 1]);

        return $u;
    }

    private function schedule(int $schoolId): TeachingSchedule
    {
        $s = new TeachingSchedule();
        $s->forceFill(['id' => 1, 'school_id' => $schoolId, 'teacher_id' => 10, 'start_time' => '09:55:00']);

        return $s;
    }

    private function approvedPeriodWithOtherTeacherOnly(): void
    {
        DB::table('picket_schedule_periods')->insert([
            'id' => 1, 'school_id' => 1, 'approval_status' => 'approved',
            'start_date' => '2026-12-21', 'end_date' => '2026-12-27',
        ]);
        DB::table('picket_schedule_submissions')->insert([
            'picket_schedule_period_id' => 1, 'user_id' => 99,
            'selected_dates' => json_encode(['2026-12-22']), 'approval_status' => 'approved',
        ]);
    }

    public function test_teacher_outside_picket_during_holiday_needs_no_journal(): void
    {
        $this->approvedPeriodWithOtherTeacherOnly();
        $service = app(AcademicCalendarEventService::class);

        $this->assertNotNull($service->noAttendanceObligationLabel($this->teacher(), $this->schedule(1), '2026-12-21'));
    }

    public function test_teacher_on_picket_day_still_needs_journal(): void
    {
        $this->approvedPeriodWithOtherTeacherOnly();
        DB::table('picket_schedule_submissions')->insert([
            'picket_schedule_period_id' => 1, 'user_id' => 10,
            'selected_dates' => json_encode(['2026-12-23']), 'approval_status' => 'approved',
        ]);

        $this->assertNull(app(AcademicCalendarEventService::class)
            ->noAttendanceObligationLabel($this->teacher(), $this->schedule(1), '2026-12-23'));
    }

    public function test_additional_school_schedule_is_not_affected(): void
    {
        $this->approvedPeriodWithOtherTeacherOnly();

        $this->assertNull(app(AcademicCalendarEventService::class)
            ->noAttendanceObligationLabel($this->teacher(), $this->schedule(2), '2026-12-21'));
    }

    public function test_normal_school_day_is_unaffected_and_sunday_or_national_holiday_is_free(): void
    {
        $service = app(AcademicCalendarEventService::class);

        $this->assertNull($service->noAttendanceObligationLabel($this->teacher(), $this->schedule(1), '2026-12-21'));
        $this->assertNotNull($service->noAttendanceObligationLabel($this->teacher(), $this->schedule(1), '2026-12-20')); // Minggu

        DB::table('holidays')->insert(['date' => '2026-12-25', 'is_active' => true]);
        $this->assertNotNull($service->noAttendanceObligationLabel($this->teacher(), $this->schedule(1), '2026-12-25'));
    }

    public function test_saturday_in_five_day_school_is_not_locked(): void
    {
        $this->assertNull(app(AcademicCalendarEventService::class)
            ->noAttendanceObligationLabel($this->teacher(), $this->schedule(1), '2026-12-26'));
    }
}
