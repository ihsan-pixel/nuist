<?php

namespace Tests\Feature;

use App\Models\Presensi;
use App\Models\User;
use App\Services\ApprovedIzinSyncService;
use App\Services\AttendanceObligationService;
use App\Services\AttendanceReportSummaryService;
use App\Services\ExternalTeachingPermissionService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AttendanceReportSummaryServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::getDriverName(), 'Tes ini hanya boleh jalan di sqlite.');
        Carbon::setTestNow('2026-12-24 10:00:00');

        Schema::create('madrasahs', function (Blueprint $t) {
            $t->id();
            $t->string('hari_kbm')->nullable();
        });
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('role');
            $t->unsignedBigInteger('madrasah_id')->nullable();
            $t->boolean('pemenuhan_beban_kerja_lain')->default(false);
        });
        Schema::create('holidays', function (Blueprint $t) {
            $t->id();
            $t->date('date');
            $t->boolean('is_active')->default(true);
        });
        Schema::create('presensis', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->date('tanggal');
            $t->string('status');
        });
        Schema::create('izins', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->string('type');
            $t->string('status');
            $t->date('tanggal');
            $t->date('tanggal_selesai')->nullable();
            $t->json('hari_tidak_presensi')->nullable();
            $t->timestamp('approved_at')->nullable();
        });
        Schema::create('picket_schedule_periods', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('school_id');
            $t->boolean('is_active');
            $t->string('approval_status');
            $t->date('start_date');
            $t->date('end_date');
        });
        Schema::create('picket_schedule_submissions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('picket_schedule_period_id');
            $t->unsignedBigInteger('user_id');
            $t->json('selected_dates');
            $t->string('approval_status');
            $t->timestamp('approved_at')->nullable();
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_result_matches_per_teacher_rules_for_varied_data(): void
    {
        $seen = ['hadir' => 0, 'izin' => 0, 'alpha' => 0, 'not_required' => 0];

        foreach (range(1, 6) as $seed) {
            $this->seedRandomData($seed);
            $service = $this->loadedService();

            foreach ([1, 2, 3] as $schoolId) {
                for ($date = Carbon::parse('2026-12-01'); $date->lte('2026-12-31'); $date->addDay()) {
                    $actual = $service->summarizeSchool($schoolId, $date);
                    $this->assertSame(
                        $this->perTeacherSummary($schoolId, $date),
                        $actual,
                        "seed {$seed}, sekolah {$schoolId}, {$date->toDateString()}"
                    );
                    foreach ($seen as $key => $total) {
                        $seen[$key] = $total + $actual[$key];
                    }
                }
            }
        }

        // Pastikan data acak benar-benar mencakup semua hasil.
        foreach ($seen as $key => $total) {
            $this->assertGreaterThan(0, $total, $key);
        }
    }

    public function test_query_count_does_not_grow_with_teachers_or_days(): void
    {
        $this->seedRandomData(1);

        DB::enableQueryLog();
        $service = $this->loadedService();
        foreach ([1, 2, 3] as $schoolId) {
            for ($date = Carbon::parse('2026-12-01'); $date->lte('2026-12-31'); $date->addDay()) {
                $service->isHoliday($date);
                $service->summarizeSchool($schoolId, $date);
            }
        }

        $this->assertLessThanOrEqual(7, count(DB::getQueryLog()));
    }

    private function loadedService(): AttendanceReportSummaryService
    {
        $service = new AttendanceReportSummaryService();
        $service->load(Carbon::parse('2026-12-01'), Carbon::parse('2026-12-31')->endOfDay());

        return $service;
    }

    /** Aturan acuan: servis per guru per hari yang dipakai fitur presensi lainnya. */
    private function perTeacherSummary(int $schoolId, Carbon $date): array
    {
        $obligation = new AttendanceObligationService();
        $summary = ['hadir' => 0, 'izin' => 0, 'alpha' => 0, 'obligated' => 0, 'not_required' => 0];

        foreach (User::where('role', 'tenaga_pendidik')->where('madrasah_id', $schoolId)->with('madrasah')->get() as $teacher) {
            if (!$obligation->hasAttendanceObligation($teacher, $date)) {
                $summary['not_required']++;
                continue;
            }

            $summary['obligated']++;
            $status = Presensi::where('user_id', $teacher->id)->whereDate('tanggal', $date)->first()?->status;
            if (in_array($status, ['hadir', 'terlambat'], true)) {
                $summary['hadir']++;
            } elseif ($status === 'izin'
                || ApprovedIzinSyncService::approvedRequestForDate($teacher, $date) !== null
                || ExternalTeachingPermissionService::hasApprovedNoPresenceDay($teacher, $date)) {
                $summary['izin']++;
            } else {
                $summary['alpha']++;
            }
        }

        return $summary;
    }

    private function seedRandomData(int $seed): void
    {
        foreach (['picket_schedule_submissions', 'picket_schedule_periods', 'izins', 'presensis', 'holidays', 'users', 'madrasahs'] as $table) {
            DB::table($table)->delete();
        }

        mt_srand($seed);
        $pick = fn (array $values) => $values[mt_rand(0, count($values) - 1)];
        // Format disamakan dengan DATE MySQL agar query acuan (where date = 'Y-m-d') berlaku di sqlite.
        $day = fn (int $min, int $max) => Carbon::parse('2026-12-01')->addDays(mt_rand($min, $max))->toDateString();

        foreach ([1 => '5', 2 => '6', 3 => null] as $id => $hariKbm) {
            DB::table('madrasahs')->insert(['id' => $id, 'hari_kbm' => $hariKbm]);
        }
        DB::table('holidays')->insert([
            ['date' => '2026-12-25', 'is_active' => true],
            ['date' => '2026-12-09', 'is_active' => false],
        ]);

        $periodIds = [];
        foreach (range(1, 5) as $ignored) {
            $start = $day(-5, 28);
            $periodIds[] = DB::table('picket_schedule_periods')->insertGetId([
                'school_id' => mt_rand(1, 3),
                'is_active' => mt_rand(0, 3) > 0,
                'approval_status' => $pick(['approved', 'approved', 'pending']),
                'start_date' => $start,
                'end_date' => Carbon::parse($start)->addDays(mt_rand(0, 8))->toDateString(),
            ]);
        }

        foreach (range(1, 18) as $userId) {
            DB::table('users')->insert([
                'id' => $userId,
                'role' => $userId === 18 ? 'admin' : 'tenaga_pendidik',
                'madrasah_id' => $userId % 3 + 1,
                'pemenuhan_beban_kerja_lain' => (bool) mt_rand(0, 1),
            ]);

            for ($i = 0; $i < 31; $i++) {
                foreach (range(1, mt_rand(0, 9) === 0 ? 2 : 1) as $ignored) {
                    if (mt_rand(0, 2) > 0) {
                        DB::table('presensis')->insert([
                            'user_id' => $userId,
                            'tanggal' => $day($i, $i),
                            'status' => $pick(['hadir', 'terlambat', 'izin', 'alpha']),
                        ]);
                    }
                }
            }

            foreach (range(1, 5) as $n) {
                $start = $day(-40, 30);
                DB::table('izins')->insert([
                    'user_id' => $userId,
                    'type' => $pick(['sakit', 'cuti', 'tugas_luar', 'terlambat', ExternalTeachingPermissionService::TYPE, ExternalTeachingPermissionService::TYPE]),
                    'status' => $pick(['approved', 'approved', 'approved', 'pending']),
                    'tanggal' => $start,
                    'tanggal_selesai' => mt_rand(0, 2) ? Carbon::parse($start)->addDays(mt_rand(0, 25))->toDateString() : null,
                    'hari_tidak_presensi' => json_encode([mt_rand(0, 6), mt_rand(0, 6)]),
                    'approved_at' => Carbon::parse('2026-11-01')->addDays(mt_rand(0, 9))->addSeconds($n)->toDateTimeString(),
                ]);
            }

            foreach ($periodIds as $periodId) {
                if (mt_rand(0, 2) === 0) {
                    DB::table('picket_schedule_submissions')->insert([
                        'picket_schedule_period_id' => $periodId,
                        'user_id' => $userId,
                        'selected_dates' => json_encode(array_values(array_unique([$day(0, 30), $day(0, 30), $day(0, 30), $day(0, 30)]))),
                        'approval_status' => $pick(['approved', 'approved', 'rejected']),
                        'approved_at' => $pick([null, '2026-11-20 08:00:00', '2026-11-21 08:00:00']),
                    ]);
                }
            }
        }
    }
}
