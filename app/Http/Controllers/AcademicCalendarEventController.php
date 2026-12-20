<?php

namespace App\Http\Controllers;

use App\Models\AcademicCalendarEvent;
use App\Models\Madrasah;
use App\Models\PicketScheduleSubmission;
use App\Models\PicketSchedulePeriod;
use App\Services\AcademicCalendarEventService;
use App\Services\PicketCoverageService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AcademicCalendarEventController extends Controller
{
    public function __construct(private AcademicCalendarEventService $academicCalendarEventService, private PicketCoverageService $picketCoverageService)
    {
    }

    public function index()
    {
        $user = Auth::user();
        $selectedSchoolId = $this->resolveSelectedSchoolId($user, request(), false);
        $schools = in_array($user->role, ['super_admin', 'admin_yayasan'], true)
            ? Madrasah::orderBy('name')->get(['id', 'name'])
            : collect();
        $school = $selectedSchoolId ? Madrasah::findOrFail($selectedSchoolId) : null;

        $events = AcademicCalendarEvent::query()
            ->with(['approver', 'school'])
            ->when($selectedSchoolId, fn ($query) => $query->where('school_id', $selectedSchoolId))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        return view('academic-calendar-events.index', compact('events', 'school', 'schools', 'selectedSchoolId'));
    }

    public function create()
    {
        $user = Auth::user();
        $selectedSchoolId = $this->resolveSelectedSchoolId($user, request(), false);
        $school = $selectedSchoolId ? Madrasah::findOrFail($selectedSchoolId) : null;
        $schools = in_array($user->role, ['super_admin', 'admin_yayasan'], true)
            ? Madrasah::orderBy('name')->get(['id', 'name'])
            : collect();

        return view('academic-calendar-events.form', [
            'event' => new AcademicCalendarEvent([
                'school_id' => $selectedSchoolId,
                'is_all_day' => true,
                'is_active' => true,
                'start_date' => now('Asia/Jakarta')->toDateString(),
                'end_date' => now('Asia/Jakarta')->toDateString(),
            ]),
            'school' => $school,
            'schools' => $schools,
            'isEdit' => false,
            'typeOptions' => AcademicCalendarEvent::typeOptions(),
        ]);
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $validated = $this->validatePayload($request);
        $schoolId = $this->resolveSelectedSchoolId($user, $request);
        $validated['school_id'] = $schoolId;

        $this->ensureNoConflict($schoolId, $validated);

        $event = AcademicCalendarEvent::create(array_merge($validated, [
            'approval_status' => AcademicCalendarEvent::APPROVAL_PENDING,
            'approved_by' => null,
            'approved_at' => null,
            'approval_notes' => null,
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]));

        return redirect()
            ->route('academic-calendar-events.index')
            ->with('success', 'Kalender akademik berhasil ditambahkan dan menunggu persetujuan kepala sekolah.' . $this->coverageReminder($event));
    }

    public function edit(AcademicCalendarEvent $academicCalendarEvent)
    {
        $this->authorizeEvent($academicCalendarEvent);

        return view('academic-calendar-events.form', [
            'event' => $academicCalendarEvent,
            'school' => $academicCalendarEvent->school,
            'schools' => in_array(Auth::user()->role, ['super_admin', 'admin_yayasan'], true)
                ? Madrasah::orderBy('name')->get(['id', 'name'])
                : collect(),
            'isEdit' => true,
            'typeOptions' => AcademicCalendarEvent::typeOptions(),
        ]);
    }

    public function update(Request $request, AcademicCalendarEvent $academicCalendarEvent)
    {
        $this->authorizeEvent($academicCalendarEvent);
        $validated = $this->validatePayload($request);
        $schoolId = in_array(Auth::user()->role, ['super_admin', 'admin_yayasan'], true)
            ? $this->resolveSelectedSchoolId(Auth::user(), $request)
            : $academicCalendarEvent->school_id;
        $validated['school_id'] = $schoolId;

        $this->ensureNoConflict($schoolId, $validated, $academicCalendarEvent->id);

        $academicCalendarEvent->update(array_merge($validated, [
            'approval_status' => AcademicCalendarEvent::APPROVAL_PENDING,
            'approved_by' => null,
            'approved_at' => null,
            'approval_notes' => null,
            'updated_by' => Auth::id(),
        ]));

        $this->academicCalendarEventService->syncEvent($academicCalendarEvent->fresh());

        return redirect()
            ->route('academic-calendar-events.index')
            ->with('success', 'Kalender akademik berhasil diperbarui dan menunggu persetujuan ulang kepala sekolah.' . $this->coverageReminder($academicCalendarEvent->fresh()));
    }

    public function destroy(AcademicCalendarEvent $academicCalendarEvent)
    {
        $this->authorizeEvent($academicCalendarEvent);

        $this->academicCalendarEventService->removeGeneratedAttendancesForEvent($academicCalendarEvent);
        $academicCalendarEvent->delete();

        return redirect()
            ->route('academic-calendar-events.index')
            ->with('success', 'Kalender akademik berhasil dihapus.');
    }

    public function principalIndex()
    {
        $user = Auth::user();
        $schoolId = $this->resolvePrincipalSchoolId($user);
        $school = Madrasah::findOrFail($schoolId);

        $events = AcademicCalendarEvent::query()
            ->with(['creator', 'approver'])
            ->where('school_id', $schoolId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $picketSubmissions = PicketScheduleSubmission::query()
            ->with(['user', 'approver', 'period'])
            ->whereHas('period', function ($query) use ($schoolId) {
                $query->where('school_id', $schoolId);
            })
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->get();

        $picketPeriodsWithoutSubmissions = PicketSchedulePeriod::query()
            ->where('school_id', $schoolId)
            ->where('approval_status', PicketScheduleSubmission::APPROVAL_PENDING)
            ->whereDoesntHave('submissions')
            ->get();

        $picketPeriodItems = $picketSubmissions
            ->groupBy('picket_schedule_period_id')
            ->map(function ($groupedSubmissions) {
                $submissions = $groupedSubmissions->sortByDesc(function (PicketScheduleSubmission $submission) {
                    return optional($submission->submitted_at ?? $submission->created_at)->timestamp ?? 0;
                })->values();

                $period = $submissions->first()?->period;
                $requestedAt = $submissions->first()?->submitted_at ?? $submissions->first()?->created_at;
                $pendingCount = $submissions->where('approval_status', PicketScheduleSubmission::APPROVAL_PENDING)->count();
                $approvedCount = $submissions->where('approval_status', PicketScheduleSubmission::APPROVAL_APPROVED)->count();
                $rejectedCount = $submissions->where('approval_status', PicketScheduleSubmission::APPROVAL_REJECTED)->count();

                $status = $pendingCount > 0
                    ? PicketScheduleSubmission::APPROVAL_PENDING
                    : ($approvedCount > 0 && $rejectedCount === 0
                        ? PicketScheduleSubmission::APPROVAL_APPROVED
                        : PicketScheduleSubmission::APPROVAL_REJECTED);

                return [
                    'kind' => 'picket_period',
                    'status' => $status,
                    'requested_at' => $requestedAt,
                    'sort_at' => optional($requestedAt)->timestamp ?? 0,
                    'period' => $period,
                    'submissions' => $submissions,
                    'pending_count' => $pendingCount,
                    'approved_count' => $approvedCount,
                    'rejected_count' => $rejectedCount,
                    'submission_count' => $submissions->count(),
                ];
            })
            ->values();

        $picketPeriodItems = $picketPeriodItems->concat($picketPeriodsWithoutSubmissions->map(function (PicketSchedulePeriod $period) {
            return [
                'kind' => 'picket_period', 'status' => PicketScheduleSubmission::APPROVAL_PENDING,
                'requested_at' => $period->created_at, 'sort_at' => optional($period->created_at)->timestamp ?? 0,
                'period' => $period, 'submissions' => collect(), 'pending_count' => 0,
                'approved_count' => 0, 'rejected_count' => 0, 'submission_count' => 0,
            ];
        }))->values();

        $approvalItems = $events
            ->map(function (AcademicCalendarEvent $event) {
                $requestedAt = $event->created_at ?? $event->updated_at;

                return [
                    'kind' => 'event',
                    'status' => $event->approval_status,
                    'requested_at' => $requestedAt,
                    'sort_at' => optional($requestedAt)->timestamp ?? 0,
                    'model' => $event,
                ];
            })
            ->concat($picketPeriodItems)
            ->sortByDesc('sort_at')
            ->values();

        return view('mobile.academic-calendar-approvals', compact('approvalItems', 'school'));
    }

    public function principalApprove(Request $request, AcademicCalendarEvent $academicCalendarEvent)
    {
        $schoolId = $this->resolvePrincipalSchoolId(Auth::user());
        if ($academicCalendarEvent->school_id !== $schoolId) {
            abort(403);
        }

        $validated = $request->validate([
            'approval_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $uncovered = $this->picketCoverageService->uncoveredDatesForEvent($academicCalendarEvent);
        if ($uncovered !== []) {
            return redirect()
                ->route('mobile.academic-calendar-approvals')
                ->withErrors(['conflict' => 'Libur semester belum dapat disetujui: setiap hari kerja wajib memiliki minimal 1 guru piket. Belum ada piket pada: '
                    . $this->picketCoverageService->formatDates($uncovered) . '.']);
        }

        $academicCalendarEvent->update([
            'approval_status' => AcademicCalendarEvent::APPROVAL_APPROVED,
            'approved_by' => Auth::id(),
            'approved_at' => now('Asia/Jakarta'),
            'approval_notes' => trim((string) ($validated['approval_notes'] ?? '')) ?: null,
        ]);

        $this->academicCalendarEventService->syncEvent($academicCalendarEvent->fresh());

        return redirect()
            ->route('mobile.academic-calendar-approvals')
            ->with('success', 'Event akademik disetujui. Semua jadwal mengajar pada tanggal event akan tercatat sebagai izin.');
    }

    public function principalApproveAll()
    {
        $schoolId = $this->resolvePrincipalSchoolId(Auth::user());

        $events = AcademicCalendarEvent::query()
            ->where('school_id', $schoolId)
            ->where('approval_status', AcademicCalendarEvent::APPROVAL_PENDING)
            ->get();

        $picketSubmissions = PicketScheduleSubmission::query()
            ->whereHas('period', function ($query) use ($schoolId) {
                $query->where('school_id', $schoolId);
            })
            ->where('approval_status', PicketScheduleSubmission::APPROVAL_PENDING)
            ->get();

        $skipped = $events->filter(fn (AcademicCalendarEvent $e) => $this->picketCoverageService->uncoveredDatesForEvent($e) !== []);
        $events = $events->reject(fn (AcademicCalendarEvent $e) => $skipped->contains('id', $e->id))->values();

        if ($events->isEmpty() && $picketSubmissions->isEmpty()) {
            if ($skipped->isNotEmpty()) {
                return redirect()
                    ->route('mobile.academic-calendar-approvals')
                    ->withErrors(['conflict' => 'Libur semester belum dapat disetujui karena ada hari kerja tanpa guru piket: ' . $skipped->pluck('name')->implode(', ') . '.']);
            }

            return redirect()
                ->route('mobile.academic-calendar-approvals')
                ->with('success', 'Tidak ada pengajuan yang menunggu persetujuan.');
        }

        $approvedAt = now('Asia/Jakarta');
        $approverId = Auth::id();

        DB::transaction(function () use ($events, $picketSubmissions, $approvedAt, $approverId) {
            foreach ($events as $event) {
                $event->update([
                    'approval_status' => AcademicCalendarEvent::APPROVAL_APPROVED,
                    'approved_by' => $approverId,
                    'approved_at' => $approvedAt,
                ]);

                $this->academicCalendarEventService->syncEvent($event->fresh());
            }

            foreach ($picketSubmissions as $submission) {
                $submission->update([
                    'approval_status' => PicketScheduleSubmission::APPROVAL_APPROVED,
                    'approved_by' => $approverId,
                    'approved_at' => $approvedAt,
                ]);
            }
        });

        $totalApproved = $events->count() + $picketSubmissions->count();

        return redirect()
            ->route('mobile.academic-calendar-approvals')
            ->with('success', $totalApproved . ' pengajuan berhasil disetujui sekaligus.');
    }

    public function principalApprovePicketPeriod(Request $request, PicketSchedulePeriod $picketSchedulePeriod)
    {
        $schoolId = $this->resolvePrincipalSchoolId(Auth::user());
        abort_unless((int) $picketSchedulePeriod->school_id === $schoolId, 403);
        $validated = $request->validate(['approval_notes' => ['nullable', 'string', 'max:1000']]);
        $picketSchedulePeriod->update([
            'approval_status' => PicketScheduleSubmission::APPROVAL_APPROVED,
            'approved_by' => Auth::id(), 'approved_at' => now('Asia/Jakarta'),
            'approval_notes' => trim((string) ($validated['approval_notes'] ?? '')) ?: null,
        ]);
        return redirect()->route('mobile.academic-calendar-approvals')
            ->with('success', 'Periode piket disetujui. Guru tanpa jadwal piket akan mendapat izin otomatis.');
    }

    public function principalRejectPicketPeriod(Request $request, PicketSchedulePeriod $picketSchedulePeriod)
    {
        $schoolId = $this->resolvePrincipalSchoolId(Auth::user());
        abort_unless((int) $picketSchedulePeriod->school_id === $schoolId, 403);
        $validated = $request->validate(['approval_notes' => ['nullable', 'string', 'max:1000']]);
        $picketSchedulePeriod->update([
            'approval_status' => PicketScheduleSubmission::APPROVAL_REJECTED,
            'approved_by' => Auth::id(), 'approved_at' => now('Asia/Jakarta'),
            'approval_notes' => trim((string) ($validated['approval_notes'] ?? '')) ?: null,
        ]);
        return redirect()->route('mobile.academic-calendar-approvals')->with('success', 'Periode piket ditolak.');
    }

    public function principalReject(Request $request, AcademicCalendarEvent $academicCalendarEvent)
    {
        $schoolId = $this->resolvePrincipalSchoolId(Auth::user());
        if ($academicCalendarEvent->school_id !== $schoolId) {
            abort(403);
        }

        $validated = $request->validate([
            'approval_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $academicCalendarEvent->update([
            'approval_status' => AcademicCalendarEvent::APPROVAL_REJECTED,
            'approved_by' => Auth::id(),
            'approved_at' => now('Asia/Jakarta'),
            'approval_notes' => trim((string) ($validated['approval_notes'] ?? '')) ?: null,
        ]);

        $this->academicCalendarEventService->removeGeneratedAttendancesForEvent($academicCalendarEvent);

        return redirect()
            ->route('mobile.academic-calendar-approvals')
            ->with('success', 'Event akademik ditolak. Event tidak akan mempengaruhi presensi mengajar.');
    }

    private function validatePayload(Request $request): array
    {
        $validated = $request->validate([
            'school_id' => ['nullable', 'exists:madrasahs,id'],
            'name' => ['required', 'string', 'max:255'],
            'event_type' => ['required', Rule::in(array_keys(AcademicCalendarEvent::typeOptions()))],
            'custom_type_label' => ['nullable', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'is_all_day' => ['nullable', 'boolean'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_all_day'] = $request->boolean('is_all_day');
        $validated['is_active'] = $request->boolean('is_active');
        $validated['custom_type_label'] = trim((string) ($validated['custom_type_label'] ?? ''));

        if ($validated['event_type'] !== AcademicCalendarEvent::TYPE_CUSTOM) {
            $validated['custom_type_label'] = null;
        }

        if ($validated['event_type'] === AcademicCalendarEvent::TYPE_CUSTOM && $validated['custom_type_label'] === '') {
            throw ValidationException::withMessages([
                'custom_type_label' => 'Jenis kegiatan khusus wajib diisi.',
            ]);
        }

        if ($validated['is_all_day']) {
            $validated['start_time'] = null;
            $validated['end_time'] = null;
        } else {
            if (empty($validated['start_time']) || empty($validated['end_time'])) {
                throw ValidationException::withMessages([
                    'start_time' => 'Jam mulai dan jam selesai wajib diisi jika kegiatan tidak seharian.',
                ]);
            }

            if ($validated['start_time'] >= $validated['end_time']) {
                throw ValidationException::withMessages([
                    'end_time' => 'Jam selesai harus setelah jam mulai.',
                ]);
            }
        }

        return $validated;
    }

    private function ensureNoConflict(int $schoolId, array $validated, ?int $ignoreId = null): void
    {
        if (!$validated['is_active']) {
            return;
        }

        $startDate = Carbon::parse($validated['start_date'], 'Asia/Jakarta')->startOfDay();
        $endDate = Carbon::parse($validated['end_date'], 'Asia/Jakarta')->startOfDay();

        $conflict = AcademicCalendarEvent::query()
            ->where('school_id', $schoolId)
            ->where('is_active', true)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->whereDate('start_date', '<=', $endDate->toDateString())
            ->whereDate('end_date', '>=', $startDate->toDateString())
            ->get()
            ->first(function (AcademicCalendarEvent $event) use ($validated, $startDate, $endDate) {
                return $event->conflictsWithWindow(
                    $startDate,
                    $endDate,
                    (bool) $validated['is_all_day'],
                    $validated['start_time'] ?? null,
                    $validated['end_time'] ?? null,
                );
            });

        if ($conflict) {
            throw ValidationException::withMessages([
                'conflict' => 'Jadwal kegiatan bentrok dengan event "' . $conflict->name . '" pada periode ' . $conflict->date_range_label . '.',
            ]);
        }
    }

    private function authorizeEvent(AcademicCalendarEvent $academicCalendarEvent): void
    {
        $user = Auth::user();
        if (in_array($user?->role, ['super_admin', 'admin_yayasan'], true)) {
            return;
        }

        $schoolId = $this->resolveSelectedSchoolId($user);

        if ($academicCalendarEvent->school_id !== $schoolId) {
            abort(403);
        }
    }

    private function resolveSelectedSchoolId($user, ?Request $request = null, bool $requiredForSuperAdmin = true): ?int
    {
        if (!$user || !in_array($user->role, ['admin', 'super_admin', 'admin_yayasan'], true)) {
            abort(403);
        }

        if ($user->role === 'admin') {
            if (!$user->madrasah_id) {
                abort(403);
            }

            return (int) $user->madrasah_id;
        }

        $schoolId = $request?->input('school_id');
        if ($schoolId !== null && $schoolId !== '') {
            return (int) $schoolId;
        }

        if ($requiredForSuperAdmin) {
            throw ValidationException::withMessages([
                'school_id' => 'Sekolah wajib dipilih untuk super admin.',
            ]);
        }

        return null;
    }

    private function resolvePrincipalSchoolId($user): int
    {
        if (
            !$user ||
            !$user->madrasah_id ||
            !in_array($user->role, ['tenaga_pendidik', 'admin'], true) ||
            $user->ketugasan !== 'kepala madrasah/sekolah'
        ) {
            abort(403);
        }

        return (int) $user->madrasah_id;
    }

    private function coverageReminder(AcademicCalendarEvent $event): string
    {
        $uncovered = $this->picketCoverageService->uncoveredDatesForEvent($event);

        return $uncovered === []
            ? ''
            : ' Catatan: libur semester wajib memiliki minimal 1 guru piket setiap hari kerja. Segera susun jadwal piket; belum ada piket pada: '
                . $this->picketCoverageService->formatDates($uncovered) . '.';
    }
}
