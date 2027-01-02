<?php

namespace App\Services;

use App\Models\Holiday;
use App\Models\Izin;
use App\Models\PicketSchedulePeriod;
use App\Models\PicketScheduleSubmission;
use App\Models\Presensi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Rekap presensi harian banyak guru untuk laporan lintas sekolah.
 *
 * Semua data periode dimuat sekali lewat load(), lalu dihitung di memori.
 * Aturannya harus tetap sama dengan AttendanceObligationService,
 * ApprovedIzinSyncService, dan ExternalTeachingPermissionService yang bekerja
 * per guru per hari (dijaga oleh AttendanceReportSummaryServiceTest).
 */
class AttendanceReportSummaryService
{
    /** @var array<int, array<int, User>> */
    private array $teachersBySchool = [];
    private array $holidays = [];
    private array $presensiStatus = [];
    private array $izins = [];
    private array $externalIzins = [];
    private array $periodsBySchool = [];
    private array $submissionsByUser = [];
    private array $summaryCache = [];

    public function load(Carbon $start, Carbon $end): void
    {
        $startDate = $start->toDateString();
        $endDate = $end->toDateString();
        $dayAfterEnd = $end->copy()->addDay()->toDateString();

        $this->summaryCache = [];
        $this->teachersBySchool = [];
        $teacherIds = [];
        User::query()
            ->where('role', 'tenaga_pendidik')
            ->whereNotNull('madrasah_id')
            ->with('madrasah:id,hari_kbm')
            ->get(['id', 'role', 'madrasah_id', 'pemenuhan_beban_kerja_lain'])
            ->each(function (User $teacher) use (&$teacherIds) {
                $teacherIds[$teacher->id] = true;
                $this->teachersBySchool[$teacher->madrasah_id][] = $teacher;
            });

        $this->holidays = Holiday::query()
            ->where('is_active', true)
            ->where('date', '>=', $startDate)
            ->where('date', '<', $dayAfterEnd)
            ->get(['date'])
            ->mapWithKeys(fn (Holiday $holiday) => [$holiday->date->toDateString() => true])
            ->all();

        // Perbandingan rentang langsung (bukan whereDate) supaya indeks tanggal terpakai.
        $this->presensiStatus = [];
        $presensis = Presensi::query()
            ->where('tanggal', '>=', $startDate)
            ->where('tanggal', '<', $dayAfterEnd)
            ->orderBy('id')
            ->toBase()
            ->select(['user_id', 'tanggal', 'status'])
            ->cursor();
        foreach ($presensis as $presensi) {
            if (isset($teacherIds[$presensi->user_id])) {
                $this->presensiStatus[$presensi->user_id][substr($presensi->tanggal, 0, 10)] ??= (string) $presensi->status;
            }
        }

        $this->izins = [];
        $this->externalIzins = [];
        Izin::query()
            ->where('status', 'approved')
            ->where('type', '!=', 'terlambat')
            ->where('tanggal', '<', $dayAfterEnd)
            ->where(function ($query) use ($startDate) {
                $query->where('tanggal_selesai', '>=', $startDate)
                    ->orWhere(function ($openEnded) use ($startDate) {
                        $openEnded->whereNull('tanggal_selesai')
                            ->where(function ($q) use ($startDate) {
                                $q->where('tanggal', '>=', $startDate)
                                    ->orWhere('type', ExternalTeachingPermissionService::TYPE);
                            });
                    });
            })
            ->orderByDesc('approved_at')
            ->orderBy('id')
            ->get(['id', 'user_id', 'type', 'tanggal', 'tanggal_selesai', 'hari_tidak_presensi'])
            ->each(function (Izin $izin) {
                $isExternal = $izin->type === ExternalTeachingPermissionService::TYPE;
                $from = $izin->tanggal->toDateString();
                $entry = [
                    'model' => $izin,
                    'from' => $from,
                    // Tanpa tanggal selesai: izin biasa berlaku sehari, izin mengajar di sekolah lain terus berlaku.
                    'until' => $izin->tanggal_selesai?->toDateString() ?? ($isExternal ? '9999-12-31' : $from),
                ];

                if ($isExternal) {
                    $this->externalIzins[$izin->user_id][] = $entry;
                } else {
                    $this->izins[$izin->user_id][] = $entry;
                }
            });

        $this->loadPicketSchedules($startDate, $endDate);
    }

    public function isHoliday(Carbon $date): bool
    {
        return isset($this->holidays[$date->toDateString()]);
    }

    public function teacherCount(int $schoolId): int
    {
        return count($this->teachersBySchool[$schoolId] ?? []);
    }

