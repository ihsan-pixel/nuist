<?php

namespace App\Services;

use App\Models\AcademicCalendarEvent;
use App\Models\Holiday;
use App\Models\Madrasah;
use App\Models\PicketSchedulePeriod;
use App\Models\PicketScheduleSubmission;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

/**
 * Memastikan setiap hari kerja pada masa libur semester memiliki
 * minimal satu guru yang terjadwal piket.
 */
class PicketCoverageService
{
    /**
     * Hari kerja (bukan Minggu, Sabtu untuk sekolah 5 hari, atau libur nasional)
     * dalam rentang yang beririsan dengan event libur semester aktif milik sekolah.
     *
     * @return string[] tanggal Y-m-d
     */
    public function semesterHolidayWorkingDates(
        int $schoolId,
        Carbon|string $start,
        Carbon|string $end,
        ?int $ignoreEventId = null
    ): array {
        $start = $this->day($start);
        $end = $this->day($end);

        $events = AcademicCalendarEvent::query()
            ->where('school_id', $schoolId)
            ->where('event_type', AcademicCalendarEvent::TYPE_SEMESTER_HOLIDAY)
            ->where('is_active', true)
            ->where('approval_status', '!=', AcademicCalendarEvent::APPROVAL_REJECTED)
            ->when($ignoreEventId, fn ($q) => $q->where('id', '!=', $ignoreEventId))
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->get();

        return $this->workingDatesInEvents($schoolId, $events, $start, $end);
    }

    /**
     * Hari kerja libur semester dari satu event yang belum punya guru piket.
     *
     * @return string[]
     */
    public function uncoveredDatesForEvent(AcademicCalendarEvent $event): array
    {
        if ($event->event_type !== AcademicCalendarEvent::TYPE_SEMESTER_HOLIDAY) {
            return [];
        }

        $dates = $this->workingDatesInEvents(
            (int) $event->school_id,
            collect([$event]),
            $this->day($event->start_date),
            $this->day($event->end_date)
        );

        return array_values(array_diff($dates, $this->coveredDates((int) $event->school_id)));
    }

    /**
     * Tanggal yang sudah punya piket dari data tersimpan (periode aktif, bukan ditolak).
     *
     * @return string[]
     */
    public function coveredDates(int $schoolId): array
    {
        return PicketScheduleSubmission::query()
            ->where('approval_status', '!=', PicketScheduleSubmission::APPROVAL_REJECTED)
            ->whereHas('period', fn ($q) => $q->where('school_id', $schoolId)->where('is_active', true))
            ->pluck('selected_dates')
            ->flatten()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Tanggal libur semester dalam periode piket yang belum tercukupi oleh $assignments
     * (teacherId => [tanggal...]).
     *
     * @return string[]
     */
    public function uncoveredDatesForPeriod(PicketSchedulePeriod $period, array $assignments): array
    {
        $required = $this->semesterHolidayWorkingDates(
            (int) $period->school_id,
            $period->start_date,
            $period->end_date
        );

        $covered = collect($assignments)->flatten()->map(fn ($d) => trim((string) $d))->unique()->all();

        return array_values(array_diff($required, $covered));
    }

    public function formatDates(array $dates, int $limit = 5): string
    {
        $labels = collect($dates)->sort()->values()
            ->map(fn ($d) => Carbon::parse($d, 'Asia/Jakarta')->locale('id')->isoFormat('ddd, D MMM YYYY'));

        $text = $labels->take($limit)->implode('; ');

        return $labels->count() > $limit ? $text . ' dan ' . ($labels->count() - $limit) . ' hari lainnya' : $text;
    }

    private function workingDatesInEvents(int $schoolId, $events, Carbon $start, Carbon $end): array
    {
        $isFiveDay = (string) (Madrasah::query()->find($schoolId, ['id', 'hari_kbm'])?->hari_kbm ?? '') === '5';
        $dates = [];

        foreach ($events as $event) {
            $from = $this->day($event->start_date)->max($start);
            $to = $this->day($event->end_date)->min($end);

            if ($to->lt($from)) {
                continue;
            }

            foreach (CarbonPeriod::create($from, $to) as $date) {
                if ($date->isSunday() || ($isFiveDay && $date->isSaturday())) {
                    continue;
                }
                $dates[$date->toDateString()] = true;
            }
        }

        if ($dates === []) {
            return [];
        }

        $nationalHolidays = Holiday::query()
            ->where('is_active', true)
            ->whereIn('date', array_keys($dates))
            ->get()
            ->map(fn ($h) => Carbon::parse($h->date)->toDateString())
            ->all();

        return collect(array_keys($dates))->diff($nationalHolidays)->sort()->values()->all();
    }

    private function day(Carbon|string $value): Carbon
    {
        return $value instanceof Carbon
            ? $value->copy()->startOfDay()
            : Carbon::parse($value, 'Asia/Jakarta')->startOfDay();
    }
}
