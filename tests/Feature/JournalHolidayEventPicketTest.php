<?php

namespace Tests\Feature;

use App\Models\AcademicCalendarEvent;
use App\Models\TeachingSchedule;
use App\Services\AcademicCalendarEventService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class JournalHolidayEventPicketTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::getDriverName(), 'Tes ini hanya boleh jalan di sqlite.');

        Schema::create('academic_calendar_events', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('school_id');
            $t->string('name');
            $t->string('event_type');
            $t->date('start_date');
            $t->date('end_date');
            $t->boolean('is_all_day')->default(true);
            $t->time('start_time')->nullable();
            $t->time('end_time')->nullable();
            $t->boolean('is_active')->default(true);
            $t->string('approval_status')->default('pending');
            $t->timestamps();
        });
    }

    private function event(string $status, string $type = 'semester_holiday', int $school = 1): void
    {
        DB::table('academic_calendar_events')->insert([
            'school_id' => $school, 'name' => 'Libur Semester', 'event_type' => $type,
            'start_date' => '2026-12-21', 'end_date' => '2026-12-31', 'approval_status' => $status,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function schedule(int $schoolId = 1): TeachingSchedule
    {
        $s = new TeachingSchedule();
        $s->forceFill(['id' => 1, 'school_id' => $schoolId, 'teacher_id' => 10, 'day' => 'Senin',
            'start_time' => '09:55:00', 'end_time' => '11:05:00']);

        return $s;
    }

    public function test_approved_holiday_event_closes_journal_even_for_a_picket_teacher(): void
    {
        $this->event('approved');

        // Event dicek per jadwal, tidak melihat apakah guru sedang piket.
        $this->assertNotNull(app(AcademicCalendarEventService::class)
            ->eventForScheduleDate($this->schedule(), '2026-12-21'));
    }

    public function test_pending_event_or_other_school_does_not_close_journal(): void
    {
        $this->event('pending');
        $this->event('approved', 'semester_holiday', 2);

        $this->assertNull(app(AcademicCalendarEventService::class)
            ->eventForScheduleDate($this->schedule(1), '2026-12-21'));
    }
}
