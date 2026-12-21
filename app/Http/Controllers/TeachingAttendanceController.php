<?php

namespace App\Http\Controllers;

use App\Models\TeachingAttendance;
use App\Models\TeachingClassStudentCount;
use App\Models\TeachingSchedule;
use App\Models\TeachingSchedulePeriod;
use App\Models\Presensi;
use App\Models\User;
use App\Models\Notification;
use App\Services\AcademicCalendarEventService;
use App\Services\ApprovedIzinSyncService;
use App\Services\ExternalTeachingPermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class TeachingAttendanceController extends Controller
{
    public function __construct(private AcademicCalendarEventService $academicCalendarEventService)
    {
    }

    public function index()
    {
        $user = Auth::user();

        // Check if tenaga_pendidik and password not changed
        if ($user->role === 'tenaga_pendidik' && !$user->password_changed) {
            return redirect()->route('dashboard')->with('error', 'Anda harus mengubah password terlebih dahulu sebelum mengakses menu presensi mengajar.');
        }

        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $dayOfWeek = Carbon::parse($today)->locale('id')->dayName; // e.g., 'Senin'
        $activePeriod = $user->madrasah_id
            ? (TeachingSchedulePeriod::activeForSchool($user->madrasah_id, $today)
                ?? TeachingSchedulePeriod::latestForSchool($user->madrasah_id))
            : null;
        $scheduleSchoolIds = collect([$user->madrasah_id, $user->madrasah_id_tambahan])
            ->filter()
            ->unique()
            ->values();
        $activePeriodIds = $scheduleSchoolIds->flatMap(function ($schoolId) use ($today) {
            $period = TeachingSchedulePeriod::activeForSchool($schoolId, $today)
                ?? TeachingSchedulePeriod::latestForSchool($schoolId);

            return $period ? [$period->id] : [];
        })->unique()->values();

        $approvedIzinPresensi = ApprovedIzinSyncService::approvedTeachingJournalRequestForDate($user, $today)
            ?? ExternalTeachingPermissionService::approvedRequestForDate($user, $today);
        $approvedIzinNote = $approvedIzinPresensi
            ? ($approvedIzinPresensi->type === ExternalTeachingPermissionService::TYPE
                ? ExternalTeachingPermissionService::KETERANGAN_TIDAK_PRESENSI
                : ($approvedIzinPresensi->alasan ?: $approvedIzinPresensi->deskripsi_tugas))
            : null;

        $this->academicCalendarEventService->syncTeacherDate($user, $today);

        // Get today's schedules for the teacher
        $schedules = TeachingSchedule::with(['school', 'teacher'])
            ->where('teacher_id', $user->id)
            ->whereRaw('LOWER(day) = ?', [strtolower($dayOfWeek)])
            ->whereIn('teaching_schedule_period_id', $activePeriodIds)
            ->orderBy('start_time')
            ->get();

        // Show all schedules for the day, including past ones (UI will handle disabling buttons)
        // Removed time filter to allow viewing all schedules for the day

        // Attach attendance status for each schedule
        foreach ($schedules as $schedule) {
            $attendance = TeachingAttendance::with('academicCalendarEvent')
                ->where('teaching_schedule_id', $schedule->id)
                ->where('tanggal', $today)
                ->first();
            $calendarEvent = $this->academicCalendarEventService->eventForScheduleDate($schedule, $today);
            $noObligationLabel = (!$calendarEvent && !$attendance)
                ? $this->academicCalendarEventService->noAttendanceObligationLabel($user, $schedule, $today)
                : null;
            $schedule->attendance = $calendarEvent
                ? $this->academicCalendarEventService->buildVirtualAttendanceForSchedule($schedule, $today, $calendarEvent)
                : ($noObligationLabel
                    ? $this->academicCalendarEventService->buildVirtualNoObligationAttendance($schedule, $today, $noObligationLabel)
                    : $attendance);
        }

        $this->attachClassStudentCounts($schedules);

        $hasTodayAttendance = $this->hasTodayAttendance($user, $today);

        $hasBlockingIzin = $schedules->contains(function ($schedule) use ($user, $approvedIzinPresensi) {
            return $approvedIzinPresensi && !($approvedIzinPresensi->type === ExternalTeachingPermissionService::TYPE
                && ExternalTeachingPermissionService::allowsTeachingJournalForSchedule($user, $schedule));
        });

        return view('teaching-attendances.index', compact('schedules', 'today', 'approvedIzinPresensi', 'approvedIzinNote', 'activePeriod', 'hasBlockingIzin', 'hasTodayAttendance'));
    }

    public function store(Request $request)
    {
        $request->merge([
            'materi' => trim((string) $request->input('materi', '')),
        ]);

        $request->validate([
            'teaching_schedule_id' => 'required|exists:teaching_schedules,id',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'lokasi' => 'nullable|string',
            'materi' => 'required|string|max:1000',
            'present_students' => 'required|integer|min:0|max:10000',
            'class_total_students' => 'nullable|integer|min:1|max:10000',
        ]);

        $user = Auth::user();
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $now = Carbon::now('Asia/Jakarta')->format('H:i:s');

        // Get the schedule
        $schedule = TeachingSchedule::with(['school', 'period'])->findOrFail($request->teaching_schedule_id);

        $approvedIzin = ApprovedIzinSyncService::approvedTeachingJournalRequestForDate($user, $today)
            ?? ExternalTeachingPermissionService::approvedRequestForDate($user, $today);
        if ($approvedIzin && !($approvedIzin->type === ExternalTeachingPermissionService::TYPE
            && ExternalTeachingPermissionService::allowsTeachingJournalForSchedule($user, $schedule))) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tercatat izin (disetujui) hari ini, sehingga tidak dapat melakukan presensi mengajar pada sekolah ini.'
            ], 400);
        }

        // Check if the schedule belongs to the user
        if ($schedule->teacher_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Jadwal tidak valid.'
            ], 403);
        }

        $todayName = Carbon::now('Asia/Jakarta')->locale('id')->dayName;

        // Ensure the attendance can only be submitted for today's schedule.
        if (strtolower($schedule->day) !== strtolower($todayName)) {
            return response()->json([
                'success' => false,
                'message' => 'Presensi mengajar hanya dapat dilakukan untuk jadwal hari ini.'
            ], 400);
        }

        if (!$this->schedulePeriodMatchesDate($schedule, Carbon::today('Asia/Jakarta'))) {
            return response()->json([
                'success' => false,
                'message' => 'Jadwal mengajar ini tidak berada pada periode yang sedang berjalan.'
            ], 400);
        }

        $calendarEvent = $this->academicCalendarEventService->ensureAutomaticAttendanceForSchedule($schedule, $today);

        if ($calendarEvent) {
            return response()->json([
                'success' => false,
                'message' => 'Jadwal ini berstatus izin "' . $calendarEvent->resolved_type_label . '" karena event Kalender Akademik yang sudah disetujui kepala sekolah.'
            ], 400);
        }

        if ($noObligationLabel = $this->academicCalendarEventService->noAttendanceObligationLabel($user, $schedule, $today)) {
            return response()->json([
                'success' => false,
                'message' => 'Hari ini ' . strtolower($noObligationLabel) . ', sehingga jurnal mengajar tidak perlu diisi.'
            ], 400);
        }

        // Check if already attended today
        $existingAttendance = TeachingAttendance::where('teaching_schedule_id', $schedule->id)
            ->where('tanggal', $today)
            ->first();

        if ($existingAttendance) {
            return response()->json([
                'success' => false,
                'message' => 'Anda sudah melakukan presensi untuk jadwal ini hari ini.'
            ], 400);
        }

        // Time validation: current time must be within schedule start_time to end_time
        $currentTime = Carbon::now('Asia/Jakarta');
        $startTime = Carbon::createFromFormat('H:i:s', $schedule->start_time, 'Asia/Jakarta');
        $endTime = Carbon::createFromFormat('H:i:s', $schedule->end_time, 'Asia/Jakarta');
        $isLateJournal = $currentTime->gt($endTime);

        // Allow late journal submission only on the same day, after the teaching window ends.
        if (!$currentTime->between($startTime, $endTime) && !$isLateJournal) {
            return response()->json([
                'success' => false,
                'message' => 'Jurnal terlambat hanya dapat diajukan pada hari yang sama setelah jam mengajar berakhir (' . $schedule->start_time . ' - ' . $schedule->end_time . '). Waktu sekarang: ' . $now
            ], 400);
        }

        // Location validation using polygon from madrasah
        $madrasah = $schedule->school;
        $isWithinPolygon = false;
        $polygonError = '';

        $polygonsToCheck = [];
        if ($madrasah && $madrasah->polygon_koordinat) {
            $polygonsToCheck[] = $madrasah->polygon_koordinat;
        }
        if ($madrasah && $madrasah->enable_dual_polygon && $madrasah->polygon_koordinat_2) {
            $polygonsToCheck[] = $madrasah->polygon_koordinat_2;
        }

        if (!empty($polygonsToCheck)) {
            foreach ($polygonsToCheck as $polygonJson) {
                try {
                    $polygonGeometry = json_decode($polygonJson, true);
                    if (isset($polygonGeometry['coordinates'][0])) {
                        $polygon = $polygonGeometry['coordinates'][0];
                        if ($this->isPointInPolygon([$request->longitude, $request->latitude], $polygon)) {
                            $isWithinPolygon = true;
                            break; // Jika sudah ada yang valid, tidak perlu cek yang lain
                        }
                    }
                } catch (\Exception $e) {
                    continue; // Skip invalid polygon
                }
            }
            if (!$isWithinPolygon) {
                $polygonError = 'Lokasi Anda (' . $request->latitude . ', ' . $request->longitude . ') berada di luar area sekolah.';
            }
        } else {
            $polygonError = 'Madrasah belum memiliki polygon koordinat yang ditentukan.';
        }

        // Strict polygon validation: must be within madrasah polygon
        if (!$isWithinPolygon) {
            return response()->json([
                'success' => false,
                'message' => 'Lokasi Anda berada di luar area sekolah yang telah ditentukan. Pastikan Anda berada di dalam lingkungan madrasah untuk melakukan presensi.'
            ], 400);
        }

        $classCountSummary = $this->resolveScheduleClassCountSummary($schedule);
        $classStudentCount = $classCountSummary['record'];

        if ($classCountSummary['total_students'] === null && !$request->filled('class_total_students')) {
            return response()->json([
                'success' => false,
                'message' => 'Jumlah siswa pada kelas terpilih wajib diisi untuk jadwal ini.'
            ], 422);
        }

        $presentStudents = (int) $request->present_students;
        $classTotalStudents = $classCountSummary['total_students'] !== null
            ? (int) $classCountSummary['total_students']
            : (int) $request->class_total_students;

        if ($presentStudents > $classTotalStudents) {
            return response()->json([
                'success' => false,
                'message' => 'Jumlah siswa hadir tidak boleh melebihi jumlah siswa di kelas.'
            ], 422);
        }

        $studentAttendancePercentage = $classTotalStudents > 0
            ? round(($presentStudents / $classTotalStudents) * 100, 2)
            : 0;

        // Create attendance
        $attendance = DB::transaction(function () use (
            $classStudentCount,
            $classTotalStudents,
            $classCountSummary,
            $presentStudents,
            $studentAttendancePercentage,
            $request,
            $schedule,
            $today,
            $now,
            $user,
            $isLateJournal
        ) {
            if (
                !$classStudentCount
                && count($schedule->resolvedClassNames()) === 1
                && empty($classCountSummary['missing_class_names'])
            ) {
                TeachingClassStudentCount::create([
                    'school_id' => $schedule->school_id,
                    'teaching_schedule_period_id' => $schedule->teaching_schedule_period_id,
                    'class_name' => $schedule->resolvedClassNames()[0],
                    'total_students' => $classTotalStudents,
                    'created_by' => $user->id,
                    'updated_by' => $user->id,
                ]);
            }

            return TeachingAttendance::create([
                'teaching_schedule_id' => $schedule->id,
                'user_id' => $user->id,
                'tanggal' => $today,
                'waktu' => $now,
                'status' => 'hadir',
                'status_label' => $isLateJournal ? 'Jurnal Terlambat' : null,
                'attendance_source' => TeachingAttendance::SOURCE_MANUAL,
                'is_auto_generated' => false,
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'lokasi' => $request->lokasi,
                'materi' => $request->materi,
                'class_total_students' => $classTotalStudents,
                'present_students' => $presentStudents,
                'student_attendance_percentage' => $studentAttendancePercentage,
            ]);
        });

        $message = 'Presensi mengajar berhasil dicatat pada ' . $now . '.';

        // Create success notification
        Notification::create([
            'user_id' => $user->id,
            'type' => 'teaching_success',
            'title' => 'Presensi Mengajar Berhasil',
            'message' => $message,
            'data' => [
                'attendance_id' => $attendance->id,
                'schedule_id' => $schedule->id,
                'tanggal' => $today,
                'waktu' => $now,
                'school_name' => $schedule->school->name ?? 'N/A',
                'materi' => $attendance->materi,
                'class_total_students' => $attendance->class_total_students,
                'present_students' => $attendance->present_students,
                'student_attendance_percentage' => $attendance->student_attendance_percentage,
            ]
        ]);

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $attendance
        ]);
    }

    public function checkLocation(Request $request)
    {
        $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'teaching_schedule_id' => 'required|exists:teaching_schedules,id',
        ]);

        $user = Auth::user();
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        // Get the schedule
        $schedule = TeachingSchedule::with(['school', 'period'])->findOrFail($request->teaching_schedule_id);

        $approvedIzin = ApprovedIzinSyncService::approvedTeachingJournalRequestForDate($user, $today)
            ?? ExternalTeachingPermissionService::approvedRequestForDate($user, $today);
        if ($approvedIzin && !($approvedIzin->type === ExternalTeachingPermissionService::TYPE
            && ExternalTeachingPermissionService::allowsTeachingJournalForSchedule($user, $schedule))) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tercatat izin (disetujui) hari ini, sehingga tidak dapat melakukan presensi mengajar pada sekolah ini.'
            ], 400);
        }

        // Check if the schedule belongs to the user
        if ($schedule->teacher_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Jadwal tidak valid.'
            ], 403);
        }

        $todayName = Carbon::now('Asia/Jakarta')->locale('id')->dayName;

        if (strtolower($schedule->day) !== strtolower($todayName)) {
            return response()->json([
                'success' => false,
                'message' => 'Presensi mengajar hanya dapat dilakukan untuk jadwal hari ini.'
            ], 400);
        }

        if (!$this->schedulePeriodMatchesDate($schedule, Carbon::today('Asia/Jakarta'))) {
            return response()->json([
                'success' => false,
                'message' => 'Jadwal mengajar ini tidak berada pada periode yang sedang berjalan.'
            ], 400);
        }

        $calendarEvent = $this->academicCalendarEventService->ensureAutomaticAttendanceForSchedule($schedule, $today);

        if ($calendarEvent) {
            return response()->json([
                'success' => false,
                'message' => 'Jadwal ini berstatus izin "' . $calendarEvent->resolved_type_label . '" karena event Kalender Akademik yang sudah disetujui kepala sekolah.'
            ], 400);
        }

        if ($noObligationLabel = $this->academicCalendarEventService->noAttendanceObligationLabel($user, $schedule, $today)) {
            return response()->json([
                'success' => false,
                'message' => 'Hari ini ' . strtolower($noObligationLabel) . ', sehingga jurnal mengajar tidak perlu diisi.'
            ], 400);
        }

        // Location validation using polygon from madrasah
        $madrasah = $schedule->school;
        $isWithinPolygon = false;

        $polygonsToCheck = [];
        if ($madrasah && $madrasah->polygon_koordinat) {
            $polygonsToCheck[] = $madrasah->polygon_koordinat;
        }
        if ($madrasah && $madrasah->enable_dual_polygon && $madrasah->polygon_koordinat_2) {
            $polygonsToCheck[] = $madrasah->polygon_koordinat_2;
        }

        if (!empty($polygonsToCheck)) {
            foreach ($polygonsToCheck as $polygonJson) {
                try {
                    $polygonGeometry = json_decode($polygonJson, true);
                    if (isset($polygonGeometry['coordinates'][0])) {
                        $polygon = $polygonGeometry['coordinates'][0];
                        if ($this->isPointInPolygon([$request->longitude, $request->latitude], $polygon)) {
                            $isWithinPolygon = true;
                            break; // Jika sudah ada yang valid, tidak perlu cek yang lain
                        }
                    }
                } catch (\Exception $e) {
                    continue; // Skip invalid polygon
                }
            }
        }

        return response()->json([
            'success' => true,
            'is_within_polygon' => $isWithinPolygon
        ]);
    }

    private function attachClassStudentCounts($schedules): void
    {
        $schoolIds = $schedules->pluck('school_id')->filter()->unique()->values();
        $classNames = $schedules
            ->flatMap(fn (TeachingSchedule $schedule) => $schedule->resolvedClassNames())
            ->map(fn ($className) => trim((string) $className))
            ->filter()
            ->unique()
            ->values();

        if ($schoolIds->isEmpty() || $classNames->isEmpty()) {
            return;
        }

        $periodIds = $schedules->pluck('teaching_schedule_period_id')->filter()->unique()->values();

        if ($periodIds->isEmpty()) {
            return;
        }

        $counts = TeachingClassStudentCount::whereIn('school_id', $schoolIds)
            ->whereIn('teaching_schedule_period_id', $periodIds)
            ->whereIn('class_name', $classNames)
            ->get()
            ->keyBy(fn ($count) => $this->classStudentCountKey($count->school_id, $count->teaching_schedule_period_id, $count->class_name));

        $schedules->each(function ($schedule) use ($counts) {
            $summary = $this->buildClassCountSummaryForSchedule($schedule, $counts);
            $schedule->class_student_count = $summary['record'];
        });
    }

    private function classStudentCountKey($schoolId, $periodId, $className): string
    {
        return $schoolId . '|' . $periodId . '|' . strtolower(trim((string) $className));
    }

    private function buildClassCountSummaryForSchedule(TeachingSchedule $schedule, $counts): array
    {
        $records = collect($schedule->resolvedClassNames())
            ->map(function ($className) use ($schedule, $counts) {
                return $counts->get(
                    $this->classStudentCountKey($schedule->school_id, $schedule->teaching_schedule_period_id, $className)
                );
            });
        $missingClassNames = collect($schedule->resolvedClassNames())
            ->filter(function ($className) use ($schedule, $counts) {
                return !$counts->has(
                    $this->classStudentCountKey($schedule->school_id, $schedule->teaching_schedule_period_id, $className)
                );
            })
            ->values();
        $hasResolvedClasses = !empty($schedule->resolvedClassNames());
        $allPresent = $hasResolvedClasses && $missingClassNames->isEmpty() && $records->filter()->isNotEmpty();
        $totalStudents = $allPresent
            ? $records->filter()->sum(fn ($record) => (int) ($record->total_students ?? 0))
            : null;

        return [
            'record' => $allPresent
                ? (object) [
                    'total_students' => $totalStudents,
                    'is_aggregate' => count($schedule->resolvedClassNames()) > 1,
                    'class_names' => $schedule->resolvedClassNames(),
                    'missing_class_names' => [],
                ]
                : null,
            'total_students' => $totalStudents,
            'missing_class_names' => $missingClassNames->all(),
        ];
    }

    private function resolveScheduleClassCountSummary(TeachingSchedule $schedule): array
    {
        $classNames = collect($schedule->resolvedClassNames())
            ->map(fn ($className) => trim((string) $className))
            ->filter()
            ->values();

        if ($classNames->isEmpty()) {
            return [
                'record' => null,
                'total_students' => null,
                'missing_class_names' => [],
            ];
        }

        $counts = TeachingClassStudentCount::query()
            ->where('school_id', $schedule->school_id)
            ->where('teaching_schedule_period_id', $schedule->teaching_schedule_period_id)
            ->whereIn('class_name', $classNames->all())
            ->get()
            ->keyBy(fn ($count) => $this->classStudentCountKey($count->school_id, $count->teaching_schedule_period_id, $count->class_name));

        return $this->buildClassCountSummaryForSchedule($schedule, $counts);
    }

    private function schedulePeriodMatchesDate(TeachingSchedule $schedule, Carbon $date): bool
    {
        if (!$schedule->period || !$schedule->period->start_date || !$schedule->period->end_date) {
            return false;
        }

        $dateValue = $date->toDateString();

        return $schedule->period->start_date->toDateString() <= $dateValue
            && $schedule->period->end_date->toDateString() >= $dateValue;
    }

    private function hasTodayAttendance(User $user, string $date): bool
    {
        return Presensi::where('user_id', $user->id)
            ->whereDate('tanggal', $date)
            ->where('status', 'hadir')
            ->whereNotNull('waktu_masuk')
            ->exists();
    }

    /**
     * Checks if a point is inside a polygon using the ray-casting algorithm.
     * @param array $point The point to check, in [longitude, latitude] format.
     * @param array $polygon An array of polygon vertices, each in [longitude, latitude] format.
     * @return bool True if the point is inside the polygon, false otherwise.
     */
    private function isPointInPolygon(array $point, array $polygon): bool
    {
        $pointLng = $point[0];
        $pointLat = $point[1];
        $isInside = false;
        $j = count($polygon) - 1;

        for ($i = 0; $i < count($polygon); $j = $i++) {
            $vertexiLat = $polygon[$i][1];
            $vertexiLng = $polygon[$i][0];
            $vertexjLat = $polygon[$j][1];
            $vertexjLng = $polygon[$j][0];

            // This is the core of the ray-casting algorithm
            if ((($vertexiLat > $pointLat) != ($vertexjLat > $pointLat)) &&
                ($pointLng < ($vertexjLng - $vertexiLng) * ($pointLat - $vertexiLat) / ($vertexjLat - $vertexiLat) + $vertexiLng)) {
                $isInside = !$isInside;
            }
        }

        return $isInside;
    }
}