    /**
     * @return array{hadir:int, izin:int, alpha:int, obligated:int, not_required:int}
     */
    public function summarizeSchool(int $schoolId, Carbon $date): array
    {
        $day = $date->toDateString();

        return $this->summaryCache[$schoolId . '|' . $day] ??= $this->calculate($schoolId, $date, $day);
    }

    private function calculate(int $schoolId, Carbon $date, string $day): array
    {
        $summary = ['hadir' => 0, 'izin' => 0, 'alpha' => 0, 'obligated' => 0, 'not_required' => 0];

        foreach ($this->teachersBySchool[$schoolId] ?? [] as $teacher) {
            if (!$this->hasObligation($teacher, $date, $day)) {
                $summary['not_required']++;
                continue;
            }

            $summary['obligated']++;
            $status = $this->presensiStatus[$teacher->id][$day] ?? null;

            if ($status === 'hadir' || $status === 'terlambat') {
                $summary['hadir']++;
            } elseif ($status === 'izin' || $this->hasApprovedIzin($teacher, $date, $day)) {
                $summary['izin']++;
            } else {
                $summary['alpha']++;
            }
        }

        return $summary;
    }

    private function loadPicketSchedules(string $startDate, string $endDate): void
    {
        $periods = PicketSchedulePeriod::query()
            ->whereDate('start_date', '<=', $endDate)
            ->whereDate('end_date', '>=', $startDate)
            ->get(['id', 'school_id', 'start_date', 'end_date', 'is_active', 'approval_status'])
            ->mapWithKeys(fn (PicketSchedulePeriod $period) => [$period->id => [
                'id' => $period->id,
                'school_id' => (int) $period->school_id,
                'from' => $period->start_date->toDateString(),
                'until' => $period->end_date->toDateString(),
                'enforced' => $period->is_active && $period->approval_status === PicketScheduleSubmission::APPROVAL_APPROVED,
            ]]);

        $this->periodsBySchool = $periods->where('enforced', true)->groupBy('school_id')
            ->map(fn (Collection $items) => $items->all())
            ->all();

        $this->submissionsByUser = $periods->isEmpty() ? [] : PicketScheduleSubmission::query()
            ->whereIn('picket_schedule_period_id', $periods->keys())
            ->where('approval_status', PicketScheduleSubmission::APPROVAL_APPROVED)
            ->orderByDesc('approved_at')
            ->orderByDesc('id')
            ->get(['id', 'user_id', 'picket_schedule_period_id', 'selected_dates'])
            ->map(fn (PicketScheduleSubmission $submission) => [
                'user_id' => $submission->user_id,
                'period' => $periods[$submission->picket_schedule_period_id],
                'dates' => array_fill_keys(array_filter((array) $submission->selected_dates, 'is_string'), true),
            ])
            ->groupBy('user_id')
            ->map(fn (Collection $items) => $items->all())
            ->all();
    }

    private function hasObligation(User $teacher, Carbon $date, string $day): bool
    {
        $submissions = $this->submissionsByUser[$teacher->id] ?? [];

        $current = null;
        foreach ($submissions as $submission) {
            if ($submission['period']['school_id'] === (int) $teacher->madrasah_id && $this->covers($submission['period'], $day)) {
                $current = $submission;
                break;
            }
        }

        if ($current) {
            return isset($current['dates'][$day]);
        }

        foreach ($this->periodsBySchool[(int) $teacher->madrasah_id] ?? [] as $period) {
            if ($this->covers($period, $day)) {
                return false;
            }
        }

        return !$date->isSunday()
            && !isset($this->holidays[$day])
            && !((string) ($teacher->madrasah?->hari_kbm ?? '5') === '5' && $date->isSaturday());
    }

    private function hasApprovedIzin(User $teacher, Carbon $date, string $day): bool
    {
        foreach ($this->izins[$teacher->id] ?? [] as $izin) {
            if ($this->covers($izin, $day)) {
                // Hanya izin yang terakhir disetujui yang menentukan.
                if (!ApprovedIzinSyncService::isAutoPresentType($izin['model']->type)) {
                    return true;
                }
                break;
            }
        }

        $externalIzins = $this->externalIzins[$teacher->id] ?? [];
        if ($externalIzins === []) {
            return false;
        }

        $isPastDate = $date->copy()->startOfDay()->lt(Carbon::today('Asia/Jakarta'));
        if (!$isPastDate && !ExternalTeachingPermissionService::isEligibleUser($teacher)) {
            return false;
        }

        foreach ($externalIzins as $izin) {
            if ($this->covers($izin, $day) && ExternalTeachingPermissionService::isNoPresenceDay($izin['model'], $date)) {
                return true;
            }
        }

        return false;
    }

    private function covers(array $range, string $day): bool
    {
        return $range['from'] <= $day && $range['until'] >= $day;
    }
}
