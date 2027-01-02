<?php

use App\Http\Controllers\AcademicCalendarEventController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminYayasan\PendataanGtkController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DevelopmentHistoryController;
use App\Http\Controllers\DpsController;
use App\Http\Controllers\HolidayController;
use App\Http\Controllers\MadrasahController;
use App\Http\Controllers\Mobile\Izin\IzinController;
use App\Http\Controllers\Mobile\Siswa\SiswaController;
use App\Http\Controllers\PanduanController;
use App\Http\Controllers\PicketScheduleController;
use App\Http\Controllers\PPDB\AdminLPController;
use App\Http\Controllers\PPDB\AdminSekolahController;
use App\Http\Controllers\PPDB\PendaftarController;
use App\Http\Controllers\PPDB\PPDBController;
use App\Http\Controllers\PresensiAdminController;
use App\Http\Controllers\PresensiController;
use App\Http\Controllers\SkYayasanController;
use App\Http\Controllers\StatusKepegawaianController;
use App\Http\Controllers\TeachingClassStudentCountController;
use App\Http\Controllers\TeachingScheduleController;
use App\Http\Controllers\TenagaPendidikController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

/*
|--------------------------------------------------------------------------
| Sprint 1: Admin sekolah subdomain
|--------------------------------------------------------------------------
|
| This host is intentionally limited to the existing admin dashboard area.
| Old routes on the primary host remain unchanged. Anything outside the
| Sprint 1 allowlist falls back to the primary host so excluded modules
| such as Presensi, PPDB, MGMP, and Payment stay on their current host.
|
*/
Route::get('/storage/{path}', function (string $path) {
    $normalizedPath = ltrim($path, '/');

    if ($normalizedPath === '' || str_contains($normalizedPath, '..')) {
        abort(404);
    }

    $disk = \Illuminate\Support\Facades\Storage::disk('public');

    if (! $disk->exists($normalizedPath)) {
        abort(404);
    }

    return response()->file($disk->path($normalizedPath), [
        'Cache-Control' => 'public, max-age=31536000',
    ]);
})->where('path', '.*');

Route::get('/uploads/{path}', function (string $path) {
    $normalizedPath = ltrim($path, '/');

    if ($normalizedPath === '' || str_contains($normalizedPath, '..')) {
        abort(404);
    }

    $absolutePath = public_path('uploads/'.$normalizedPath);

    if (! is_file($absolutePath)) {
        abort(404);
    }

    return response()->file($absolutePath, [
        'Cache-Control' => 'public, max-age=31536000',
    ]);
})->where('path', '.*');

Route::domain('sekolah.nuist.id')->group(function () {
    Route::get('/', function () {
        return redirect('/dashboard');
    });

    Route::middleware(['guest'])->group(function () {
        Route::get('/login', [App\Http\Controllers\Auth\LoginController::class, 'showLoginForm']);
        Route::post('/login', [App\Http\Controllers\Auth\LoginController::class, 'login'])
            ->middleware('throttle:6,1');
        Route::get('/register', [App\Http\Controllers\Auth\RegisterController::class, 'showRegistrationForm']);
        Route::post('/register', [App\Http\Controllers\Auth\RegisterController::class, 'register']);
        Route::get('/password/reset', [App\Http\Controllers\Auth\ForgotPasswordController::class, 'showLinkRequestForm']);
        Route::post('/password/email', [App\Http\Controllers\Auth\ForgotPasswordController::class, 'sendResetLinkEmail']);
        Route::get('/password/reset/{token}', [App\Http\Controllers\Auth\ResetPasswordController::class, 'showResetForm']);
        Route::post('/password/reset', [App\Http\Controllers\Auth\ResetPasswordController::class, 'reset']);
    });

    Route::middleware(['auth'])->group(function () {
        Route::post('/logout', [App\Http\Controllers\Auth\LoginController::class, 'logout'])
            ->middleware('throttle:10,1');

        Route::get('/email/verify', [App\Http\Controllers\Auth\VerificationController::class, 'show'])
            ->name('verification.notice.sekolah');
        Route::get('/email/verify/{id}/{hash}', [App\Http\Controllers\Auth\VerificationController::class, 'verify'])
            ->middleware('signed')
            ->name('verification.verify.sekolah');
        Route::post('/email/resend', [App\Http\Controllers\Auth\VerificationController::class, 'resend'])
            ->name('verification.resend.sekolah');
        Route::get('/password/confirm', [App\Http\Controllers\Auth\ConfirmPasswordController::class, 'showConfirmForm']);
        Route::post('/password/confirm', [App\Http\Controllers\Auth\ConfirmPasswordController::class, 'confirm']);

        Route::post('/update-password/{id}', [App\Http\Controllers\HomeController::class, 'updatePassword'])
            ->middleware('throttle:5,1')
            ->whereNumber('id');

        Route::get('/dashboard', [DashboardController::class, 'index']);
        Route::get('/mobile/menu-layanan', function () {
            return view('mobile.menu-layanan');
        })->name('mobile.menu-layanan');

        Route::middleware(['role:super_admin,admin,pengurus'])->prefix('masterdata')->group(function () {
            Route::get('/admin', [AdminController::class, 'index']);
            Route::post('/admin/store', [AdminController::class, 'store']);
            Route::post('/admin/import', [AdminController::class, 'import']);
            Route::put('/admin/update/{id}', [AdminController::class, 'update']);
            Route::delete('/admin/{admin}', [AdminController::class, 'destroy'])
                ->whereNumber('admin');

            Route::get('/madrasah', [MadrasahController::class, 'index']);
            Route::post('/madrasah/store', [MadrasahController::class, 'store']);
            Route::put('/madrasah/update/{id}', [MadrasahController::class, 'update']);
            Route::delete('/madrasah/destroy/{id}', [MadrasahController::class, 'destroy']);
            Route::post('/madrasah/import', [MadrasahController::class, 'import']);

            Route::get('/tenaga-pendidik', [TenagaPendidikController::class, 'index']);
            Route::post('/tenaga-pendidik/store', [TenagaPendidikController::class, 'store']);
            Route::put('/tenaga-pendidik/update/{id}', [TenagaPendidikController::class, 'update']);
            Route::delete('/tenaga-pendidik/destroy/{id}', [TenagaPendidikController::class, 'destroy']);
            Route::post('/tenaga-pendidik/import', [TenagaPendidikController::class, 'import']);

            Route::get('/jumlah-siswa-kelas', [TeachingClassStudentCountController::class, 'index']);
            Route::post('/jumlah-siswa-kelas', [TeachingClassStudentCountController::class, 'store']);
            Route::put('/jumlah-siswa-kelas/{classStudentCount}', [TeachingClassStudentCountController::class, 'update']);
        });

        Route::middleware(['role:super_admin,admin,pengurus,tenaga_pendidik'])->group(function () {
            Route::get('teaching-schedules', [TeachingScheduleController::class, 'index']);
            Route::get('teaching-schedules/create', [TeachingScheduleController::class, 'create']);
            Route::post('teaching-schedules', [TeachingScheduleController::class, 'store']);
            Route::get('teaching-schedules/{teaching_schedule}/edit', [TeachingScheduleController::class, 'edit']);
            Route::put('teaching-schedules/{teaching_schedule}', [TeachingScheduleController::class, 'update']);
            Route::delete('teaching-schedules/{teaching_schedule}', [TeachingScheduleController::class, 'destroy']);
            Route::get('teaching-schedules/get-teachers/{schoolId}', [TeachingScheduleController::class, 'getTeachersBySchool']);
            Route::get('teaching-schedules/import', [TeachingScheduleController::class, 'import']);
            Route::post('teaching-schedules/import', [TeachingScheduleController::class, 'processImport']);
            Route::get('teaching-schedules/school/{schoolId}/schedules', [TeachingScheduleController::class, 'showSchoolSchedules']);
            Route::delete('teaching-schedules/school/{schoolId}/schedules', [TeachingScheduleController::class, 'destroySchoolSchedules']);
            Route::get('teaching-schedules/school/{schoolId}/classes', [TeachingScheduleController::class, 'showSchoolClasses']);
            Route::post('teaching-schedules/filter', [TeachingScheduleController::class, 'filter']);
        });

        Route::middleware(['role:super_admin,admin'])->group(function () {
            Route::get('academic-calendar-events', [AcademicCalendarEventController::class, 'index']);
            Route::get('academic-calendar-events/create', [AcademicCalendarEventController::class, 'create']);
            Route::post('academic-calendar-events', [AcademicCalendarEventController::class, 'store']);
            Route::get('academic-calendar-events/{academic_calendar_event}/edit', [AcademicCalendarEventController::class, 'edit']);
            Route::put('academic-calendar-events/{academic_calendar_event}', [AcademicCalendarEventController::class, 'update']);
            Route::delete('academic-calendar-events/{academic_calendar_event}', [AcademicCalendarEventController::class, 'destroy']);

            Route::get('picket-schedule-periods', [PicketScheduleController::class, 'index']);
            Route::get('picket-schedule-periods/create', [PicketScheduleController::class, 'create']);
            Route::post('picket-schedule-periods', [PicketScheduleController::class, 'store']);
            Route::get('picket-schedule-periods/{picket_schedule_period}/edit', [PicketScheduleController::class, 'edit']);
            Route::put('picket-schedule-periods/{picket_schedule_period}', [PicketScheduleController::class, 'update']);
            Route::delete('picket-schedule-periods/{picket_schedule_period}', [PicketScheduleController::class, 'destroy']);
        });

        Route::prefix('sk-yayasan')->name('sekolah.sk-yayasan.')->group(function () {
            Route::get('/dokumen/{document}/download', [SkYayasanController::class, 'downloadDocument'])->name('documents.download');
            Route::get('/import-batches/{batch}/attachments/{type}', [SkYayasanController::class, 'downloadImportBatchAttachment'])->name('import-batches.attachments.download');

            Route::middleware(['role:admin'])->group(function () {
                Route::get('/perpanjangan', [SkYayasanController::class, 'schoolIndex'])->name('sekolah.index');
                Route::post('/perpanjangan', [SkYayasanController::class, 'storeSchoolSubmission'])->name('sekolah.store');
                Route::patch('/perpanjangan/import-batches/{batch}', [SkYayasanController::class, 'updateRejectedSchoolSubmission'])->name('sekolah.import-batches.update');
                Route::patch('/perpanjangan/import-batches/{batch}/rows', [SkYayasanController::class, 'updateSchoolImportBatchRows'])->name('sekolah.import-batches.rows.update');
                Route::get('/perpanjangan/template-import', [SkYayasanController::class, 'schoolImportTemplate'])->name('sekolah.template-import');
                Route::post('/perpanjangan/import', [SkYayasanController::class, 'importSchoolUsers'])->name('sekolah.import');
            });
        });

        Route::prefix('data-sekolah')->middleware(['role:super_admin,admin,admin_spp,pengurus'])->group(function () {
            Route::get('/siswa', [App\Http\Controllers\DataSekolahController::class, 'siswa']);
            Route::get('/guru', [App\Http\Controllers\DataSekolahController::class, 'guru']);
            Route::post('/update-siswa/{madrasahId}', [App\Http\Controllers\DataSekolahController::class, 'updateSiswa']);
            Route::post('/update-guru/{madrasahId}', [App\Http\Controllers\DataSekolahController::class, 'updateGuru']);
            Route::get('/data-siswa', [App\Http\Controllers\DataSiswaController::class, 'index']);
            Route::get('/data-siswa/export-upload-summary', [App\Http\Controllers\DataSiswaController::class, 'exportUploadSummary']);
            Route::get('/data-siswa/export-complete', [App\Http\Controllers\DataSiswaController::class, 'exportComplete']);
            Route::post('/data-siswa', [App\Http\Controllers\DataSiswaController::class, 'store']);
            Route::put('/data-siswa/bulk-update', [App\Http\Controllers\DataSiswaController::class, 'bulkUpdate']);
            Route::put('/data-siswa/{siswa}', [App\Http\Controllers\DataSiswaController::class, 'update']);
            Route::delete('/data-siswa/{siswa}', [App\Http\Controllers\DataSiswaController::class, 'destroy']);
            Route::post('/data-siswa/import', [App\Http\Controllers\DataSiswaController::class, 'import']);
            Route::get('/data-siswa/template', [App\Http\Controllers\DataSiswaController::class, 'template']);
        });
    });

    Route::fallback(function (\Illuminate\Http\Request $request) {
        $primaryBaseUrl = rtrim((string) config('app.url'), '/');
        $target = $primaryBaseUrl.$request->getRequestUri();

        if (in_array($request->method(), ['GET', 'HEAD'], true)) {
            return redirect()->away($target);
        }

        abort(404);
    });
});

// Keep this feature host-agnostic so it works with both local APP_URL and the
// sekolah.nuist.id deployment, while the role middleware remains restrictive.
Route::middleware(['auth', 'role:admin_yayasan'])
    ->prefix('pendataan-gtk')
    ->name('pendataan-gtk.')
    ->group(function () {
        Route::get('/', [PendataanGtkController::class, 'index'])->name('index');
        Route::get('/export', [PendataanGtkController::class, 'export'])->name('export');
        Route::get('/users/{user}/export-pdf', [PendataanGtkController::class, 'exportPdf'])->name('export-pdf');
        Route::get('/{madrasah}/export-pdf', [PendataanGtkController::class, 'exportSchoolPdfs'])->name('export-school-pdfs');
        Route::get('/users/{user}/documents/{document}', [PendataanGtkController::class, 'downloadDocument'])
            ->where('document', 'sk-awal|sk-akhir|ktp|foto-bebas')
            ->name('documents.download');
        Route::get('/users/{user}/documents/{document}/view', [PendataanGtkController::class, 'viewDocument'])
            ->where('document', 'sk-awal|sk-akhir|ktp|foto-resmi|foto-bebas')
            ->name('documents.view');
        Route::put('/users/{user}/documents', [PendataanGtkController::class, 'updateDocuments'])->name('documents.update');
        Route::get('/{madrasah}/documents/manage', [PendataanGtkController::class, 'manageDocuments'])->name('documents.manage');
        Route::post('/{madrasah}/documents/manage', [PendataanGtkController::class, 'storeManagedDocuments'])->name('documents.manage.store');
        Route::post('/{madrasah}/documents/manage/auto-match', [PendataanGtkController::class, 'autoMatchManagedPhotos'])->name('documents.manage.auto-match');
        Route::post('/{madrasah}/documents/manage/auto-match/confirm', [PendataanGtkController::class, 'confirmManagedPhotoMatch'])->name('documents.manage.auto-match.confirm');
        Route::get('/{madrasah}/documents/files/{gtkDocument}/view', [PendataanGtkController::class, 'viewManagedDocument'])
            ->name('documents.manage.view');
        Route::delete('/{madrasah}/documents/files/{gtkDocument}', [PendataanGtkController::class, 'destroyManagedDocumentFile'])
            ->name('documents.manage.file.destroy');
        Route::delete('/{madrasah}/documents/{user}/{type}', [PendataanGtkController::class, 'destroyManagedDocument'])
            ->where('type', 'ktp|sk_awal|sk_akhir|foto_resmi|foto_bebas')
            ->name('documents.manage.destroy');
        Route::post('/{madrasah}/documents/bulk', [PendataanGtkController::class, 'bulkUpdateDocuments'])->name('documents.bulk');
        Route::get('/{madrasah}/export', [PendataanGtkController::class, 'export'])->name('export-school');
        Route::get('/{madrasah}', [PendataanGtkController::class, 'show'])->middleware('role:admin_yayasan')->name('show');
        Route::put('/users/{user}', [PendataanGtkController::class, 'update'])->middleware('role:admin_yayasan')->name('update');
    });

/*
|--------------------------------------------------------------------------
| MGMP subdomain
|--------------------------------------------------------------------------
|
| Host alias for the existing MGMP module. Existing /mgmp routes on the
| primary host remain unchanged. The subdomain only exposes MGMP-related
| pages and redirects everything else back to the primary host.
|
*/
Route::domain('mgmp.nuist.id')->group(function () {
    Route::get('/', [App\Http\Controllers\MGMPController::class, 'index']);
    Route::get('/dashboard', [App\Http\Controllers\MGMPController::class, 'dashboard'])
        ->middleware(['auth', 'role:super_admin,admin,pengurus,mgmp']);

    Route::middleware(['guest'])->group(function () {
        Route::get('/login', [App\Http\Controllers\Auth\LoginController::class, 'showLoginForm']);
        Route::post('/login', [App\Http\Controllers\Auth\LoginController::class, 'login'])
            ->middleware('throttle:6,1');
        Route::get('/password/reset', [App\Http\Controllers\Auth\ForgotPasswordController::class, 'showLinkRequestForm']);
        Route::post('/password/email', [App\Http\Controllers\Auth\ForgotPasswordController::class, 'sendResetLinkEmail']);
        Route::get('/password/reset/{token}', [App\Http\Controllers\Auth\ResetPasswordController::class, 'showResetForm']);
        Route::post('/password/reset', [App\Http\Controllers\Auth\ResetPasswordController::class, 'reset']);
    });

    Route::middleware(['auth'])->group(function () {
        Route::post('/logout', [App\Http\Controllers\Auth\LoginController::class, 'logout'])
            ->middleware('throttle:10,1');
        Route::post('/update-password/{id}', [App\Http\Controllers\HomeController::class, 'updatePassword'])
            ->middleware('throttle:5,1')
            ->whereNumber('id');

        Route::get('/foto/mgmp-attendance/{attendance}', [App\Http\Controllers\FotoController::class, 'showMgmpAttendance'])
            ->name('foto.mgmp_attendance.domain');

        Route::middleware(['role:super_admin'])->group(function () {
            Route::get('/admin/mgmp-dashboard', [App\Http\Controllers\MGMPController::class, 'superAdminDashboard']);
            Route::get('/admin/create-mgmp-user', [App\Http\Controllers\MGMPController::class, 'createMgmpUser']);
            Route::post('/admin/create-mgmp-user', [App\Http\Controllers\MGMPController::class, 'storeMgmpUser']);
            Route::get('/admin/mgmp-reset-uploads', [App\Http\Controllers\MGMPController::class, 'superAdminResetUploads']);
        });

        Route::middleware(['role:super_admin,admin,pengurus,mgmp'])->prefix('mgmp')->group(function () {
            Route::get('/', [App\Http\Controllers\MGMPController::class, 'index']);
            Route::get('/dashboard', [App\Http\Controllers\MGMPController::class, 'dashboard']);
            Route::get('/data-anggota', [App\Http\Controllers\MGMPController::class, 'dataAnggota']);
            Route::get('/data-mgmp', [App\Http\Controllers\MGMPController::class, 'manage']);
            Route::get('/laporan', [App\Http\Controllers\MGMPController::class, 'laporan']);
            Route::post('/laporan', [App\Http\Controllers\MGMPController::class, 'storeLaporan']);
            Route::put('/laporan/{report}', [App\Http\Controllers\MGMPController::class, 'updateLaporan']);
            Route::post('/laporan/{report}/cancel', [App\Http\Controllers\MGMPController::class, 'cancelLaporan']);
            Route::post('/', [App\Http\Controllers\MGMPController::class, 'store']);
            Route::put('/{id}', [App\Http\Controllers\MGMPController::class, 'update']);
            Route::delete('/{id}', [App\Http\Controllers\MGMPController::class, 'destroy']);
            Route::post('/import', [App\Http\Controllers\MGMPController::class, 'import']);
            Route::post('/store-member', [App\Http\Controllers\MGMPController::class, 'storeMember']);
            Route::delete('/members/{member}', [App\Http\Controllers\MGMPController::class, 'destroyMember']);
            Route::get('/academica', [App\Http\Controllers\MGMPController::class, 'academica']);
            Route::post('/academica/upload', [App\Http\Controllers\MGMPController::class, 'uploadAcademica']);
            Route::post('/academica/article-upload', [App\Http\Controllers\MGMPController::class, 'uploadAcademicaArticle']);
            Route::post('/academica/reset-update', [App\Http\Controllers\MGMPController::class, 'storeAcademicaResetUpdate'])
                ->middleware(['throttle:10,1']);
            Route::post('/logout', [App\Http\Controllers\MGMPController::class, 'logout'])
                ->middleware(['throttle:10,1']);
        });

        Route::middleware(['role:super_admin,admin,pengurus,mgmp,tenaga_pendidik'])->prefix('mgmp')->group(function () {
            Route::get('/kegiatan/{report}/presensi', [App\Http\Controllers\MGMPController::class, 'presensiKegiatan']);
            Route::post('/kegiatan/{report}/presensi', [App\Http\Controllers\MGMPController::class, 'storePresensiKegiatan']);
        });
    });

    Route::fallback(function (\Illuminate\Http\Request $request) {
        $primaryBaseUrl = rtrim((string) config('app.url'), '/');
        $target = $primaryBaseUrl.$request->getRequestUri();

        if (in_array($request->method(), ['GET', 'HEAD'], true)) {
            return redirect()->away($target);
        }

        abort(404);
    });
});

/*
|--------------------------------------------------------------------------
| Finance subdomain
|--------------------------------------------------------------------------
|
| Host alias for the existing finance modules. This subdomain combines the
| current UPPM area, operator SPP management, and SPP siswa pages using the
| same controllers, middleware, and views. Existing routes on the primary
| host remain unchanged.
|
*/
Route::domain('keuangan.nuist.id')->group(function () {
    $financeHomeRedirect = function () {
        if (! Auth::check()) {
            return redirect('/login');
        }

        $user = Auth::user();
        $normalizedRole = preg_replace('/\s+/', '_', trim(strtolower((string) ($user->role ?? '')))) ?? '';

        if ($normalizedRole === 'admin_spp') {
            return redirect('/spp-siswa/dashboard');
        }

        if (in_array($normalizedRole, ['super_admin', 'pengurus'], true)) {
            return redirect('/uppm');
        }

        return redirect()->away(rtrim((string) config('app.url'), '/').'/dashboard');
    };

    Route::get('/', $financeHomeRedirect);

    Route::middleware(['guest'])->group(function () {
        Route::get('/login', [App\Http\Controllers\Auth\LoginController::class, 'showLoginForm']);
        Route::post('/login', function (\Illuminate\Http\Request $request) {
            $credentials = $request->validate([
                'email' => ['required', 'string'],
                'password' => ['required', 'string'],
            ]);

            if (! \Illuminate\Support\Facades\Auth::attempt($credentials, $request->boolean('remember'))) {
                return back()
                    ->withErrors(['email' => 'Email atau password tidak sesuai.'])
                    ->withInput($request->only('email'));
            }

            $request->session()->regenerate();
            $request->session()->regenerateToken();

            $user = \Illuminate\Support\Facades\Auth::user();
            $normalizedRole = preg_replace('/\s+/', '_', trim(strtolower((string) ($user->role ?? '')))) ?? '';

            if ($normalizedRole !== 'admin') {
                \Illuminate\Support\Facades\Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()
                    ->withErrors(['email' => 'Login SPMB hanya untuk akun Admin sekolah.'])
                    ->withInput($request->only('email'));
            }

            if (isset($user->is_active) && ! $user->is_active) {
                \Illuminate\Support\Facades\Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()
                    ->withErrors(['email' => 'Akun Anda saat ini dinonaktifkan.'])
                    ->withInput($request->only('email'));
            }

            if ((int) ($user->madrasah_id ?? 0) <= 0 || ! $user->sekolah) {
                \Illuminate\Support\Facades\Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()
                    ->withErrors(['email' => 'Akun admin ini belum terhubung ke sekolah.'])
                    ->withInput($request->only('email'));
            }

            return redirect('/ppdb/sekolah/dashboard');
        })->middleware('throttle:6,1');
        Route::get('/password/reset', [App\Http\Controllers\Auth\ForgotPasswordController::class, 'showLinkRequestForm']);
        Route::post('/password/email', [App\Http\Controllers\Auth\ForgotPasswordController::class, 'sendResetLinkEmail']);
        Route::get('/password/reset/{token}', [App\Http\Controllers\Auth\ResetPasswordController::class, 'showResetForm']);
        Route::post('/password/reset', [App\Http\Controllers\Auth\ResetPasswordController::class, 'reset']);

        Route::get('/login/operator-spp', [App\Http\Controllers\Auth\LoginController::class, 'showSppOperatorLoginForm']);
        Route::post('/login/operator-spp', [App\Http\Controllers\Auth\LoginController::class, 'loginSppOperator'])
            ->middleware('throttle:6,1');

        Route::get('/register/operator-spp', [App\Http\Controllers\SppOperatorController::class, 'registerForm']);
        Route::get('/register/operator-spp/lookup-school', [App\Http\Controllers\SppOperatorController::class, 'lookupSchool']);
        Route::post('/register/operator-spp', [App\Http\Controllers\SppOperatorController::class, 'registerStore'])
            ->middleware('throttle:6,1');
    });

    Route::get('/uppm/pembayaran/check-tagihan', [App\Http\Controllers\PembayaranController::class, 'checkTagihan']);

    Route::middleware(['auth'])->group(function () use ($financeHomeRedirect) {
        Route::get('/dashboard', $financeHomeRedirect);

        Route::post('/logout', [App\Http\Controllers\Auth\LoginController::class, 'logout'])
            ->middleware('throttle:10,1');
        Route::post('/update-password/{id}', [App\Http\Controllers\HomeController::class, 'updatePassword'])
            ->middleware('throttle:5,1')
            ->whereNumber('id');

        Route::prefix('masterdata')->middleware(['role:super_admin'])->group(function () {
            Route::get('/operator-spp', [App\Http\Controllers\SppOperatorController::class, 'index']);
            Route::post('/operator-spp/{registration}/approve', [App\Http\Controllers\SppOperatorController::class, 'approve']);
            Route::post('/operator-spp/{registration}/reject', [App\Http\Controllers\SppOperatorController::class, 'reject']);
            Route::put('/operator-spp/accounts/{user}', [App\Http\Controllers\SppOperatorController::class, 'updateAccount']);
            Route::patch('/operator-spp/accounts/{user}/status', [App\Http\Controllers\SppOperatorController::class, 'updateAccountStatus']);
        });

        Route::prefix('data-sekolah')->middleware(['role:super_admin,admin,admin_spp,pengurus'])->group(function () {
            Route::get('/siswa', [App\Http\Controllers\DataSekolahController::class, 'siswa']);
            Route::get('/guru', [App\Http\Controllers\DataSekolahController::class, 'guru']);
            Route::post('/update-siswa/{madrasahId}', [App\Http\Controllers\DataSekolahController::class, 'updateSiswa']);
            Route::post('/update-guru/{madrasahId}', [App\Http\Controllers\DataSekolahController::class, 'updateGuru']);
            Route::get('/data-siswa', [App\Http\Controllers\DataSiswaController::class, 'index']);
            Route::get('/data-siswa/export-upload-summary', [App\Http\Controllers\DataSiswaController::class, 'exportUploadSummary']);
            Route::get('/data-siswa/export-complete', [App\Http\Controllers\DataSiswaController::class, 'exportComplete']);
            Route::post('/data-siswa', [App\Http\Controllers\DataSiswaController::class, 'store']);
            Route::put('/data-siswa/bulk-update', [App\Http\Controllers\DataSiswaController::class, 'bulkUpdate']);
            Route::put('/data-siswa/{siswa}', [App\Http\Controllers\DataSiswaController::class, 'update']);
            Route::delete('/data-siswa/{siswa}', [App\Http\Controllers\DataSiswaController::class, 'destroy']);
            Route::post('/data-siswa/import', [App\Http\Controllers\DataSiswaController::class, 'import']);
            Route::get('/data-siswa/template', [App\Http\Controllers\DataSiswaController::class, 'template']);
        });

        Route::prefix('spp-siswa')->middleware(['role:super_admin,admin_spp,pengurus'])->group(function () {
            Route::get('/dashboard', [App\Http\Controllers\SppSiswaController::class, 'dashboard']);
            Route::get('/tagihan', [App\Http\Controllers\SppSiswaController::class, 'tagihan']);
            Route::post('/tagihan', [App\Http\Controllers\SppSiswaController::class, 'storeTagihan']);
            Route::post('/tagihan/bulk', [App\Http\Controllers\SppSiswaController::class, 'storeBulkTagihan']);
            Route::post('/tagihan/import', [App\Http\Controllers\SppSiswaController::class, 'importTagihan']);
            Route::get('/tagihan/template', [App\Http\Controllers\SppSiswaController::class, 'templateTagihan']);
            Route::delete('/tagihan/{bill}', [App\Http\Controllers\SppSiswaController::class, 'destroyTagihan']);
            Route::post('/tagihan/{bill}/generate-bni-va', [App\Http\Controllers\SppSiswaPaymentController::class, 'generateBniVa']);
            Route::get('/transaksi', [App\Http\Controllers\SppSiswaController::class, 'transaksi']);
            Route::post('/transaksi', [App\Http\Controllers\SppSiswaController::class, 'storeTransaksi']);
            Route::get('/laporan', [App\Http\Controllers\SppSiswaController::class, 'laporan']);
            Route::get('/pengaturan', [App\Http\Controllers\SppSiswaController::class, 'pengaturan']);
            Route::post('/pengaturan', [App\Http\Controllers\SppSiswaController::class, 'storePengaturan']);
            Route::put('/pengaturan/{setting}', [App\Http\Controllers\SppSiswaController::class, 'updatePengaturan']);
        });

        Route::prefix('uppm')->middleware(['role:super_admin,pengurus'])->group(function () {
            Route::get('/', [App\Http\Controllers\UppmController::class, 'index']);
            Route::get('/data-sekolah', [App\Http\Controllers\UppmController::class, 'dataSekolah']);
            Route::get('/perhitungan-iuran', [App\Http\Controllers\UppmController::class, 'perhitunganIuran']);
            Route::get('/tagihan', [App\Http\Controllers\UppmController::class, 'tagihan']);
            Route::get('/invoice', [App\Http\Controllers\UppmController::class, 'invoice']);
            Route::get('/invoice/download', [App\Http\Controllers\UppmController::class, 'downloadInvoice']);
            Route::get('/pengaturan', [App\Http\Controllers\UppmController::class, 'pengaturan']);
            Route::post('/pengaturan', [App\Http\Controllers\UppmController::class, 'storePengaturan']);
            Route::put('/pengaturan/{id}', [App\Http\Controllers\UppmController::class, 'updatePengaturan']);
            Route::delete('/pengaturan/{id}', [App\Http\Controllers\UppmController::class, 'destroyPengaturan']);
            Route::post('/store-tagihan', [App\Http\Controllers\UppmController::class, 'storeTagihan']);

            Route::get('/pembayaran', [App\Http\Controllers\PembayaranController::class, 'index']);
            Route::get('/pembayaran/{madrasah_id}', [App\Http\Controllers\PembayaranController::class, 'detail']);
            Route::post('/pembayaran/cash', [App\Http\Controllers\PembayaranController::class, 'pembayaranCash']);
            Route::post('/pembayaran/midtrans', [App\Http\Controllers\PembayaranController::class, 'pembayaranMidtrans']);
        });

        Route::post('/uppm/pembayaran/midtrans/result', [App\Http\Controllers\PembayaranController::class, 'paymentResult'])
            ->middleware(['role:super_admin,pengurus', 'throttle:10,1']);
        Route::post('/uppm/pembayaran/success', [App\Http\Controllers\PembayaranController::class, 'paymentSuccess'])
            ->middleware(['role:super_admin,pengurus', 'throttle:10,1']);
        Route::post('/uppm/pembayaran/check-status', [App\Http\Controllers\PembayaranController::class, 'checkPaymentStatus'])
            ->middleware(['role:super_admin,pengurus', 'throttle:10,1']);
    });

    Route::fallback(function (\Illuminate\Http\Request $request) {
        $primaryBaseUrl = rtrim((string) config('app.url'), '/');
        $target = $primaryBaseUrl.$request->getRequestUri();

        if (in_array($request->method(), ['GET', 'HEAD'], true)) {
            return redirect()->away($target);
        }

        abort(404);
    });
});

/*
|--------------------------------------------------------------------------
| Super admin subdomain
|--------------------------------------------------------------------------
|
| Host alias for the existing super admin portal. This keeps the current
| controllers, middleware, and views intact while exposing the main
| super_admin menus on admin.nuist.id. Existing routes on the primary host
| remain unchanged.
|
*/
Route::domain('admin.nuist.id')->group(function () {
    $superAdminHomeRedirect = function () {
        if (! Auth::check()) {
            return redirect('/login');
        }

        $user = Auth::user();
        $normalizedRole = preg_replace('/\s+/', '_', trim(strtolower((string) ($user->role ?? '')))) ?? '';

        if ($normalizedRole === 'super_admin') {
            return redirect('/dashboard');
        }

        return redirect()->away(rtrim((string) config('app.url'), '/').'/dashboard');
    };

    Route::get('/', $superAdminHomeRedirect);

    Route::get('/csrf-token', function () {
        return response()->json(['token' => csrf_token()]);
    });

    Route::middleware(['guest'])->group(function () {
        Route::get('/login', [App\Http\Controllers\Auth\LoginController::class, 'showLoginForm']);
        Route::post('/login', [App\Http\Controllers\Auth\LoginController::class, 'login'])
            ->middleware('throttle:6,1');
        Route::get('/password/reset', [App\Http\Controllers\Auth\ForgotPasswordController::class, 'showLinkRequestForm']);
        Route::post('/password/email', [App\Http\Controllers\Auth\ForgotPasswordController::class, 'sendResetLinkEmail']);
        Route::get('/password/reset/{token}', [App\Http\Controllers\Auth\ResetPasswordController::class, 'showResetForm']);
        Route::post('/password/reset', [App\Http\Controllers\Auth\ResetPasswordController::class, 'reset']);
    });

    Route::middleware(['auth'])->group(function () use ($superAdminHomeRedirect) {
        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->middleware('role:super_admin');
        Route::post('/logout', [App\Http\Controllers\Auth\LoginController::class, 'logout'])
            ->middleware('throttle:10,1');
        Route::get('/email/verify', [App\Http\Controllers\Auth\VerificationController::class, 'show']);
        Route::get('/email/verify/{id}/{hash}', [App\Http\Controllers\Auth\VerificationController::class, 'verify'])
            ->middleware('signed');
        Route::post('/email/resend', [App\Http\Controllers\Auth\VerificationController::class, 'resend'])
            ->middleware('throttle:6,1');
        Route::get('/password/confirm', [App\Http\Controllers\Auth\ConfirmPasswordController::class, 'showConfirmForm']);
        Route::post('/password/confirm', [App\Http\Controllers\Auth\ConfirmPasswordController::class, 'confirm']);
        Route::post('/update-password/{id}', [App\Http\Controllers\HomeController::class, 'updatePassword'])
            ->middleware('throttle:5,1')
            ->whereNumber('id');
        Route::post('/clear-cache', function () {
            try {
                \Artisan::call('cache:clear');
                \Artisan::call('config:clear');

                return response()->json([
                    'success' => true,
                    'message' => 'Cache berhasil dibersihkan',
                ]);
            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal membersihkan cache: '.$e->getMessage(),
                ], 500);
            }
        })->middleware(['role:super_admin', 'throttle:5,1']);

        Route::middleware(['role:super_admin'])->group(function () {
            Route::get('/dashboard', [DashboardController::class, 'index']);

            Route::get('/development-history', [DevelopmentHistoryController::class, 'index']);
            Route::get('/development-history/sync', [DevelopmentHistoryController::class, 'syncMigrations']);
            Route::get('/development-history/export/{format}', [DevelopmentHistoryController::class, 'export']);
            Route::post('/admin/run-commit-tracking', [DevelopmentHistoryController::class, 'runCommitTracking']);
            Route::post('/admin/regenerate-documentation', [DevelopmentHistoryController::class, 'regenerateDocumentation']);
            Route::get('/active-users', [App\Http\Controllers\ActiveUsersController::class, 'index']);

            Route::get('/fake-location', [App\Http\Controllers\FakeLocationController::class, 'index']);
            Route::get('/chat', [App\Http\Controllers\ChatController::class, 'index']);

            Route::get('/app-settings', [App\Http\Controllers\AppSettingsController::class, 'index']);
            Route::put('/app-settings', [App\Http\Controllers\AppSettingsController::class, 'update']);
            Route::post('/app-settings/update-version', [App\Http\Controllers\AppSettingsController::class, 'updateVersion']);
            Route::post('/app-settings/check-updates', [App\Http\Controllers\AppSettingsController::class, 'checkForUpdates'])
                ->middleware('throttle:5,1');
            Route::post('/app-settings/turn-off-debug', [App\Http\Controllers\AppSettingsController::class, 'turnOffDebug']);

            Route::get('/presensi-admin/settings', [PresensiAdminController::class, 'settings']);
            Route::post('/presensi-admin/settings', [PresensiAdminController::class, 'updateSettings']);
            Route::get('/presensi-admin/kiosk-devices', [App\Http\Controllers\Admin\AttendanceKioskDeviceController::class, 'index']);
            Route::post('/presensi-admin/kiosk-devices', [App\Http\Controllers\Admin\AttendanceKioskDeviceController::class, 'store']);
            Route::delete('/presensi-admin/kiosk-devices/{device}', [App\Http\Controllers\Admin\AttendanceKioskDeviceController::class, 'destroy']);
            Route::patch('/presensi-admin/kiosk-devices/{device}/toggle', [App\Http\Controllers\Admin\AttendanceKioskDeviceController::class, 'toggle']);
            Route::post('/presensi-admin/kiosk-devices/{device}/sync-ip', [App\Http\Controllers\Admin\AttendanceKioskDeviceController::class, 'syncCurrentIp']);
            Route::get('/presensi-admin', [PresensiAdminController::class, 'index']);
            Route::get('/presensi-admin/data', [PresensiAdminController::class, 'getData']);
            Route::get('/presensi-admin/summary', [PresensiAdminController::class, 'getSummary']);
            Route::get('/presensi-admin/detail/{userId}', [PresensiAdminController::class, 'getDetail']);
            Route::get('/presensi-admin/madrasah-detail/{madrasahId}', [PresensiAdminController::class, 'getMadrasahDetail']);
            Route::get('/presensi-admin/madrasah/{madrasahId}', [PresensiAdminController::class, 'showMadrasahDetail']);
            Route::get('/presensi-admin/export', [PresensiAdminController::class, 'export']);
            Route::get('/presensi-admin/export-madrasah/{madrasahId}', [PresensiAdminController::class, 'exportMadrasah']);
            Route::get('/presensi-admin/export-excel', [PresensiAdminController::class, 'exportExcel']);
            Route::get('/presensi/rekap/pdf/{madrasahId}/{bulan}', [PresensiController::class, 'pdfRekap']);

            Route::get('teaching-schedules', [App\Http\Controllers\TeachingScheduleController::class, 'index']);
            Route::get('teaching-schedules/create', [App\Http\Controllers\TeachingScheduleController::class, 'create']);
            Route::post('teaching-schedules', [App\Http\Controllers\TeachingScheduleController::class, 'store']);
            Route::get('teaching-schedules/{teaching_schedule}/edit', [App\Http\Controllers\TeachingScheduleController::class, 'edit']);
            Route::put('teaching-schedules/{teaching_schedule}', [App\Http\Controllers\TeachingScheduleController::class, 'update']);
            Route::delete('teaching-schedules/{teaching_schedule}', [App\Http\Controllers\TeachingScheduleController::class, 'destroy']);
            Route::get('teaching-schedules/get-teachers/{schoolId}', [App\Http\Controllers\TeachingScheduleController::class, 'getTeachersBySchool']);
            Route::get('teaching-schedules/import', [App\Http\Controllers\TeachingScheduleController::class, 'import']);
            Route::post('teaching-schedules/import', [App\Http\Controllers\TeachingScheduleController::class, 'processImport']);
            Route::get('teaching-schedules/school/{schoolId}/schedules', [App\Http\Controllers\TeachingScheduleController::class, 'showSchoolSchedules']);
            Route::delete('teaching-schedules/school/{schoolId}/schedules', [App\Http\Controllers\TeachingScheduleController::class, 'destroySchoolSchedules']);
            Route::get('teaching-schedules/school/{schoolId}/classes', [App\Http\Controllers\TeachingScheduleController::class, 'showSchoolClasses']);
            Route::post('teaching-schedules/filter', [App\Http\Controllers\TeachingScheduleController::class, 'filter']);

            Route::get('academic-calendar-events', [AcademicCalendarEventController::class, 'index']);
            Route::get('academic-calendar-events/create', [AcademicCalendarEventController::class, 'create']);
            Route::post('academic-calendar-events', [AcademicCalendarEventController::class, 'store']);
            Route::get('academic-calendar-events/{academic_calendar_event}/edit', [AcademicCalendarEventController::class, 'edit']);
            Route::put('academic-calendar-events/{academic_calendar_event}', [AcademicCalendarEventController::class, 'update']);
            Route::delete('academic-calendar-events/{academic_calendar_event}', [AcademicCalendarEventController::class, 'destroy']);

            Route::get('picket-schedule-periods', [PicketScheduleController::class, 'index']);
            Route::get('picket-schedule-periods/create', [PicketScheduleController::class, 'create']);
            Route::post('picket-schedule-periods', [PicketScheduleController::class, 'store']);
            Route::get('picket-schedule-periods/{picket_schedule_period}/edit', [PicketScheduleController::class, 'edit']);
            Route::put('picket-schedule-periods/{picket_schedule_period}', [PicketScheduleController::class, 'update']);
            Route::delete('picket-schedule-periods/{picket_schedule_period}', [PicketScheduleController::class, 'destroy']);

            Route::get('holidays', [HolidayController::class, 'index']);
            Route::post('holidays', [HolidayController::class, 'store']);
            Route::put('holidays/{holiday}', [HolidayController::class, 'update']);
            Route::delete('holidays/{holiday}', [HolidayController::class, 'destroy']);

            Route::prefix('masterdata')->group(function () {
                Route::get('/admin', [AdminController::class, 'index']);
                Route::post('/admin/store', [AdminController::class, 'store']);
                Route::post('/admin/import', [AdminController::class, 'import']);
                Route::put('/admin/update/{id}', [AdminController::class, 'update']);
                Route::delete('/admin/{admin}', [AdminController::class, 'destroy'])->whereNumber('admin');

                Route::get('/pengurus', [App\Http\Controllers\PengurusController::class, 'index']);
                Route::post('/pengurus/store', [App\Http\Controllers\PengurusController::class, 'store']);
                Route::put('/pengurus/update/{id}', [App\Http\Controllers\PengurusController::class, 'update']);
                Route::delete('/pengurus/{pengurus}', [App\Http\Controllers\PengurusController::class, 'destroy']);

                Route::get('/yayasan', [App\Http\Controllers\YayasanController::class, 'index']);
                Route::post('/yayasan/store', [App\Http\Controllers\YayasanController::class, 'store']);
                Route::put('/yayasan/update/{id}', [App\Http\Controllers\YayasanController::class, 'update']);
                Route::delete('/yayasan/destroy/{id}', [App\Http\Controllers\YayasanController::class, 'destroy']);

                Route::get('/operator-spp', [App\Http\Controllers\SppOperatorController::class, 'index']);
                Route::post('/operator-spp/{registration}/approve', [App\Http\Controllers\SppOperatorController::class, 'approve']);
                Route::post('/operator-spp/{registration}/reject', [App\Http\Controllers\SppOperatorController::class, 'reject']);
                Route::put('/operator-spp/accounts/{user}', [App\Http\Controllers\SppOperatorController::class, 'updateAccount']);
                Route::patch('/operator-spp/accounts/{user}/status', [App\Http\Controllers\SppOperatorController::class, 'updateAccountStatus']);

                Route::get('/dps', [DpsController::class, 'index']);
                Route::get('/dps/create', [DpsController::class, 'create']);
                Route::post('/dps', [DpsController::class, 'store']);
                Route::post('/dps/import', [DpsController::class, 'import']);
                Route::get('/dps/import-credentials/{token}', [DpsController::class, 'downloadCredentials']);
                Route::get('/dps/accounts/export', [DpsController::class, 'exportAccounts']);
                Route::get('/dps/{madrasah}', [DpsController::class, 'show']);
                Route::get('/dps/member/{member}/edit', [DpsController::class, 'edit']);
                Route::put('/dps/member/{member}', [DpsController::class, 'update']);
                Route::delete('/dps/member/{member}', [DpsController::class, 'destroy']);

                Route::get('/madrasah', [MadrasahController::class, 'index']);
                Route::post('/madrasah/store', [MadrasahController::class, 'store']);
                Route::put('/madrasah/update/{id}', [MadrasahController::class, 'update']);
                Route::delete('/madrasah/destroy/{id}', [MadrasahController::class, 'destroy']);
                Route::post('/madrasah/import', [MadrasahController::class, 'import']);
                Route::get('/madrasah/profile', [MadrasahController::class, 'profile']);
                Route::get('/madrasah/{id}/detail', [MadrasahController::class, 'detail']);

                Route::get('/tenaga-pendidik', [TenagaPendidikController::class, 'index']);
                Route::post('/tenaga-pendidik/store', [TenagaPendidikController::class, 'store']);
                Route::put('/tenaga-pendidik/update/{id}', [TenagaPendidikController::class, 'update']);
                Route::delete('/tenaga-pendidik/destroy/{id}', [TenagaPendidikController::class, 'destroy']);
                Route::post('/tenaga-pendidik/import', [TenagaPendidikController::class, 'import']);

                Route::get('/jumlah-siswa-kelas', [TeachingClassStudentCountController::class, 'index']);
                Route::post('/jumlah-siswa-kelas', [TeachingClassStudentCountController::class, 'store']);
                Route::put('/jumlah-siswa-kelas/{classStudentCount}', [TeachingClassStudentCountController::class, 'update']);

                Route::get('/status-kepegawaian', [StatusKepegawaianController::class, 'index']);
                Route::post('/status-kepegawaian/store', [StatusKepegawaianController::class, 'store']);
                Route::put('/status-kepegawaian/update/{id}', [StatusKepegawaianController::class, 'update']);
                Route::delete('/status-kepegawaian/destroy/{id}', [StatusKepegawaianController::class, 'destroy']);
                Route::post('/status-kepegawaian/import', [StatusKepegawaianController::class, 'import']);

                Route::get('/tahun-pelajaran', [App\Http\Controllers\TahunPelajaranController::class, 'index']);
                Route::post('/tahun-pelajaran/store', [App\Http\Controllers\TahunPelajaranController::class, 'store']);
                Route::put('/tahun-pelajaran/update/{id}', [App\Http\Controllers\TahunPelajaranController::class, 'update']);
                Route::delete('/tahun-pelajaran/destroy/{id}', [App\Http\Controllers\TahunPelajaranController::class, 'destroy']);
                Route::post('/tahun-pelajaran/import', [App\Http\Controllers\TahunPelajaranController::class, 'import']);
            });

            Route::prefix('admin-masterdata')->group(function () {
                Route::get('/data-madrasah', [App\Http\Controllers\DataMadrasahController::class, 'index']);
                Route::get('/data-madrasah/export', [App\Http\Controllers\DataMadrasahController::class, 'export']);

                Route::get('/broadcast-numbers', [App\Http\Controllers\BroadcastNumberController::class, 'index']);
                Route::post('/broadcast-numbers/store', [App\Http\Controllers\BroadcastNumberController::class, 'store']);
                Route::put('/broadcast-numbers/update/{id}', [App\Http\Controllers\BroadcastNumberController::class, 'update']);
                Route::delete('/broadcast-numbers/destroy/{id}', [App\Http\Controllers\BroadcastNumberController::class, 'destroy']);
                Route::post('/broadcast-numbers/send-broadcast', [App\Http\Controllers\BroadcastNumberController::class, 'sendBroadcast']);
                Route::post('/broadcast-numbers/test-connection', [App\Http\Controllers\BroadcastNumberController::class, 'testConnection']);
            });

            Route::prefix('sk-yayasan')->group(function () {
                Route::get('/dokumen/{document}/download', [SkYayasanController::class, 'downloadDocument']);
                Route::get('/import-batches/{batch}/attachments/{type}', [SkYayasanController::class, 'downloadImportBatchAttachment']);
                Route::get('/dashboard', [SkYayasanController::class, 'dashboard']);
                Route::get('/pengajuan', [SkYayasanController::class, 'superAdminPengajuan']);
                Route::get('/pengajuan/export-sekolah-summary', [SkYayasanController::class, 'exportSchoolSubmissionSummary']);
                Route::get('/pengajuan/import-batches/{batch}/export-pdf', [SkYayasanController::class, 'exportImportBatchPdf']);
                Route::patch('/pengajuan/{submission}/status', [SkYayasanController::class, 'updateSubmissionStatus']);
                Route::patch('/import-batches/{batch}/rows', [SkYayasanController::class, 'updateImportBatchRows']);
                Route::patch('/import-batches/{batch}/review', [SkYayasanController::class, 'reviewImportBatch']);
                Route::delete('/import-batches/{batch}', [SkYayasanController::class, 'destroyImportBatch']);
                Route::get('/template', [SkYayasanController::class, 'templateIndex']);
                Route::post('/template', [SkYayasanController::class, 'storeTemplate']);
                Route::post('/template/{template}/duplicate', [SkYayasanController::class, 'duplicateTemplate']);
                Route::match(['post', 'put'], '/template/preview-pdf', [SkYayasanController::class, 'previewTemplatePdf']);
                Route::put('/template/{template}', [SkYayasanController::class, 'updateTemplate']);
                Route::delete('/template/{template}', [SkYayasanController::class, 'destroyTemplate']);
                Route::get('/generate', [SkYayasanController::class, 'generateIndex']);
                Route::patch('/generate/settings', [SkYayasanController::class, 'updateGenerateSettings']);
                Route::post('/generate/regenerate-all', [SkYayasanController::class, 'regenerateAllDocuments']);
                Route::patch('/generate/lock-all', [SkYayasanController::class, 'lockAllDocumentNumbers']);
                Route::get('/generate/sekolah/{madrasah}', [SkYayasanController::class, 'generateSchoolIndex']);
                Route::patch('/generate/sekolah/{madrasah}/submission-letter', [SkYayasanController::class, 'updateGenerateSchoolSubmissionLetter']);
                Route::patch('/generate/sekolah/{madrasah}/lock-number', [SkYayasanController::class, 'lockSchoolDocumentNumbers']);
                Route::post('/generate/sekolah/{madrasah}/pdf', [SkYayasanController::class, 'generateSchoolPdf']);
                Route::post('/generate', [SkYayasanController::class, 'generateDocument']);
                Route::patch('/generate/{document}/publish', [SkYayasanController::class, 'publishDocument']);
            });

            Route::prefix('admin')->group(function () {
                Route::get('/pending-registrations', [App\Http\Controllers\Admin\PendingRegistrationController::class, 'index']);
                Route::post('/pending-registrations/{id}/approve', [App\Http\Controllers\Admin\PendingRegistrationController::class, 'approve']);
                Route::post('/pending-registrations/{id}/reject', [App\Http\Controllers\Admin\PendingRegistrationController::class, 'reject']);
                Route::get('/laporan-akhir-tahun', [App\Http\Controllers\Admin\LaporanAkhirTahunAdminController::class, 'index']);
                Route::get('/laporan-akhir-tahun/pdf/{id}', [App\Http\Controllers\Admin\LaporanAkhirTahunAdminController::class, 'pdf']);
                Route::get('/simfoni', [App\Http\Controllers\Admin\SimfoniAdminController::class, 'index']);
                Route::get('/simfoni/pdf/{id}', [App\Http\Controllers\Admin\SimfoniAdminController::class, 'pdfSimfoni']);
                Route::get('/mgmp-dashboard', [App\Http\Controllers\MGMPController::class, 'superAdminDashboard']);
                Route::get('/create-mgmp-user', [App\Http\Controllers\MGMPController::class, 'createMgmpUser']);
                Route::post('/create-mgmp-user', [App\Http\Controllers\MGMPController::class, 'storeMgmpUser']);
                Route::get('/mgmp-reset-uploads', [App\Http\Controllers\MGMPController::class, 'superAdminResetUploads']);
            });

            Route::prefix('data-sekolah')->group(function () {
                Route::get('/siswa', [App\Http\Controllers\DataSekolahController::class, 'siswa']);
                Route::get('/guru', [App\Http\Controllers\DataSekolahController::class, 'guru']);
                Route::post('/update-siswa/{madrasahId}', [App\Http\Controllers\DataSekolahController::class, 'updateSiswa']);
                Route::post('/update-guru/{madrasahId}', [App\Http\Controllers\DataSekolahController::class, 'updateGuru']);
                Route::get('/data-siswa', [App\Http\Controllers\DataSiswaController::class, 'index']);
                Route::get('/data-siswa/export-upload-summary', [App\Http\Controllers\DataSiswaController::class, 'exportUploadSummary']);
                Route::get('/data-siswa/export-complete', [App\Http\Controllers\DataSiswaController::class, 'exportComplete']);
                Route::post('/data-siswa', [App\Http\Controllers\DataSiswaController::class, 'store']);
                Route::put('/data-siswa/bulk-update', [App\Http\Controllers\DataSiswaController::class, 'bulkUpdate']);
                Route::put('/data-siswa/{siswa}', [App\Http\Controllers\DataSiswaController::class, 'update']);
                Route::delete('/data-siswa/{siswa}', [App\Http\Controllers\DataSiswaController::class, 'destroy']);
                Route::post('/data-siswa/import', [App\Http\Controllers\DataSiswaController::class, 'import']);
                Route::get('/data-siswa/template', [App\Http\Controllers\DataSiswaController::class, 'template']);
            });

            Route::prefix('spp-siswa')->group(function () {
                Route::get('/dashboard', [App\Http\Controllers\SppSiswaController::class, 'dashboard']);
                Route::get('/tagihan', [App\Http\Controllers\SppSiswaController::class, 'tagihan']);
                Route::post('/tagihan', [App\Http\Controllers\SppSiswaController::class, 'storeTagihan']);
                Route::post('/tagihan/bulk', [App\Http\Controllers\SppSiswaController::class, 'storeBulkTagihan']);
                Route::post('/tagihan/import', [App\Http\Controllers\SppSiswaController::class, 'importTagihan']);
                Route::get('/tagihan/template', [App\Http\Controllers\SppSiswaController::class, 'templateTagihan']);
                Route::delete('/tagihan/{bill}', [App\Http\Controllers\SppSiswaController::class, 'destroyTagihan']);
                Route::post('/tagihan/{bill}/generate-bni-va', [App\Http\Controllers\SppSiswaPaymentController::class, 'generateBniVa']);
                Route::get('/transaksi', [App\Http\Controllers\SppSiswaController::class, 'transaksi']);
                Route::post('/transaksi', [App\Http\Controllers\SppSiswaController::class, 'storeTransaksi']);
                Route::get('/laporan', [App\Http\Controllers\SppSiswaController::class, 'laporan']);
                Route::get('/pengaturan', [App\Http\Controllers\SppSiswaController::class, 'pengaturan']);
                Route::post('/pengaturan', [App\Http\Controllers\SppSiswaController::class, 'storePengaturan']);
                Route::put('/pengaturan/{setting}', [App\Http\Controllers\SppSiswaController::class, 'updatePengaturan']);
            });

            Route::get('/uppm/pembayaran/check-tagihan', [App\Http\Controllers\PembayaranController::class, 'checkTagihan']);
            Route::prefix('uppm')->group(function () {
                Route::get('/', [App\Http\Controllers\UppmController::class, 'index']);
                Route::get('/data-sekolah', [App\Http\Controllers\UppmController::class, 'dataSekolah']);
                Route::get('/perhitungan-iuran', [App\Http\Controllers\UppmController::class, 'perhitunganIuran']);
                Route::get('/tagihan', [App\Http\Controllers\UppmController::class, 'tagihan']);
                Route::get('/invoice', [App\Http\Controllers\UppmController::class, 'invoice']);
                Route::get('/invoice/download', [App\Http\Controllers\UppmController::class, 'downloadInvoice']);
                Route::get('/pengaturan', [App\Http\Controllers\UppmController::class, 'pengaturan']);
                Route::post('/pengaturan', [App\Http\Controllers\UppmController::class, 'storePengaturan']);
                Route::put('/pengaturan/{id}', [App\Http\Controllers\UppmController::class, 'updatePengaturan']);
                Route::delete('/pengaturan/{id}', [App\Http\Controllers\UppmController::class, 'destroyPengaturan']);
                Route::post('/store-tagihan', [App\Http\Controllers\UppmController::class, 'storeTagihan']);
                Route::get('/pembayaran', [App\Http\Controllers\PembayaranController::class, 'index']);
                Route::get('/pembayaran/{madrasah_id}', [App\Http\Controllers\PembayaranController::class, 'detail']);
                Route::post('/pembayaran/cash', [App\Http\Controllers\PembayaranController::class, 'pembayaranCash']);
                Route::post('/pembayaran/midtrans', [App\Http\Controllers\PembayaranController::class, 'pembayaranMidtrans']);
                Route::post('/pembayaran/midtrans/result', [App\Http\Controllers\PembayaranController::class, 'paymentResult'])
                    ->middleware('throttle:10,1');
                Route::post('/pembayaran/success', [App\Http\Controllers\PembayaranController::class, 'paymentSuccess'])
                    ->middleware('throttle:10,1');
                Route::post('/pembayaran/check-status', [App\Http\Controllers\PembayaranController::class, 'checkPaymentStatus'])
                    ->middleware('throttle:10,1');
            });

            Route::get('/mgmp', [App\Http\Controllers\MGMPController::class, 'index']);
            Route::prefix('mgmp')->group(function () {
                Route::get('/', [App\Http\Controllers\MGMPController::class, 'index']);
                Route::get('/dashboard', [App\Http\Controllers\MGMPController::class, 'dashboard']);
                Route::get('/data-anggota', [App\Http\Controllers\MGMPController::class, 'dataAnggota']);
                Route::get('/data-mgmp', [App\Http\Controllers\MGMPController::class, 'manage']);
                Route::get('/laporan', [App\Http\Controllers\MGMPController::class, 'laporan']);
                Route::post('/laporan', [App\Http\Controllers\MGMPController::class, 'storeLaporan']);
                Route::put('/laporan/{report}', [App\Http\Controllers\MGMPController::class, 'updateLaporan']);
                Route::post('/laporan/{report}/cancel', [App\Http\Controllers\MGMPController::class, 'cancelLaporan']);
                Route::post('/', [App\Http\Controllers\MGMPController::class, 'store']);
                Route::put('/{id}', [App\Http\Controllers\MGMPController::class, 'update']);
                Route::delete('/{id}', [App\Http\Controllers\MGMPController::class, 'destroy']);
                Route::post('/import', [App\Http\Controllers\MGMPController::class, 'import']);
                Route::post('/store-member', [App\Http\Controllers\MGMPController::class, 'storeMember']);
                Route::delete('/members/{member}', [App\Http\Controllers\MGMPController::class, 'destroyMember']);
                Route::get('/academica', [App\Http\Controllers\MGMPController::class, 'academica']);
                Route::post('/academica/upload', [App\Http\Controllers\MGMPController::class, 'uploadAcademica']);
                Route::post('/academica/article-upload', [App\Http\Controllers\MGMPController::class, 'uploadAcademicaArticle']);
                Route::post('/academica/reset-update', [App\Http\Controllers\MGMPController::class, 'storeAcademicaResetUpdate'])
                    ->middleware('throttle:10,1');
                Route::post('/logout', [App\Http\Controllers\MGMPController::class, 'logout'])
                    ->middleware('throttle:10,1');
                Route::get('/kegiatan/{report}/presensi', [App\Http\Controllers\MGMPController::class, 'presensiKegiatan']);
                Route::post('/kegiatan/{report}/presensi', [App\Http\Controllers\MGMPController::class, 'storePresensiKegiatan']);
            });

            Route::prefix('ppdb')->group(function () {
                Route::get('/', [PPDBController::class, 'index']);
                Route::get('/lp/dashboard', [AdminLPController::class, 'index']);
                Route::get('/lp/edit/{id}', [AdminLPController::class, 'edit']);
                Route::put('/lp/update/{id}', [AdminLPController::class, 'update']);
                Route::get('/lp/ppdb-settings/{id}', [AdminLPController::class, 'ppdbSettings']);
                Route::put('/lp/ppdb-settings/{id}', [AdminLPController::class, 'updatePPDBSettings']);
                Route::post('/lp/jalur/{id}', [AdminLPController::class, 'storeJalur']);
                Route::put('/lp/jalur/{jalurId}', [AdminLPController::class, 'updateJalur']);
                Route::delete('/lp/jalur/{jalurId}', [AdminLPController::class, 'deleteJalur']);
                Route::get('/lp/pendaftar/{slug}', [AdminLPController::class, 'pendaftar']);
                Route::get('/lp/pendaftar/{madrasahId}/check', [AdminLPController::class, 'checkPendaftar']);
                Route::get('/lp/pendaftar/{madrasahId}/export', [AdminLPController::class, 'export']);
                Route::get('/lp/pendaftar-detail/{id}', [AdminLPController::class, 'showPendaftarDetail']);
                Route::post('/lp/pendaftar/{id}/update-status', [AdminLPController::class, 'updateStatus']);
                Route::get('/admin/detail/{pendaftar}', [AdminLPController::class, 'detail']);
                Route::post('/admin/upload-berkas', [AdminLPController::class, 'uploadBerkas']);
                Route::get('/settings', [App\Http\Controllers\PPDB\PPDBController::class, 'settingsIndex']);
                Route::get('/settings/edit/{id}', [App\Http\Controllers\PPDB\PPDBController::class, 'settingsEdit']);
                Route::put('/settings/update/{id}', [App\Http\Controllers\PPDB\PPDBController::class, 'settingsUpdate']);
            });
        });

        Route::get('/dashboard', $superAdminHomeRedirect);
    });

    Route::fallback(function (\Illuminate\Http\Request $request) {
        $primaryBaseUrl = rtrim((string) config('app.url'), '/');
        $target = $primaryBaseUrl.$request->getRequestUri();

        if (in_array($request->method(), ['GET', 'HEAD'], true)) {
            return redirect()->away($target);
        }

        abort(404);
    });
});

/*
|--------------------------------------------------------------------------
| SPMB / PPDB subdomain
|--------------------------------------------------------------------------
|
| Host alias for the existing PPDB module. Public PPDB pages are exposed on
| the root host, while the existing /ppdb-prefixed admin routes remain
| available for compatibility with current links and route generation.
|
*/
Route::domain('spmb.nuist.id')->group(function () {
    $spmbSchoolHome = '/dashboard';

    $ensureSpmbAdmin = function () {
        if (! Auth::check()) {
            return redirect('/login');
        }

        $user = Auth::user();
        $normalizedRole = preg_replace('/\s+/', '_', trim(strtolower((string) ($user->role ?? '')))) ?? '';

        if (
            $normalizedRole !== 'admin'
            || (isset($user->is_active) && ! $user->is_active)
            || (int) ($user->madrasah_id ?? 0) <= 0
            || ! $user->sekolah
        ) {
            Auth::logout();
            request()->session()?->invalidate();
            request()->session()?->regenerateToken();

            return redirect('/login')->withErrors([
                'email' => 'Login SPMB hanya untuk akun Admin sekolah yang aktif dan terhubung ke sekolah.',
            ]);
        }

        return null;
    };

    $runSpmbController = function (string $controller, string $method, array $parameters = []) use ($ensureSpmbAdmin) {
        if ($response = $ensureSpmbAdmin()) {
            return $response;
        }

        return app()->call([app($controller), $method], $parameters);
    };

    Route::get('/', [PPDBController::class, 'index']);

    Route::middleware(['guest'])->group(function () {
        Route::get('/login', [App\Http\Controllers\Auth\LoginController::class, 'showLoginForm']);
        Route::post('/login', function (\Illuminate\Http\Request $request) {
            $credentials = $request->validate([
                'email' => ['required', 'string'],
                'password' => ['required', 'string'],
            ]);

            if (! \Illuminate\Support\Facades\Auth::attempt($credentials, $request->boolean('remember'))) {
                return back()
                    ->withErrors(['email' => 'Email atau password tidak sesuai.'])
                    ->withInput($request->only('email'));
            }

            $request->session()->regenerate();
            $request->session()->regenerateToken();

            $user = \Illuminate\Support\Facades\Auth::user();
            $normalizedRole = preg_replace('/\s+/', '_', trim(strtolower((string) ($user->role ?? '')))) ?? '';

            if ($normalizedRole !== 'admin') {
                \Illuminate\Support\Facades\Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()
                    ->withErrors(['email' => 'Login SPMB hanya untuk akun Admin sekolah.'])
                    ->withInput($request->only('email'));
            }

            if (isset($user->is_active) && ! $user->is_active) {
                \Illuminate\Support\Facades\Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()
                    ->withErrors(['email' => 'Akun Anda saat ini dinonaktifkan.'])
                    ->withInput($request->only('email'));
            }

            if ((int) ($user->madrasah_id ?? 0) <= 0 || ! $user->sekolah) {
                \Illuminate\Support\Facades\Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()
                    ->withErrors(['email' => 'Akun admin ini belum terhubung ke sekolah.'])
                    ->withInput($request->only('email'));
            }

            return redirect($spmbSchoolHome);
        })->middleware('throttle:6,1');
        Route::get('/password/reset', [App\Http\Controllers\Auth\ForgotPasswordController::class, 'showLinkRequestForm']);
        Route::post('/password/email', [App\Http\Controllers\Auth\ForgotPasswordController::class, 'sendResetLinkEmail']);
        Route::get('/password/reset/{token}', [App\Http\Controllers\Auth\ResetPasswordController::class, 'showResetForm']);
        Route::post('/password/reset', [App\Http\Controllers\Auth\ResetPasswordController::class, 'reset']);
    });

    Route::middleware(['auth'])->group(function () use ($runSpmbController) {
        Route::get('/dashboard', function () use ($runSpmbController) {
            return $runSpmbController(AdminSekolahController::class, 'index');
        });
        Route::post('/logout', [App\Http\Controllers\Auth\LoginController::class, 'logout'])
            ->middleware('throttle:10,1');
        Route::get('/email/verify', [App\Http\Controllers\Auth\VerificationController::class, 'show']);
        Route::get('/email/verify/{id}/{hash}', [App\Http\Controllers\Auth\VerificationController::class, 'verify'])
            ->middleware('signed');
        Route::post('/email/resend', [App\Http\Controllers\Auth\VerificationController::class, 'resend'])
            ->middleware('throttle:6,1');
        Route::post('/update-password/{id}', [App\Http\Controllers\HomeController::class, 'updatePassword'])
            ->middleware('throttle:5,1')
            ->whereNumber('id');

        Route::prefix('ppdb/sekolah')->group(function () use ($runSpmbController) {
            Route::get('/dashboard', function () use ($runSpmbController) {
                return $runSpmbController(AdminSekolahController::class, 'index');
            });
            Route::get('/pendaftar', function () use ($runSpmbController) {
                return $runSpmbController(AdminSekolahController::class, 'pendaftar');
            });
            Route::get('/verifikasi', function () use ($runSpmbController) {
                return $runSpmbController(AdminSekolahController::class, 'verifikasi');
            });
            Route::get('/seleksi', function () use ($runSpmbController) {
                return $runSpmbController(AdminSekolahController::class, 'seleksi');
            });
            Route::get('/export', function () use ($runSpmbController) {
                return $runSpmbController(AdminSekolahController::class, 'export');
            });
        });

        Route::prefix('ppdb/lp')->group(function () use ($runSpmbController) {
            Route::get('/edit/{id}', function ($id) use ($runSpmbController) {
                return $runSpmbController(AdminLPController::class, 'edit', ['id' => $id]);
            });
            Route::put('/update/{id}', function (\Illuminate\Http\Request $request, $id) use ($runSpmbController) {
                return $runSpmbController(AdminLPController::class, 'update', ['request' => $request, 'sekolahId' => $id]);
            });
            Route::get('/ppdb-settings/{id}', function ($id) use ($runSpmbController) {
                return $runSpmbController(AdminLPController::class, 'ppdbSettings', ['id' => $id]);
            });
            Route::put('/ppdb-settings/{id}', function (\Illuminate\Http\Request $request, $id) use ($runSpmbController) {
                return $runSpmbController(AdminLPController::class, 'updatePPDBSettings', ['request' => $request, 'id' => $id]);
            });
            Route::post('/jalur/{id}', function (\Illuminate\Http\Request $request, $id) use ($runSpmbController) {
                return $runSpmbController(AdminLPController::class, 'storeJalur', ['request' => $request, 'id' => $id]);
            });
            Route::put('/jalur/{jalurId}', function (\Illuminate\Http\Request $request, $jalurId) use ($runSpmbController) {
                return $runSpmbController(AdminLPController::class, 'updateJalur', ['request' => $request, 'jalurId' => $jalurId]);
            });
            Route::delete('/jalur/{jalurId}', function ($jalurId) use ($runSpmbController) {
                return $runSpmbController(AdminLPController::class, 'deleteJalur', ['jalurId' => $jalurId]);
            });
            Route::get('/pendaftar/{slug}', function ($slug) use ($runSpmbController) {
                return $runSpmbController(AdminLPController::class, 'pendaftar', ['slug' => $slug]);
            });
            Route::get('/pendaftar/{madrasahId}/check', function ($madrasahId) use ($runSpmbController) {
                return $runSpmbController(AdminLPController::class, 'checkPendaftar', ['madrasahId' => $madrasahId]);
            });
            Route::get('/pendaftar/{madrasahId}/export', function ($madrasahId) use ($runSpmbController) {
                return $runSpmbController(AdminLPController::class, 'export', ['madrasahId' => $madrasahId]);
            });
            Route::get('/pendaftar-detail/{id}', function ($id) use ($runSpmbController) {
                return $runSpmbController(AdminLPController::class, 'showPendaftarDetail', ['id' => $id]);
            });
            Route::post('/pendaftar/{id}/update-status', function (\Illuminate\Http\Request $request, $id) use ($runSpmbController) {
                return $runSpmbController(AdminLPController::class, 'updateStatus', ['request' => $request, 'id' => $id]);
            });
        });
    });

    Route::prefix('ppdb')->group(function () {
        Route::get('/', [PPDBController::class, 'index']);
        Route::get('/cek-status', [PendaftarController::class, 'cekStatus'])
            ->middleware('guest');
        Route::post('/cek-status', [PendaftarController::class, 'cekStatus'])
            ->middleware(['guest', 'throttle:6,1']);
        Route::post('/verify-otp/{pendaftarId}', [PendaftarController::class, 'verifyOTP'])
            ->middleware(['guest', 'throttle:6,1'])
            ->whereNumber('pendaftarId');
        Route::put('/update-data/{pendaftar}', [PendaftarController::class, 'updateData'])
            ->middleware(['guest', 'throttle:6,1'])
            ->whereNumber('pendaftar');
        Route::get('/check-nisn/{nisn}', [PendaftarController::class, 'checkNISN']);
        Route::get('/{slug}/daftar', [PendaftarController::class, 'create'])
            ->middleware('guest');
        Route::post('/{slug}/daftar', [PendaftarController::class, 'store'])
            ->middleware(['guest', 'throttle:6,1']);
        Route::get('/{slug}', [PPDBController::class, 'showSekolah']);
    });

    Route::get('/cek-status', [PendaftarController::class, 'cekStatus'])
        ->middleware('guest');
    Route::post('/cek-status', [PendaftarController::class, 'cekStatus'])
        ->middleware(['guest', 'throttle:6,1']);
    Route::post('/verify-otp/{pendaftarId}', [PendaftarController::class, 'verifyOTP'])
        ->middleware(['guest', 'throttle:6,1'])
        ->whereNumber('pendaftarId');
    Route::put('/update-data/{pendaftar}', [PendaftarController::class, 'updateData'])
        ->middleware(['guest', 'throttle:6,1'])
        ->whereNumber('pendaftar');
    Route::get('/check-nisn/{nisn}', [PendaftarController::class, 'checkNISN']);
    Route::get('/{slug}/daftar', [PendaftarController::class, 'create'])
        ->middleware('guest');
    Route::post('/{slug}/daftar', [PendaftarController::class, 'store'])
        ->middleware(['guest', 'throttle:6,1']);
    Route::get('/{slug}', [PPDBController::class, 'showSekolah']);

    Route::fallback(function (\Illuminate\Http\Request $request) {
        $primaryBaseUrl = rtrim((string) config('app.url'), '/');
        $target = $primaryBaseUrl.$request->getRequestUri();

        if (in_array($request->method(), ['GET', 'HEAD'], true)) {
            return redirect()->away($target);
        }

        abort(404);
    });
});

/*
|--------------------------------------------------------------------------
| Teacher mobile / presensi subdomain
|--------------------------------------------------------------------------
|
| Host alias for the existing tenaga_pendidik mobile experience. The domain
| intentionally serves the mobile login and mobile teacher routes only.
|
*/
Route::domain('presensi.nuist.id')->group(function () {
    $teacherMobileHomeRedirect = function () {
        if (! Auth::check()) {
            return redirect('/login');
        }

        $user = Auth::user();
        $normalizedRole = preg_replace('/\s+/', '_', trim(strtolower((string) ($user->role ?? '')))) ?? '';

        if ($normalizedRole === 'pengurus_bpppmnu' && $user->is_active !== false) {
            return redirect('/mobile/bpppmnu/presensi');
        }

        if ($normalizedRole === 'tenaga_pendidik') {
            return redirect('/mobile/dashboard');
        }

        Auth::logout();
        request()->session()?->invalidate();
        request()->session()?->regenerateToken();

        return redirect('/login')->withErrors([
            'email' => 'Akun tidak memiliki akses presensi mobile.',
        ]);
    };

    Route::get('/', $teacherMobileHomeRedirect);
    Route::get('/mobile/login', function () {
        return view('mobile.login');
    })->middleware(['guest']);
    Route::get('/login', function () {
        return view('mobile.login');
    })->middleware(['guest']);
    Route::get('/mobile/register', function () {
        abort(404);
    })->middleware(['guest']);

    Route::post('/login', [\App\Http\Controllers\Mobile\MobileAuthController::class, 'authenticatePresensi'])
        ->middleware(['guest', 'throttle:6,1', 'cloudflare.turnstile']);

    Route::post('/mobile/login', [\App\Http\Controllers\Mobile\MobileAuthController::class, 'authenticatePresensi'])
        ->middleware(['guest', 'throttle:6,1', 'cloudflare.turnstile']);

    Route::get('/mobile/forgot-password', function () {
        return view('mobile.forgot-password-v2');
    })->middleware(['guest']);
    Route::post('/mobile/forgot-password', function (\Illuminate\Http\Request $request) {
        $request->validate(['email' => 'required|email']);

        $status = \Illuminate\Support\Facades\Password::sendResetLink($request->only('email'));

        if ($status === \Illuminate\Support\Facades\Password::RESET_LINK_SENT) {
            return back()->with('status', __($status));
        }

        return back()->withErrors(['email' => __($status)]);
    })->middleware(['guest', 'throttle:6,1']);
    Route::get('/mobile/reset-password/{token}', function ($token) {
        return view('mobile.reset-password', ['token' => $token, 'email' => request()->query('email')]);
    })->middleware(['guest']);
    Route::post('/mobile/reset-password', function (\Illuminate\Http\Request $request) {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|confirmed|min:8',
        ]);

        $status = \Illuminate\Support\Facades\Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->password = \Illuminate\Support\Facades\Hash::make($password);
                $user->setRememberToken(\Illuminate\Support\Str::random(60));
                $user->save();
            }
        );

        if ($status === \Illuminate\Support\Facades\Password::PASSWORD_RESET) {
            return redirect('/mobile/login')->with('status', __($status));
        }

        return back()->withErrors(['email' => [__($status)]]);
    })->middleware(['guest', 'throttle:6,1']);

    Route::middleware(['auth', 'role:tenaga_pendidik'])->group(function () {
        Route::get('/dashboard', function () {
            return redirect('/mobile/dashboard');
        });
        Route::post('/logout', [App\Http\Controllers\Auth\LoginController::class, 'logout'])
            ->middleware('throttle:10,1');
        Route::get('/csrf-token', function () {
            return response()->json(['token' => csrf_token()]);
        });
        Route::post('/update-password/{id}', [App\Http\Controllers\HomeController::class, 'updatePassword'])
            ->middleware('throttle:5,1')
            ->whereNumber('id');

        Route::get('/teaching-attendances', [App\Http\Controllers\TeachingAttendanceController::class, 'index']);
        Route::post('/teaching-attendances', [App\Http\Controllers\TeachingAttendanceController::class, 'store']);
        Route::post('/teaching-attendances/check-location', [App\Http\Controllers\TeachingAttendanceController::class, 'checkLocation']);

        Route::prefix('mobile')->group(function () {
            Route::get('/dashboard', [App\Http\Controllers\Mobile\Dashboard\DashboardController::class, 'dashboard']);
            Route::get('/dashboard/calendar-data', [App\Http\Controllers\Mobile\Dashboard\DashboardController::class, 'getCalendarData']);
            Route::get('/dashboard/stats-data', [App\Http\Controllers\Mobile\Dashboard\DashboardController::class, 'getStatsData']);

            Route::get('/presensi', [App\Http\Controllers\Mobile\Presensi\PresensiController::class, 'presensi']);
            Route::get('/data-presensi', [App\Http\Controllers\Mobile\Presensi\PresensiController::class, 'presensi']);
            Route::post('/presensi', [App\Http\Controllers\Mobile\Presensi\PresensiController::class, 'storePresensi']);
            Route::get('/riwayat-presensi', [App\Http\Controllers\Mobile\Presensi\PresensiController::class, 'riwayatPresensi']);
            Route::get('/riwayat-presensi/download', [App\Http\Controllers\Mobile\Presensi\PresensiController::class, 'downloadRekapPresensi']);
            Route::get('/riwayat-presensi-alpha', [App\Http\Controllers\Mobile\Presensi\PresensiController::class, 'riwayatPresensiAlpha']);

            Route::get('/face-enrollment', function () {
                return view('mobile.face-enrollment');
            });
            Route::post('/face-enroll', [App\Http\Controllers\Api\FaceController::class, 'enroll']);
            Route::post('/face-verify', [App\Http\Controllers\Api\FaceController::class, 'verify'])
                ->middleware('throttle:20,1');

            Route::get('/jadwal', [App\Http\Controllers\Mobile\Jadwal\JadwalController::class, 'jadwal']);
            Route::get('/data-jadwal', [App\Http\Controllers\Mobile\Jadwal\JadwalController::class, 'jadwal']);
            Route::get('/jadwal/create', [App\Http\Controllers\Mobile\Jadwal\TeachingScheduleManageController::class, 'create']);
            Route::post('/jadwal', [App\Http\Controllers\Mobile\Jadwal\TeachingScheduleManageController::class, 'store']);
            Route::get('/jadwal/{schedule}/edit', [App\Http\Controllers\Mobile\Jadwal\TeachingScheduleManageController::class, 'edit']);
            Route::put('/jadwal/{schedule}', [App\Http\Controllers\Mobile\Jadwal\TeachingScheduleManageController::class, 'update']);
            Route::delete('/jadwal/{schedule}', [App\Http\Controllers\Mobile\Jadwal\TeachingScheduleManageController::class, 'destroy']);

            Route::get('/profile', [App\Http\Controllers\Mobile\Profile\ProfileController::class, 'profile']);
            Route::post('/profile/update-profile', [App\Http\Controllers\Mobile\Profile\ProfileController::class, 'updateProfile']);
            Route::post('/profile/update-avatar', [App\Http\Controllers\Mobile\Profile\ProfileController::class, 'updateAvatar']);
            Route::post('/profile/update-password', [App\Http\Controllers\Mobile\Profile\ProfileController::class, 'updatePassword'])
                ->middleware('throttle:5,1');
            Route::get('/ubah-akun', [App\Http\Controllers\Mobile\Profile\ProfileController::class, 'ubahAkun']);

            Route::post('/izin', [App\Http\Controllers\Mobile\Izin\IzinController::class, 'storeIzin']);
            Route::get('/izin', [App\Http\Controllers\Mobile\Izin\IzinController::class, 'izin']);
            Route::get('/kelola-izin', [App\Http\Controllers\Mobile\Izin\IzinController::class, 'kelolaIzin']);

            Route::get('/laporan', [App\Http\Controllers\Mobile\Laporan\LaporanController::class, 'laporan']);
            Route::get('/laporan/persentase-kehadiran', [App\Http\Controllers\Mobile\Laporan\LaporanController::class, 'laporanPersentaseKehadiran']);
            Route::get('/laporan/persentase-kehadiran/download', [App\Http\Controllers\Mobile\Laporan\LaporanController::class, 'downloadPersentaseKehadiranPdf']);
            Route::get('/laporan/mengajar', [App\Http\Controllers\Mobile\Laporan\LaporanController::class, 'laporanMengajar']);
            Route::get('/teaching-attendances', [App\Http\Controllers\Mobile\Laporan\LaporanController::class, 'teachingAttendances']);

            Route::get('laporan-akhir-tahun', [App\Http\Controllers\Mobile\LaporanAkhirTahunKepalaSekolahController::class, 'index']);
            Route::get('laporan-akhir-tahun/create', [App\Http\Controllers\Mobile\LaporanAkhirTahunKepalaSekolahController::class, 'create']);
            Route::post('laporan-akhir-tahun', [App\Http\Controllers\Mobile\LaporanAkhirTahunKepalaSekolahController::class, 'store']);
            Route::get('laporan-akhir-tahun/{laporan_akhir_tahun}', [App\Http\Controllers\Mobile\LaporanAkhirTahunKepalaSekolahController::class, 'show']);
            Route::get('laporan-akhir-tahun/{laporan_akhir_tahun}/edit', [App\Http\Controllers\Mobile\LaporanAkhirTahunKepalaSekolahController::class, 'edit']);
            Route::put('laporan-akhir-tahun/{laporan_akhir_tahun}', [App\Http\Controllers\Mobile\LaporanAkhirTahunKepalaSekolahController::class, 'update']);
            Route::patch('laporan-akhir-tahun/{laporan_akhir_tahun}', [App\Http\Controllers\Mobile\LaporanAkhirTahunKepalaSekolahController::class, 'update']);
            Route::delete('laporan-akhir-tahun/{laporan_akhir_tahun}', [App\Http\Controllers\Mobile\LaporanAkhirTahunKepalaSekolahController::class, 'destroy']);

            Route::get('/talenta', [App\Http\Controllers\Mobile\TalentaController::class, 'index']);
            Route::get('/talenta/create', [App\Http\Controllers\Mobile\TalentaController::class, 'create']);
            Route::post('/talenta', [App\Http\Controllers\Mobile\TalentaController::class, 'store']);
            Route::get('/talenta/{talenta}', [App\Http\Controllers\Mobile\TalentaController::class, 'show']);
            Route::get('/talenta/{talenta}/edit', [App\Http\Controllers\Mobile\TalentaController::class, 'edit']);
            Route::put('/talenta/{talenta}', [App\Http\Controllers\Mobile\TalentaController::class, 'update']);
            Route::delete('/talenta/{talenta}', [App\Http\Controllers\Mobile\TalentaController::class, 'destroy']);
            Route::get('/talenta/file/{filename}', [App\Http\Controllers\Mobile\TalentaController::class, 'lihatFile']);

            Route::get('/monitor-presensi', [App\Http\Controllers\Mobile\Monitoring\MonitoringController::class, 'monitorPresensi']);
            Route::get('/monitor-map', [App\Http\Controllers\Mobile\Monitoring\MonitoringController::class, 'monitorMap']);
            Route::get('/monitor-jadwal-mengajar', [App\Http\Controllers\Mobile\Monitoring\MonitoringController::class, 'monitorJadwalMengajar']);
            Route::get('/academic-calendar-approvals', [AcademicCalendarEventController::class, 'principalIndex']);
            Route::post('/academic-calendar-approvals/approve-all', [AcademicCalendarEventController::class, 'principalApproveAll']);
            Route::post('/academic-calendar-approvals/{academic_calendar_event}/approve', [AcademicCalendarEventController::class, 'principalApprove']);
            Route::post('/academic-calendar-approvals/{academic_calendar_event}/reject', [AcademicCalendarEventController::class, 'principalReject']);
            Route::get('/picket-schedules', [PicketScheduleController::class, 'mobileIndex']);
            Route::post('/picket-schedules/{picket_schedule_period}/submit', [PicketScheduleController::class, 'mobileSubmit']);
            Route::post('/academic-calendar-approvals/picket-submissions/{picket_schedule_submission}/approve', [PicketScheduleController::class, 'principalApprove']);
            Route::post('/academic-calendar-approvals/picket-submissions/{picket_schedule_submission}/reject', [PicketScheduleController::class, 'principalReject']);

            Route::get('/notifications', [App\Http\Controllers\NotificationController::class, 'index']);
            Route::post('/notifications/{id}/read', [App\Http\Controllers\NotificationController::class, 'markAsRead']);
            Route::post('/notifications/mark-all-read', [App\Http\Controllers\NotificationController::class, 'markAllAsRead']);
            Route::get('/notifications/unread-count', [App\Http\Controllers\NotificationController::class, 'getUnreadCount']);

            Route::get('/simfoni', [App\Http\Controllers\Mobile\Simfoni\SimfoniController::class, 'show']);
            Route::post('/simfoni', [App\Http\Controllers\Mobile\Simfoni\SimfoniController::class, 'store']);
        });
    });

    Route::fallback(function (\Illuminate\Http\Request $request) {
        $primaryBaseUrl = rtrim((string) config('app.url'), '/');
        $target = $primaryBaseUrl.$request->getRequestUri();

        if (in_array($request->method(), ['GET', 'HEAD'], true)) {
            return redirect()->away($target);
        }

        abort(404);
    });
});

// Account Setting Routes
Route::get('/account/login', [App\Http\Controllers\AccountSettingController::class, 'login'])
    ->middleware(['guest'])
    ->name('account.login');
Route::post('/account/login', [App\Http\Controllers\AccountSettingController::class, 'authenticate'])
    ->middleware(['guest', 'throttle:6,1'])
    ->name('account.authenticate');
Route::middleware(['auth'])->group(function () {
    Route::get('/account/dashboard', [App\Http\Controllers\AccountSettingController::class, 'dashboard'])->name('account.dashboard');
});

// Talenta - School Level Assessment routes
Route::middleware(['auth'])->prefix('talenta')->name('talenta.')->group(function () {
    // Super Admin: manage questions, view results
    Route::middleware(['role:super_admin'])->group(function () {
        Route::get('/admin/dashboard', [App\Http\Controllers\Talenta\ReportController::class, 'index'])->name('admin.dashboard');
        Route::resource('questions', App\Http\Controllers\Talenta\QuestionController::class);
        // Rekap Kelulusan (Super Admin)
        Route::get('/rekap-kelulusan', [App\Http\Controllers\Talenta\ReportController::class, 'rekapKelulusan'])->name('rekap.kelulusan');
        // results and schoollevel
        Route::get('/results', [App\Http\Controllers\Talenta\ReportController::class, 'index'])->name('results.index');
        Route::get('/schoollevel', [App\Http\Controllers\Talenta\ReportController::class, 'index'])->name('schoollevel.index');
        Route::get('/users', function () {
            return view('talenta.admin.users');
        })->name('users.index');
    });

    // Tenaga Pendidik: fill assessment and view own result
    Route::middleware(['role:tenaga_pendidik'])->group(function () {
        Route::get('/dashboard', function () {
            return view('talenta.dashboard');
        })->name('dashboard');
        Route::get('/assessment/fill', [App\Http\Controllers\Talenta\AssessmentController::class, 'fill'])->name('assessment.fill');
        Route::post('/assessment', [App\Http\Controllers\Talenta\AssessmentController::class, 'store'])->name('assessment.store');
        Route::get('/assessment/results', [App\Http\Controllers\Talenta\AssessmentController::class, 'myResults'])->name('assessment.myresults');
    });

    // Pemateri: rekap and detail
    Route::middleware(['role:pemateri,super_admin'])->group(function () {
        Route::get('/dashboard', function () {
            return view('talenta.dashboard');
        })->name('dashboard');
        Route::get('/rekap', [App\Http\Controllers\Talenta\ReportController::class, 'rekap'])->name('rekap.index');
        // Allow pemateri to view full rekap kelulusan (same controller, different route name)
        Route::get('/rekap-kelulusan', [App\Http\Controllers\Talenta\ReportController::class, 'rekapKelulusan'])->name('rekap.kelulusan.pemateri');
        Route::get('/rekap/{score}', [App\Http\Controllers\Talenta\ReportController::class, 'detail'])->name('rekap.detail');
        Route::get('/rekap/{score}/pdf', [App\Http\Controllers\Talenta\ReportController::class, 'pdf'])->name('rekap.pdf');
    });
});

Route::middleware(['auth'])->group(function () {
    // Presensi Admin routes - authorization handled by controller
    Route::get('/presensi-admin/settings', [PresensiAdminController::class, 'settings'])->name('presensi_admin.settings');
    Route::post('/presensi-admin/settings', [PresensiAdminController::class, 'updateSettings'])->name('presensi_admin.updateSettings');
    Route::get('/presensi-admin/kiosk-devices', [App\Http\Controllers\Admin\AttendanceKioskDeviceController::class, 'index'])->name('presensi_admin.kiosk_devices');
    Route::post('/presensi-admin/kiosk-devices', [App\Http\Controllers\Admin\AttendanceKioskDeviceController::class, 'store'])->name('presensi_admin.kiosk_devices.store');
    Route::get('/presensi-admin/kiosk-devices/{device}/open', [App\Http\Controllers\Admin\AttendanceKioskDeviceController::class, 'openKiosk'])->name('presensi_admin.kiosk_devices.open');
    Route::delete('/presensi-admin/kiosk-devices/{device}', [App\Http\Controllers\Admin\AttendanceKioskDeviceController::class, 'destroy'])->name('presensi_admin.kiosk_devices.destroy');
    Route::patch('/presensi-admin/kiosk-devices/{device}/toggle', [App\Http\Controllers\Admin\AttendanceKioskDeviceController::class, 'toggle'])->name('presensi_admin.kiosk_devices.toggle');
    Route::post('/presensi-admin/kiosk-devices/{device}/sync-ip', [App\Http\Controllers\Admin\AttendanceKioskDeviceController::class, 'syncCurrentIp'])->name('presensi_admin.kiosk_devices.sync_ip');
    Route::get('/presensi-admin', [PresensiAdminController::class, 'index'])->name('presensi_admin.index');
    Route::get('/presensi-admin/data', [PresensiAdminController::class, 'getData'])->name('presensi_admin.data');
    Route::get('/presensi-admin/summary', [PresensiAdminController::class, 'getSummary'])->name('presensi_admin.summary');
    Route::get('/presensi-admin/detail/{userId}', [PresensiAdminController::class, 'getDetail'])->name('presensi_admin.detail');
    Route::get('/presensi-admin/madrasah-detail/{madrasahId}', [PresensiAdminController::class, 'getMadrasahDetail'])->name('presensi_admin.madrasah_detail');
    Route::get('/presensi-admin/madrasah/{madrasahId}', [PresensiAdminController::class, 'showMadrasahDetail'])->name('presensi_admin.show_detail');
    Route::post('/presensi-admin/madrasah/{madrasahId}/reset-face/{userId}', [PresensiAdminController::class, 'resetMadrasahUserFace'])->name('presensi_admin.reset_face');
    Route::get('/presensi-admin/export', [PresensiAdminController::class, 'export'])->name('presensi_admin.export');
    Route::get('/presensi-admin/export-madrasah/{madrasahId}', [PresensiAdminController::class, 'exportMadrasah'])->name('presensi_admin.export_madrasah');
    Route::get('/presensi-admin/export-excel', [PresensiAdminController::class, 'exportExcel'])->name('presensi_admin.export_excel');
    Route::get('/presensi-admin/face-diagnostics', [App\Http\Controllers\Admin\FaceDiagnosticController::class, 'index'])->name('presensi_admin.face_diagnostics');
    Route::get('/presensi/rekap/pdf/{madrasahId}/{bulan}', [PresensiController::class, 'pdfRekap'])->name('presensi.pdf_rekap');
    Route::post('/presensi-admin/face-diagnostics', [App\Http\Controllers\Admin\FaceDiagnosticController::class, 'store'])->name('presensi_admin.face_diagnostics.store');

    // Teaching progress for foundation administrators
    Route::middleware(['role:super_admin,admin_yayasan,pengurus'])->group(function () {
        Route::get('/teaching-progress', [App\Http\Controllers\TeachingProgressController::class, 'index'])->name('admin.teaching_progress');
        Route::get('/teaching-progress/madrasah/{madrasahId}/teachers', [App\Http\Controllers\TeachingProgressController::class, 'getMadrasahTeachers'])->name('admin.teaching_progress.teachers');
    });

    // Development History Routes - Super Admin Only
    Route::middleware(['role:super_admin,pengurus'])->group(function () {
        Route::get('/development-history', [DevelopmentHistoryController::class, 'index'])->name('development-history.index');
        Route::get('/development-history/sync', [DevelopmentHistoryController::class, 'syncMigrations'])->name('development-history.sync');
        Route::get('/development-history/export/{format}', [DevelopmentHistoryController::class, 'export'])->name('development-history.export');
        Route::post('/admin/run-commit-tracking', [DevelopmentHistoryController::class, 'runCommitTracking'])->name('admin.run-commit-tracking');
        Route::post('/admin/regenerate-documentation', [DevelopmentHistoryController::class, 'regenerateDocumentation'])->name('admin.regenerate-documentation');
        Route::get('/active-users', [App\Http\Controllers\ActiveUsersController::class, 'index'])->name('active-users.index');
    });

    // Teaching Schedules Routes
    Route::middleware(['role:super_admin,admin,pengurus,tenaga_pendidik'])->group(function () {
        Route::resource('teaching-schedules', App\Http\Controllers\TeachingScheduleController::class);
        Route::get('teaching-schedules/get-teachers/{schoolId}', [App\Http\Controllers\TeachingScheduleController::class, 'getTeachersBySchool'])->name('teaching-schedules.get-teachers');
        Route::get('teaching-schedules/get-periods/{schoolId}', [App\Http\Controllers\TeachingScheduleController::class, 'getPeriodsBySchool'])->name('teaching-schedules.get-periods');
        Route::get('teaching-schedules/import', [App\Http\Controllers\TeachingScheduleController::class, 'import'])->name('teaching-schedules.import');
        Route::post('teaching-schedules/import', [App\Http\Controllers\TeachingScheduleController::class, 'processImport'])->name('teaching-schedules.process-import');
        // Super admin and admin specific routes
        Route::get('teaching-schedules/school/{schoolId}/schedules', [App\Http\Controllers\TeachingScheduleController::class, 'showSchoolSchedules'])->name('teaching-schedules.school-schedules');
        Route::delete('teaching-schedules/school/{schoolId}/schedules', [App\Http\Controllers\TeachingScheduleController::class, 'destroySchoolSchedules'])->name('teaching-schedules.destroy-school-schedules');
        Route::get('teaching-schedules/school/{schoolId}/classes', [App\Http\Controllers\TeachingScheduleController::class, 'showSchoolClasses'])->name('teaching-schedules.school-classes');
        Route::post('teaching-schedules/filter', [App\Http\Controllers\TeachingScheduleController::class, 'filter'])->name('teaching-schedules.filter');
    });

    Route::middleware(['role:super_admin,admin,admin_yayasan'])->group(function () {
        Route::resource('academic-calendar-events', AcademicCalendarEventController::class)->except(['show']);
        Route::resource('picket-schedule-periods', PicketScheduleController::class)->except(['show']);
    });

    Route::middleware(['role:super_admin,admin'])->group(function () {
        Route::post('teaching-schedule-periods', [App\Http\Controllers\TeachingSchedulePeriodController::class, 'store'])->name('teaching-schedule-periods.store');
        Route::put('teaching-schedule-periods/{teachingSchedulePeriod}', [App\Http\Controllers\TeachingSchedulePeriodController::class, 'update'])->name('teaching-schedule-periods.update');
    });

    // Teaching Attendances Routes
    Route::middleware(['role:tenaga_pendidik'])->group(function () {
        Route::get('/teaching-attendances', [App\Http\Controllers\TeachingAttendanceController::class, 'index'])->name('teaching-attendances.index');
        Route::post('/teaching-attendances', [App\Http\Controllers\TeachingAttendanceController::class, 'store'])->name('teaching-attendances.store');
        Route::post('/teaching-attendances/check-location', [App\Http\Controllers\TeachingAttendanceController::class, 'checkLocation'])->name('teaching-attendances.check-location');
    });

    // Hari Libur (tabel holidays) - Super Admin Only
    Route::middleware(['role:super_admin'])->group(function () {
        Route::resource('holidays', HolidayController::class)->only(['index', 'store', 'update', 'destroy']);
    });

    // Fake Location Detection Routes - Super Admin Only
    Route::middleware(['role:super_admin'])->group(function () {
        Route::get('/fake-location', [App\Http\Controllers\FakeLocationController::class, 'index'])->name('fake-location.index');
        Route::get('/admin/simfoni', [App\Http\Controllers\Admin\SimfoniAdminController::class, 'index'])->name('admin.simfoni.index');
        Route::get('/admin/simfoni/pdf/{id}', [App\Http\Controllers\Admin\SimfoniAdminController::class, 'pdfSimfoni'])->name('admin.simfoni.pdf');

    });

    Route::get('/admin/mgmp-reset-uploads', [App\Http\Controllers\MGMPController::class, 'superAdminResetUploads'])
        ->middleware('role:super_admin,admin_yayasan')->name('admin.mgmp_reset_uploads');

    // Chat Routes - Super Admin and Admin
    Route::middleware(['role:super_admin,admin'])->group(function () {
        Route::get('/chat', [App\Http\Controllers\ChatController::class, 'index'])->name('chat.index');
    });

    Route::get('/school-kiosk', [App\Http\Controllers\Kiosk\SchoolKioskController::class, 'index'])->name('school-kiosk.index');
    Route::post('/school-kiosk/check-location', [App\Http\Controllers\Kiosk\SchoolKioskController::class, 'checkLocation'])->name('school-kiosk.check-location');
    Route::post('/school-kiosk/verify-face-match', [App\Http\Controllers\Kiosk\SchoolKioskController::class, 'verifyFaceMatch'])->name('school-kiosk.verify-face-match');
    Route::post('/school-kiosk/enroll-face', [App\Http\Controllers\Kiosk\SchoolKioskController::class, 'enrollFace'])->name('school-kiosk.enroll-face');
    Route::post('/school-kiosk/auto-presensi', [App\Http\Controllers\Kiosk\SchoolKioskController::class, 'autoSubmit'])->name('school-kiosk.auto-submit');
    Route::post('/school-kiosk/presensi', [App\Http\Controllers\Kiosk\SchoolKioskController::class, 'submit'])->name('school-kiosk.submit');
    Route::get('/kiosk-face-enrollment', [App\Http\Controllers\Kiosk\FaceEnrollmentKioskController::class, 'index'])->name('kiosk.face-enrollment.index');
    Route::post('/kiosk-face-enrollment/sessions', [App\Http\Controllers\Kiosk\FaceEnrollmentKioskController::class, 'startSession'])->name('kiosk.face-enrollment.sessions.start');
    Route::post('/kiosk-face-enrollment/sessions/{session}/captures', [App\Http\Controllers\Kiosk\FaceEnrollmentKioskController::class, 'storeCapture'])->name('kiosk.face-enrollment.captures.store');
    Route::post('/kiosk-face-enrollment/sessions/{session}/complete', [App\Http\Controllers\Kiosk\FaceEnrollmentKioskController::class, 'complete'])->name('kiosk.face-enrollment.complete');
    Route::delete('/kiosk-face-enrollment/sessions/{session}', [App\Http\Controllers\Kiosk\FaceEnrollmentKioskController::class, 'reset'])->name('kiosk.face-enrollment.sessions.reset');

    // Laporan Presensi Mingguan
    Route::middleware(['role:super_admin,admin_yayasan,pengurus'])->group(function () {
        Route::get('/admin/presensi_admin/laporan-mingguan', [PresensiAdminController::class, 'laporanMingguan'])->name('presensi_admin.laporan_mingguan');
    });

    // Super Admin - consolidated MGMP dashboard and user management
    Route::middleware(['auth', 'role:super_admin,pengurus'])->group(function () {
        Route::get('/admin/mgmp-dashboard', [App\Http\Controllers\MGMPController::class, 'superAdminDashboard'])->name('admin.mgmp_dashboard');
        Route::get('/admin/create-mgmp-user', [App\Http\Controllers\MGMPController::class, 'createMgmpUser'])->name('admin.create_mgmp_user');
        Route::post('/admin/create-mgmp-user', [App\Http\Controllers\MGMPController::class, 'storeMgmpUser'])->name('admin.store_mgmp_user');
    });
});

// Admin face enrollment management (only admin and super_admin)
Route::prefix('admin')->middleware(['auth', 'role:admin,super_admin'])->group(function () {
    Route::get('/face-enrollment', [App\Http\Controllers\Admin\FaceEnrollmentController::class, 'index'])->name('face.enrollment.list');
    Route::get('/face-enrollment/{userId}', [App\Http\Controllers\Admin\FaceEnrollmentController::class, 'show'])->name('face.enrollment');
    Route::delete('/face-enrollment/{userId}', [App\Http\Controllers\Admin\FaceEnrollmentController::class, 'destroy'])->name('face.enrollment.destroy');
    Route::post('/face-enrollment/{userId}/toggle-verification', [App\Http\Controllers\Admin\FaceEnrollmentController::class, 'toggleVerification'])->name('face.enrollment.toggle-verification');
    Route::get('/monitor-jurnal-mengajar', [App\Http\Controllers\Admin\MonitorJurnalMengajarController::class, 'index'])->name('admin.monitor-jurnal-mengajar');
    Route::get('/monitor-jurnal-mengajar/export-pdf', [App\Http\Controllers\Admin\MonitorJurnalMengajarController::class, 'exportPdf'])->name('admin.monitor-jurnal-mengajar.export-pdf');
});

Auth::routes(['verify' => true]);

// CSRF token endpoint for JavaScript updates
Route::get('/csrf-token', function () {
    return response()->json(['token' => csrf_token()]);
});

// Download route for APK (serves app-nuist.apk from project root)
Route::get('/download/app-nuist', function () {
    $path = base_path('app-nuist.apk');
    if (! file_exists($path)) {
        abort(404);
    }

    return response()->download($path, 'app-nuist.apk', [
        'Content-Type' => 'application/vnd.android.package-archive',
    ]);
})->name('download.app-nuist')->middleware('auth');

// Foto routes for accessing images from nuist folder
Route::get('/foto/mgmp-attendance/{attendance}', [App\Http\Controllers\FotoController::class, 'showMgmpAttendance'])
    ->name('foto.mgmp_attendance')
    ->middleware('auth');
Route::get('/foto/{type}/{id}', [App\Http\Controllers\FotoController::class, 'show'])->name('foto.show');

// Clear cache endpoint (restricted to super admin)
Route::post('/clear-cache', function () {
    try {
        \Artisan::call('cache:clear');
        \Artisan::call('config:clear');

        return response()->json([
            'success' => true,
            'message' => 'Cache berhasil dibersihkan',
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Gagal membersihkan cache: '.$e->getMessage(),
        ], 500);
    }
})->middleware(['auth', 'role:super_admin', 'throttle:5,1'])->name('clear-cache');

// Email Verification Routes
Route::get('/email/verify', [App\Http\Controllers\Auth\VerificationController::class, 'show'])->name('verification.notice');
Route::get('/email/verify/{id}/{hash}', [App\Http\Controllers\Auth\VerificationController::class, 'verify'])->name('verification.verify');
Route::post('/email/resend', [App\Http\Controllers\Auth\VerificationController::class, 'resend'])
    ->middleware(['auth', 'throttle:6,1'])
    ->name('verification.resend');

// setelah login langsung ke dashboard
Route::get('/', function () {
    return redirect()->route('dashboard');
})->middleware('auth')->name('root');

// Landing page - public access
Route::get('/landing', [App\Http\Controllers\LandingController::class, 'index'])->name('landing');
Route::get('/produk', [App\Http\Controllers\LandingController::class, 'produk'])->name('landing.produk');
Route::get('/sekolah', [App\Http\Controllers\LandingController::class, 'sekolah'])->name('landing.sekolah');
Route::get('/sekolah/{id}', [App\Http\Controllers\LandingController::class, 'sekolahDetail'])->name('landing.sekolah.detail');
Route::get('/tentang', [App\Http\Controllers\LandingController::class, 'tentang'])->name('landing.tentang');
Route::get('/kontak', [App\Http\Controllers\LandingController::class, 'kontak'])->name('landing.kontak');

// Mobile optimized login page (mobile webview / capacitor)
Route::get('/mobile/login', function () {
    return view('mobile.login');
})->middleware(['guest'])->name('mobile.login');

Route::get('/mobile/register', function () {
    abort(404);
})->name('mobile.register');

Route::get('/register/operator-spp', [App\Http\Controllers\SppOperatorController::class, 'registerForm'])
    ->middleware('guest')
    ->name('spp-operator.register');
Route::get('/register/operator-spp/lookup-school', [App\Http\Controllers\SppOperatorController::class, 'lookupSchool'])
    ->middleware('guest')
    ->name('spp-operator.lookup-school');
Route::post('/register/operator-spp', [App\Http\Controllers\SppOperatorController::class, 'registerStore'])
    ->middleware(['guest', 'throttle:6,1'])
    ->name('spp-operator.register.store');

// Bundled APK entry (Plan B) - serves a local view that will be bundled into the APK
Route::view('/mobile-app', 'mobile.index')->name('mobile.app');

// Mobile login POST handler (form-based mobile login)
use App\Http\Controllers\Mobile\MobileAuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

Route::post('/mobile/login', [MobileAuthController::class, 'authenticate'])
    ->middleware(['guest', 'throttle:6,1', 'cloudflare.turnstile'])
    ->name('mobile.login.authenticate');

// Mobile forgot password (mobile-optimized view and submit)
Route::get('/mobile/forgot-password', function () {
    return view('mobile.forgot-password-v2');
})->middleware(['guest'])->name('mobile.password.request');

Route::get('/mobile/student-password-reset/captcha', function () {
    return view('mobile.student-password-reset-captcha', [
        'turnstileConfigured' => filled(config('services.turnstile.site_key')),
    ]);
})->middleware('guest')->name('mobile.student-password-reset.captcha');

Route::post('/mobile/forgot-password', [MobileAuthController::class, 'sendResetLink'])
    ->middleware(['guest', 'throttle:6,1'])
    ->name('mobile.password.email');

// Mobile reset password routes (show form + process reset)
Route::get('/mobile/reset-password/{token}', [MobileAuthController::class, 'showResetForm'])
    ->middleware('guest')
    ->name('mobile.password.reset');

Route::post('/mobile/reset-password', [MobileAuthController::class, 'resetPassword'])
    ->middleware(['guest', 'throttle:6,1'])
    ->name('mobile.password.update');

// Contact form submission
Route::post('/sekolah/{id}/contact', [App\Http\Controllers\LandingController::class, 'sendContactMessage'])
    ->middleware(['guest', 'throttle:6,1'])
    ->whereNumber('id')
    ->name('landing.sekolah.contact');
Route::post('/kontak', [App\Http\Controllers\LandingController::class, 'sendContactMessageGeneral'])
    ->middleware(['guest', 'throttle:6,1'])
    ->name('landing.kontak.submit');

// Jika akses link nuist.id/index maka akan tertuju halaman login
Route::get('/index', function () {
    return redirect()->route('login');
})->name('index-redirect');

// Firebase Web Messaging worker. Only public Firebase app settings are exposed.
Route::get('/firebase-messaging-sw.js', function () {
    return response()
        ->view('firebase-messaging-sw', [
            'firebaseConfig' => [
                'apiKey' => config('services.firebase.web_api_key'),
                'authDomain' => config('services.firebase.web_auth_domain'),
                'projectId' => config('services.firebase.web_project_id'),
                'storageBucket' => config('services.firebase.web_storage_bucket'),
                'messagingSenderId' => config('services.firebase.web_messaging_sender_id'),
                'appId' => config('services.firebase.web_app_id'),
            ],
        ])
        ->header('Content-Type', 'application/javascript; charset=UTF-8')
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
})->name('firebase.messaging.worker');

// dashboard route - accessible by super_admin, admin, tenaga_pendidik
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard')->middleware(['auth']);
Route::get('/dashboard/presensi-hari-ini', [DashboardController::class, 'todayAttendanceSummary'])
    ->name('dashboard.attendance-today')
    ->middleware(['auth']);

Route::middleware(['auth', 'role:super_admin'])->prefix('admin/karyawan')->name('admin.karyawan.')->group(function () {
    Route::get('/', [App\Http\Controllers\Admin\KaryawanController::class, 'index'])->name('index');
    Route::get('/create', [App\Http\Controllers\Admin\KaryawanController::class, 'create'])->name('create');
    Route::get('/settings', [App\Http\Controllers\Admin\EmployeeAttendanceSettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [App\Http\Controllers\Admin\EmployeeAttendanceSettingsController::class, 'update'])->name('settings.update');
    Route::get('/attendance-history', [App\Http\Controllers\Admin\KaryawanController::class, 'attendanceHistory'])->name('attendance-history');
    Route::post('/', [App\Http\Controllers\Admin\KaryawanController::class, 'store'])->name('store');
    Route::put('/{user}', [App\Http\Controllers\Admin\KaryawanController::class, 'update'])->name('update');
    Route::delete('/{user}', [App\Http\Controllers\Admin\KaryawanController::class, 'destroy'])->name('destroy');
});

// Mobile routes for all authenticated users
Route::middleware(['auth'])->prefix('mobile')->name('mobile.')->group(function () {
    Route::post('/push-token', [App\Http\Controllers\Mobile\PushTokenController::class, 'store'])
        ->name('push-token.store')->middleware('throttle:20,1');
    Route::delete('/push-token', [App\Http\Controllers\Mobile\PushTokenController::class, 'destroy'])
        ->name('push-token.destroy')->middleware('throttle:20,1');
    // Dashboard
    Route::middleware(['role:tenaga_pendidik'])->group(function () {
        Route::get('/dashboard', [App\Http\Controllers\Mobile\Dashboard\DashboardController::class, 'dashboard'])->name('dashboard');
        Route::get('/dashboard/calendar-data', [App\Http\Controllers\Mobile\Dashboard\DashboardController::class, 'getCalendarData'])->name('dashboard.calendar-data');
        Route::get('/dashboard/stats-data', [App\Http\Controllers\Mobile\Dashboard\DashboardController::class, 'getStatsData'])->name('dashboard.stats-data');
    });
    Route::middleware(['role:karyawan'])->group(function () {
        Route::get('/karyawan/dashboard', [App\Http\Controllers\Admin\KaryawanController::class, 'dashboard'])->name('karyawan.dashboard');
    });

    // Pengurus routes
    Route::prefix('pengurus')->name('pengurus.')->group(function () {
        // Dashboard pengurus menggunakan layout desktop utama seperti super admin/admin yayasan.
        Route::get('/dashboard', [App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/kelengkapan-data', [App\Http\Controllers\Mobile\Pengurus\SekolahController::class, 'kelengkapanData'])->name('kelengkapan-data');
        Route::get('/sekolah', [App\Http\Controllers\Mobile\Pengurus\SekolahController::class, 'index'])->name('sekolah');
        Route::get('/sekolah/{id}', [App\Http\Controllers\Mobile\Pengurus\SekolahController::class, 'show'])->name('sekolah.show');
        Route::get('/sekolah/{id}/monthly-attendance-data', [App\Http\Controllers\Mobile\Pengurus\SekolahController::class, 'getMonthlyAttendanceData'])->name('sekolah.monthly-attendance-data');
        Route::get('/sekolah/{id}/monthly-teaching-attendance-data', [App\Http\Controllers\Mobile\Pengurus\SekolahController::class, 'getMonthlyTeachingAttendanceData'])->name('sekolah.monthly-teaching-attendance-data');
        Route::get('/barcode', [App\Http\Controllers\Mobile\Pengurus\BarcodeController::class, 'index'])->name('barcode');
        Route::get('/data-presensi-mengajar', [App\Http\Controllers\Mobile\Pengurus\PengurusController::class, 'dataPresensiMengajar'])->name('data-presensi-mengajar');
        Route::get('/presensi-kehadiran', [App\Http\Controllers\Mobile\Pengurus\PengurusController::class, 'presensiKehadiran'])->name('presensi-kehadiran');
        Route::get('/uppm', [App\Http\Controllers\Mobile\Pengurus\PengurusController::class, 'uppm'])->name('uppm');
        Route::get('/data-sekolah', [App\Http\Controllers\Mobile\Pengurus\PengurusController::class, 'dataSekolah'])->name('data-sekolah');
        Route::get('/riwayat-pengembangan', [App\Http\Controllers\Mobile\Pengurus\PengurusController::class, 'riwayatPengembangan'])->name('riwayat-pengembangan');
        Route::get('/pengguna-aktif', [App\Http\Controllers\Mobile\Pengurus\PengurusController::class, 'penggunaAktif'])->name('pengguna-aktif');
        Route::get('/profile', [App\Http\Controllers\Mobile\Pengurus\PengurusController::class, 'profile'])->name('profile');
        Route::get('/ubah-password', [App\Http\Controllers\Mobile\Pengurus\PengurusController::class, 'ubahPassword'])->name('ubah-password');
        Route::post('/ubah-password', [App\Http\Controllers\Mobile\Pengurus\PengurusController::class, 'updatePassword'])
            ->middleware('throttle:5,1')
            ->name('update-password');
    });

    // DPS routes
    Route::prefix('dps')->name('dps.')->middleware(['role:dps'])->group(function () {
        Route::get('/dashboard', [App\Http\Controllers\Mobile\Dps\DpsController::class, 'dashboard'])->name('dashboard');
        Route::get('/presensi-kehadiran', [App\Http\Controllers\Mobile\Dps\DpsController::class, 'presensiKehadiran'])->name('presensi-kehadiran');
        Route::get('/presensi-mengajar', [App\Http\Controllers\Mobile\Dps\DpsController::class, 'presensiMengajar'])->name('presensi-mengajar');
        Route::get('/profile', [App\Http\Controllers\Mobile\Dps\DpsController::class, 'profile'])->name('profile');
    });

    // Presensi
    Route::get('/presensi', [App\Http\Controllers\Mobile\Presensi\PresensiController::class, 'presensi'])->name('presensi');
    // Backwards-compatible route names used by some mobile views
    Route::get('/data-presensi', [App\Http\Controllers\Mobile\Presensi\PresensiController::class, 'presensi'])->name('data-presensi');
    Route::post('/presensi', [App\Http\Controllers\Mobile\Presensi\PresensiController::class, 'storePresensi'])->name('presensi.store');
    Route::get('/presensi/verifikasi-wajah/{mode}', [App\Http\Controllers\Mobile\Presensi\PythonFaceAttendanceController::class, 'show'])
        ->whereIn('mode', ['masuk', 'keluar'])
        ->name('presensi.python');

    Route::get('/riwayat-presensi', [App\Http\Controllers\Mobile\Presensi\PresensiController::class, 'riwayatPresensi'])->name('riwayat-presensi');
    Route::get('/riwayat-presensi/download', [App\Http\Controllers\Mobile\Presensi\PresensiController::class, 'downloadRekapPresensi'])->name('riwayat-presensi.download');
    Route::get('/riwayat-presensi-alpha', [App\Http\Controllers\Mobile\Presensi\PresensiController::class, 'riwayatPresensiAlpha'])->name('riwayat-presensi-alpha');

    // Face enrollment (mobile)
    Route::get('/face-enrollment', function () {
        return view('mobile.face-enrollment');
    })->name('face.enrollment');
    Route::post('/face-enroll', [App\Http\Controllers\Api\FaceController::class, 'enroll'])->name('face.enroll');
    Route::post('/face-verify', [App\Http\Controllers\Api\FaceController::class, 'verify'])
        ->middleware('throttle:20,1')
        ->name('face.verify');

    // Jadwal
    Route::get('/jadwal', [App\Http\Controllers\Mobile\Jadwal\JadwalController::class, 'jadwal'])->name('jadwal');
    Route::get('/data-jadwal', [App\Http\Controllers\Mobile\Jadwal\JadwalController::class, 'jadwal'])->name('data-jadwal');
    Route::middleware(['role:tenaga_pendidik'])->group(function () {
        Route::get('/jadwal/create', [App\Http\Controllers\Mobile\Jadwal\TeachingScheduleManageController::class, 'create'])->name('jadwal.create');
        Route::post('/jadwal', [App\Http\Controllers\Mobile\Jadwal\TeachingScheduleManageController::class, 'store'])->name('jadwal.store');
        Route::get('/jadwal/{schedule}/edit', [App\Http\Controllers\Mobile\Jadwal\TeachingScheduleManageController::class, 'edit'])->name('jadwal.edit');
        Route::put('/jadwal/{schedule}', [App\Http\Controllers\Mobile\Jadwal\TeachingScheduleManageController::class, 'update'])->name('jadwal.update');
        Route::delete('/jadwal/{schedule}', [App\Http\Controllers\Mobile\Jadwal\TeachingScheduleManageController::class, 'destroy'])->name('jadwal.destroy');
    });

    // Profile
    Route::get('/profile', [App\Http\Controllers\Mobile\Profile\ProfileController::class, 'profile'])->name('profile');
    Route::post('/profile/update-profile', [App\Http\Controllers\Mobile\Profile\ProfileController::class, 'updateProfile'])->name('profile.update-profile');
    Route::post('/profile/update-avatar', [App\Http\Controllers\Mobile\Profile\ProfileController::class, 'updateAvatar'])->name('profile.update-avatar');
    Route::post('/profile/update-password', [App\Http\Controllers\Mobile\Profile\ProfileController::class, 'updatePassword'])
        ->middleware('throttle:5,1')
        ->name('profile.update-password');
    Route::get('/ubah-akun', [App\Http\Controllers\Mobile\Profile\ProfileController::class, 'ubahAkun'])->name('ubah-akun');

    // Izin
    Route::post('/izin', [App\Http\Controllers\Mobile\Izin\IzinController::class, 'storeIzin'])->name('izin.store');
    Route::get('/izin', [App\Http\Controllers\Mobile\Izin\IzinController::class, 'izin'])->name('izin');
    Route::get('/kelola-izin', [App\Http\Controllers\Mobile\Izin\IzinController::class, 'kelolaIzin'])->name('kelola-izin');

    // Laporan
    Route::get('/laporan', [App\Http\Controllers\Mobile\Laporan\LaporanController::class, 'laporan'])->name('laporan');
    Route::get('/laporan/persentase-kehadiran', [App\Http\Controllers\Mobile\Laporan\LaporanController::class, 'laporanPersentaseKehadiran'])->name('laporan.persentase-kehadiran');
    Route::get('/laporan/persentase-kehadiran/download', [App\Http\Controllers\Mobile\Laporan\LaporanController::class, 'downloadPersentaseKehadiranPdf'])->name('laporan.persentase-kehadiran.download');
    // Mobile laporan presensi mengajar (riwayat)
    Route::get('/laporan/mengajar', [App\Http\Controllers\Mobile\Laporan\LaporanController::class, 'laporanMengajar'])->name('laporan.mengajar');
    // Mobile presensi mengajar (mobile-optimized view)
    Route::get('/teaching-attendances', [App\Http\Controllers\Mobile\Laporan\LaporanController::class, 'teachingAttendances'])->name('teaching-attendances');

    // Laporan Akhir Tahun Kepala Sekolah
    Route::resource('laporan-akhir-tahun', App\Http\Controllers\Mobile\LaporanAkhirTahunKepalaSekolahController::class);

    // Menu Talenta
    Route::get('/talenta', [App\Http\Controllers\Mobile\TalentaController::class, 'index'])->name('talenta.index');
    Route::get('/talenta/create', [App\Http\Controllers\Mobile\TalentaController::class, 'create'])->name('talenta.create');
    Route::post('/talenta', [App\Http\Controllers\Mobile\TalentaController::class, 'store'])->name('talenta.store');
    Route::get('/talenta/{talenta}', [App\Http\Controllers\Mobile\TalentaController::class, 'show'])->name('talenta.show');
    Route::get('/talenta/{talenta}/edit', [App\Http\Controllers\Mobile\TalentaController::class, 'edit'])->name('talenta.edit');
    Route::put('/talenta/{talenta}', [App\Http\Controllers\Mobile\TalentaController::class, 'update'])->name('talenta.update');
    Route::delete('/talenta/{talenta}', [App\Http\Controllers\Mobile\TalentaController::class, 'destroy'])->name('talenta.destroy');
    Route::get('/talenta/file/{filename}', [App\Http\Controllers\Mobile\TalentaController::class, 'lihatFile'])->name('talenta.file');

    // Monitoring (kepala madrasah)
    Route::get('/monitor-presensi', [App\Http\Controllers\Mobile\Monitoring\MonitoringController::class, 'monitorPresensi'])->name('monitor-presensi');
    Route::get('/monitor-map', [App\Http\Controllers\Mobile\Monitoring\MonitoringController::class, 'monitorMap'])->name('monitor-map');
    Route::get('/monitor-jadwal-mengajar', [App\Http\Controllers\Mobile\Monitoring\MonitoringController::class, 'monitorJadwalMengajar'])->name('monitor-jadwal-mengajar');
    Route::get('/monitor-jurnal-mengajar', [App\Http\Controllers\Mobile\Monitoring\MonitoringController::class, 'monitorJurnalMengajar'])->name('monitor-jurnal-mengajar');
    Route::get('/academic-calendar-approvals', [AcademicCalendarEventController::class, 'principalIndex'])->name('academic-calendar-approvals');
    Route::post('/academic-calendar-approvals/approve-all', [AcademicCalendarEventController::class, 'principalApproveAll'])->name('academic-calendar-approvals.approve-all');
    Route::post('/academic-calendar-approvals/{academic_calendar_event}/approve', [AcademicCalendarEventController::class, 'principalApprove'])->name('academic-calendar-approvals.approve');
    Route::post('/academic-calendar-approvals/{academic_calendar_event}/reject', [AcademicCalendarEventController::class, 'principalReject'])->name('academic-calendar-approvals.reject');
    Route::get('/picket-schedules', [PicketScheduleController::class, 'mobileIndex'])->name('picket-schedules.index');
    Route::post('/picket-schedules/{picket_schedule_period}/submit', [PicketScheduleController::class, 'mobileSubmit'])->name('picket-schedules.submit');
    Route::post('/academic-calendar-approvals/picket-submissions/{picket_schedule_submission}/approve', [PicketScheduleController::class, 'principalApprove'])->name('academic-calendar-approvals.picket-submissions.approve');
    Route::post('/academic-calendar-approvals/picket-submissions/{picket_schedule_submission}/reject', [PicketScheduleController::class, 'principalReject'])->name('academic-calendar-approvals.picket-submissions.reject');
    Route::post('/academic-calendar-approvals/picket-periods/{picket_schedule_period}/approve', [AcademicCalendarEventController::class, 'principalApprovePicketPeriod'])->name('academic-calendar-approvals.picket-periods.approve');
    Route::post('/academic-calendar-approvals/picket-periods/{picket_schedule_period}/reject', [AcademicCalendarEventController::class, 'principalRejectPicketPeriod'])->name('academic-calendar-approvals.picket-periods.reject');

    // Notification routes
    Route::get('/notifications', [App\Http\Controllers\NotificationController::class, 'index'])->name('notifications');
    Route::post('/notifications/{id}/read', [App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/mark-all-read', [App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
    Route::get('/notifications/unread-count', [App\Http\Controllers\NotificationController::class, 'getUnreadCount'])->name('notifications.unread-count');

    // Siswa
    Route::prefix('siswa')->name('siswa.')->middleware(['role:siswa'])->group(function () {
        Route::get('/', [SiswaController::class, 'dashboard'])->name('index');
        Route::get('/dashboard', [SiswaController::class, 'dashboard'])->name('dashboard');
        Route::get('/tagihan', [SiswaController::class, 'tagihan'])->name('tagihan');
        Route::get('/pembayaran', [SiswaController::class, 'pembayaran'])->name('pembayaran');
        Route::get('/billing/{tagihanId}', [SiswaController::class, 'billing'])->name('billing');
        Route::get('/riwayat-pembayaran', [SiswaController::class, 'riwayat'])->name('riwayat');
        Route::get('/detail/{tagihanId}', [SiswaController::class, 'detail'])->name('detail');
        Route::get('/bukti-pembayaran/{paymentId}', [SiswaController::class, 'bukti'])->name('bukti');
        Route::get('/notifikasi', [SiswaController::class, 'notifications'])->name('notifikasi');
        Route::get('/profile', [SiswaController::class, 'profile'])->name('profile');
        Route::get('/chat-admin', [SiswaController::class, 'chat'])->name('chat');
        Route::post('/chat-admin', [SiswaController::class, 'sendChat'])->name('chat.send');
    });

    // Simfoni (Data SK Tenaga Pendidik)
    Route::get('/simfoni', [App\Http\Controllers\Mobile\Simfoni\SimfoniController::class, 'show'])->name('simfoni.show');
    Route::post('/simfoni', [App\Http\Controllers\Mobile\Simfoni\SimfoniController::class, 'store'])->name('simfoni.store');
});

// Instumen Talenta routes - monitoring, upload and evaluation pages
Route::middleware(['auth'])->group(function () {
    Route::prefix('instumen-talenta')->name('instumen-talenta.')->group(function () {
        Route::get('/kelengkapan', [App\Http\Controllers\InstumenTalentaController::class, 'kelengkapan'])->name('kelengkapan');
        Route::get('/upload-tugas', [App\Http\Controllers\InstumenTalentaController::class, 'uploadTugas'])->name('upload-tugas');
        Route::post('/download-tugas', [App\Http\Controllers\InstumenTalentaController::class, 'downloadTugas'])->name('download-tugas');
        // Download peserta yang BELUM upload tugas (Excel)
        Route::get('/download-tugas-belum', [App\Http\Controllers\InstumenTalentaController::class, 'downloadTugasBelum'])->name('download-tugas-belum');
        // Page: lihat peserta yang BELUM upload tugas
        Route::get('/belum-upload-tugas', [App\Http\Controllers\InstumenTalentaController::class, 'belumUploadTugas'])->name('belum-upload-tugas');
        Route::get('/instrumen-penilaian', [App\Http\Controllers\InstumenTalentaController::class, 'instrumenPenilaian'])->name('instrumen-penilaian');
        Route::get('/nilai-tugas', [App\Http\Controllers\InstumenTalentaController::class, 'nilaiTugas'])->name('nilai-tugas');
        Route::get('/upload-sertifikat', [App\Http\Controllers\InstumenTalentaController::class, 'uploadSertifikat'])->name('upload-sertifikat');
    });
});

// panduan route - accessible by super_admin and pengurus
Route::get('/panduan', [PanduanController::class, 'index'])->name('panduan.index')->middleware(['auth', 'role:super_admin,pengurus']);

Route::prefix('masterdata')->middleware(['auth', 'role:super_admin,admin,pengurus'])->group(function () {
    Route::get('/admin', [AdminController::class, 'index'])->name('admin.index');
    Route::post('/admin/store', [AdminController::class, 'store'])->name('admin.store');
    Route::post('/admin/import', [AdminController::class, 'import'])->name('admin.import');
    Route::put('/admin/update/{id}', [AdminController::class, 'update'])->name('admin.update');
    Route::delete('/admin/{admin}', [AdminController::class, 'destroy'])
        ->middleware(['auth', 'role:super_admin,admin,pengurus'])
        ->whereNumber('admin')
        ->name('admin.destroy');

    Route::get('/pengurus', [App\Http\Controllers\PengurusController::class, 'index'])->name('pengurus.index');
    Route::post('/pengurus/store', [App\Http\Controllers\PengurusController::class, 'store'])->name('pengurus.store');
    Route::put('/pengurus/update/{id}', [App\Http\Controllers\PengurusController::class, 'update'])->name('pengurus.update');
    Route::delete('/pengurus/{pengurus}', [App\Http\Controllers\PengurusController::class, 'destroy'])->name('pengurus.destroy');

    Route::get('/madrasah', [App\Http\Controllers\MadrasahController::class, 'index'])->name('madrasah.index');
    Route::get('/tenaga-pendidik', [App\Http\Controllers\TenagaPendidikController::class, 'index'])->name('tenaga-pendidik.index');
    Route::get('/jumlah-siswa-kelas', [TeachingClassStudentCountController::class, 'index'])->name('class-student-counts.index');
    Route::post('/jumlah-siswa-kelas', [TeachingClassStudentCountController::class, 'store'])->name('class-student-counts.store');
    Route::put('/jumlah-siswa-kelas/{classStudentCount}', [TeachingClassStudentCountController::class, 'update'])->name('class-student-counts.update');
    Route::delete('/jumlah-siswa-kelas/{classStudentCount}', [TeachingClassStudentCountController::class, 'destroy'])->name('class-student-counts.destroy');

    // Yayasan routes
    Route::get('/yayasan', [App\Http\Controllers\YayasanController::class, 'index'])->name('yayasan.index');
    Route::post('/yayasan/store', [App\Http\Controllers\YayasanController::class, 'store'])->name('yayasan.store');
    Route::put('/yayasan/update/{id}', [App\Http\Controllers\YayasanController::class, 'update'])->name('yayasan.update');
    Route::delete('/yayasan/destroy/{id}', [App\Http\Controllers\YayasanController::class, 'destroy'])->name('yayasan.destroy');
});

Route::prefix('masterdata')->middleware(['auth', 'role:super_admin'])->group(function () {
    Route::get('/operator-spp', [App\Http\Controllers\SppOperatorController::class, 'index'])->name('operator-spp.index');
    Route::post('/operator-spp/{registration}/approve', [App\Http\Controllers\SppOperatorController::class, 'approve'])->name('operator-spp.approve');
    Route::post('/operator-spp/{registration}/reject', [App\Http\Controllers\SppOperatorController::class, 'reject'])->name('operator-spp.reject');
    Route::put('/operator-spp/accounts/{user}', [App\Http\Controllers\SppOperatorController::class, 'updateAccount'])->name('operator-spp.accounts.update');
    Route::patch('/operator-spp/accounts/{user}/status', [App\Http\Controllers\SppOperatorController::class, 'updateAccountStatus'])->name('operator-spp.accounts.status');
});

// DPS (Dewan Pengawas Sekolah) - Super Admin only
Route::prefix('masterdata')->middleware(['auth', 'role:super_admin'])->group(function () {
    Route::get('/dps', [DpsController::class, 'index'])->name('dps.index');
    Route::get('/dps/create', [DpsController::class, 'create'])->name('dps.create');
    Route::post('/dps', [DpsController::class, 'store'])->name('dps.store');
    Route::post('/dps/import', [DpsController::class, 'import'])->name('dps.import');
    Route::get('/dps/import-credentials/{token}', [DpsController::class, 'downloadCredentials'])->name('dps.credentials.download');
    Route::get('/dps/accounts/export', [DpsController::class, 'exportAccounts'])->name('dps.accounts.export');
    Route::get('/dps/{madrasah}', [DpsController::class, 'show'])->name('dps.show');
    Route::get('/dps/member/{member}/edit', [DpsController::class, 'edit'])->name('dps.edit');
    Route::put('/dps/member/{member}', [DpsController::class, 'update'])->name('dps.update');
    Route::delete('/dps/member/{member}', [DpsController::class, 'destroy'])->name('dps.destroy');
});

Route::prefix('spp-siswa')->middleware(['auth', 'role:super_admin,admin_spp,pengurus'])->name('spp-siswa.')->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\SppSiswaController::class, 'dashboard'])->name('dashboard');
    Route::get('/tagihan', [App\Http\Controllers\SppSiswaController::class, 'tagihan'])->name('tagihan');
    Route::post('/tagihan', [App\Http\Controllers\SppSiswaController::class, 'storeTagihan'])->name('tagihan.store');
    Route::post('/tagihan/bulk', [App\Http\Controllers\SppSiswaController::class, 'storeBulkTagihan'])->name('tagihan.bulk-store');
    Route::post('/tagihan/import', [App\Http\Controllers\SppSiswaController::class, 'importTagihan'])->name('tagihan.import');
    Route::get('/tagihan/template', [App\Http\Controllers\SppSiswaController::class, 'templateTagihan'])->name('tagihan.template');
    Route::post('/bni-va/export', [App\Http\Controllers\SppSiswaController::class, 'exportBniVa'])->name('bni-va.export');
    Route::post('/bni-va/import', [App\Http\Controllers\SppSiswaController::class, 'importBniVa'])->name('bni-va.import');
    Route::get('/va-number', [App\Http\Controllers\SppSiswaVaController::class, 'index'])->name('va-number');
    Route::get('/va-number/input', [App\Http\Controllers\SppSiswaVaController::class, 'inputPage'])->name('va-number.input');
    Route::get('/va-number/school/{madrasah}', [App\Http\Controllers\SppSiswaVaController::class, 'schoolDetail'])->name('va-number.school-detail');
    Route::get('/va-number/school/{madrasah}/template', [App\Http\Controllers\SppSiswaVaController::class, 'downloadTemplate'])->name('va-number.school-template');
    Route::post('/va-number/school/{madrasah}/import', [App\Http\Controllers\SppSiswaVaController::class, 'importSchool'])->name('va-number.school-import');
    Route::get('/va-number/all-template', [App\Http\Controllers\SppSiswaVaController::class, 'downloadAllTemplate'])->name('va-number.all-template');
    Route::post('/va-number/all-import', [App\Http\Controllers\SppSiswaVaController::class, 'importAll'])->name('va-number.all-import');
    Route::post('/va-number', [App\Http\Controllers\SppSiswaVaController::class, 'store'])->name('va-number.store');
    Route::delete('/va-number/{va}', [App\Http\Controllers\SppSiswaVaController::class, 'destroy'])->name('va-number.destroy');
    Route::post('/va-number/school-code', [App\Http\Controllers\SppSiswaVaController::class, 'storeSchoolBniCode'])->name('va-number.school-code.store');
    Route::delete('/tagihan/{bill}', [App\Http\Controllers\SppSiswaController::class, 'destroyTagihan'])->name('tagihan.destroy');
    Route::post('/tagihan/{bill}/generate-bni-va', [App\Http\Controllers\SppSiswaPaymentController::class, 'generateBniVa'])->name('tagihan.generate-bni-va');
    Route::get('/transaksi', [App\Http\Controllers\SppSiswaController::class, 'transaksi'])->name('transaksi');
    Route::post('/transaksi', [App\Http\Controllers\SppSiswaController::class, 'storeTransaksi'])->name('transaksi.store');
    Route::get('/laporan', [App\Http\Controllers\SppSiswaController::class, 'laporan'])->name('laporan');
    Route::get('/pengaturan', [App\Http\Controllers\SppSiswaController::class, 'pengaturan'])->name('pengaturan');
    Route::post('/pengaturan', [App\Http\Controllers\SppSiswaController::class, 'storePengaturan'])->name('pengaturan.store');
    Route::put('/pengaturan/{setting}', [App\Http\Controllers\SppSiswaController::class, 'updatePengaturan'])->name('pengaturan.update');
});

Route::prefix('admin-masterdata')->middleware(['auth', 'role:super_admin,pengurus'])->group(function () {
    Route::get('/admin', [AdminController::class, 'index'])->name('admin_masterdata.admin.index');
    Route::post('/admin/store', [AdminController::class, 'store'])->name('admin_masterdata.admin.store');
    Route::post('/admin/import', [AdminController::class, 'import'])->name('admin_masterdata.admin.import');
    Route::put('/admin/update/{id}', [AdminController::class, 'update'])->name('admin_masterdata.admin.update');
    Route::delete('/admin/{admin}', [AdminController::class, 'destroy'])
        ->middleware(['auth', 'role:super_admin,pengurus'])
        ->whereNumber('admin')
        ->name('admin_masterdata.admin.destroy');

    Route::get('/madrasah', [App\Http\Controllers\MadrasahController::class, 'index'])->name('admin_masterdata.madrasah.index');
    Route::post('/madrasah/store', [App\Http\Controllers\MadrasahController::class, 'store'])->name('admin_masterdata.madrasah.store');
    Route::put('/madrasah/update/{id}', [App\Http\Controllers\MadrasahController::class, 'update'])->name('admin_masterdata.madrasah.update');
    Route::delete('/madrasah/destroy/{id}', [App\Http\Controllers\MadrasahController::class, 'destroy'])->name('admin_masterdata.madrasah.destroy');
    Route::post('/madrasah/import', [App\Http\Controllers\MadrasahController::class, 'import'])->name('admin_masterdata.madrasah.import');

    Route::get('/data-madrasah', [App\Http\Controllers\DataMadrasahController::class, 'index'])->name('admin.data_madrasah');
    Route::get('/data-madrasah/export', [App\Http\Controllers\DataMadrasahController::class, 'export'])->name('admin.data_madrasah.export');

    Route::get('/tenaga-pendidik', [App\Http\Controllers\TenagaPendidikController::class, 'index'])->name('admin_masterdata.tenaga-pendidik.index');
    Route::get('/tenaga-pendidik/data', [App\Http\Controllers\TenagaPendidikController::class, 'data'])->name('admin_masterdata.tenaga-pendidik.data');
    Route::get('/tenaga-pendidik/export-school-summary', [App\Http\Controllers\TenagaPendidikController::class, 'exportSchoolSummary'])->name('admin_masterdata.tenaga-pendidik.export-school-summary');
    Route::get('/tenaga-pendidik/export-complete', [App\Http\Controllers\TenagaPendidikController::class, 'exportComplete'])->name('admin_masterdata.tenaga-pendidik.export-complete');
    Route::get('/tenaga-pendidik/export-by-school', [App\Http\Controllers\TenagaPendidikController::class, 'exportBySchool'])->name('admin_masterdata.tenaga-pendidik.export-by-school');
    Route::post('/tenaga-pendidik/store', [App\Http\Controllers\TenagaPendidikController::class, 'store'])->name('admin_masterdata.tenaga-pendidik.store');
    Route::put('/tenaga-pendidik/update/{id}', [App\Http\Controllers\TenagaPendidikController::class, 'update'])->name('admin_masterdata.tenaga-pendidik.update');
    Route::delete('/tenaga-pendidik/destroy/{id}', [App\Http\Controllers\TenagaPendidikController::class, 'destroy'])->name('admin_masterdata.tenaga-pendidik.destroy');
    Route::post('/tenaga-pendidik/import', [App\Http\Controllers\TenagaPendidikController::class, 'import'])->name('admin_masterdata.tenaga-pendidik.import');

    Route::get('/status-kepegawaian', [App\Http\Controllers\StatusKepegawaianController::class, 'index'])->name('admin_masterdata.status-kepegawaian.index');
    Route::post('/status-kepegawaian/store', [App\Http\Controllers\StatusKepegawaianController::class, 'store'])->name('admin_masterdata.status-kepegawaian.store');
    Route::put('/status-kepegawaian/update/{id}', [App\Http\Controllers\StatusKepegawaianController::class, 'update'])->name('admin_masterdata.status-kepegawaian.update');
    Route::delete('/status-kepegawaian/destroy/{id}', [App\Http\Controllers\StatusKepegawaianController::class, 'destroy'])->name('admin_masterdata.status-kepegawaian.destroy');
    Route::post('/status-kepegawaian/import', [App\Http\Controllers\StatusKepegawaianController::class, 'import'])->name('admin_masterdata.status-kepegawaian.import');

    Route::get('/tahun-pelajaran', [App\Http\Controllers\TahunPelajaranController::class, 'index'])->name('admin_masterdata.tahun-pelajaran.index');
    Route::post('/tahun-pelajaran/store', [App\Http\Controllers\TahunPelajaranController::class, 'store'])->name('admin_masterdata.tahun-pelajaran.store');
    Route::put('/tahun-pelajaran/update/{id}', [App\Http\Controllers\TahunPelajaranController::class, 'update'])->name('admin_masterdata.tahun-pelajaran.update');
    Route::delete('/tahun-pelajaran/destroy/{id}', [App\Http\Controllers\TahunPelajaranController::class, 'destroy'])->name('admin_masterdata.tahun-pelajaran.destroy');
    Route::post('/tahun-pelajaran/import', [App\Http\Controllers\TahunPelajaranController::class, 'import'])->name('admin_masterdata.tahun-pelajaran.import');

    Route::get('/broadcast-numbers', [App\Http\Controllers\BroadcastNumberController::class, 'index'])->name('admin_masterdata.broadcast-numbers.index');
    Route::post('/broadcast-numbers/store', [App\Http\Controllers\BroadcastNumberController::class, 'store'])->name('admin_masterdata.broadcast-numbers.store');
    Route::put('/broadcast-numbers/update/{id}', [App\Http\Controllers\BroadcastNumberController::class, 'update'])->name('admin_masterdata.broadcast-numbers.update');
    Route::delete('/broadcast-numbers/destroy/{id}', [App\Http\Controllers\BroadcastNumberController::class, 'destroy'])->name('admin_masterdata.broadcast-numbers.destroy');
    Route::post('/broadcast-numbers/send-broadcast', [App\Http\Controllers\BroadcastNumberController::class, 'sendBroadcast'])->name('admin_masterdata.broadcast-numbers.send-broadcast');
    Route::post('/broadcast-numbers/test-connection', [App\Http\Controllers\BroadcastNumberController::class, 'testConnection'])->name('admin_masterdata.broadcast-numbers.test-connection');
});

Route::prefix('masterdata')->middleware(['auth', 'role:super_admin,admin,pengurus'])->group(function () {
    // Madrasah routes
    Route::get('/madrasah', [MadrasahController::class, 'index'])->name('madrasah.index');
    Route::post('/madrasah/store', [MadrasahController::class, 'store'])->name('madrasah.store');
    Route::put('/madrasah/update/{id}', [MadrasahController::class, 'update'])->name('madrasah.update');
    Route::delete('/madrasah/destroy/{id}', [MadrasahController::class, 'destroy'])->name('madrasah.destroy');
    Route::post('/madrasah/import', [MadrasahController::class, 'import'])->name('madrasah.import');

});

Route::prefix('masterdata')->middleware(['auth', 'role:super_admin,pengurus,admin_yayasan'])->group(function () {
    // Foundation school profiles
    Route::get('/madrasah/profile', [MadrasahController::class, 'profile'])->name('madrasah.profile');
    Route::get('/madrasah/profile/export', [MadrasahController::class, 'exportProfileSummary'])->name('madrasah.profile.export');
    Route::get('/madrasah/{id}/detail', [MadrasahController::class, 'detail'])->name('madrasah.detail');
});

Route::prefix('masterdata')->middleware(['auth', 'role:super_admin,admin,pengurus'])->group(function () {
    Route::get('/tenaga-pendidik', [TenagaPendidikController::class, 'index'])->name('tenaga-pendidik.index');
    Route::get('/tenaga-pendidik/pengajuan', [TenagaPendidikController::class, 'submissions'])->name('tenaga-pendidik.submissions');
    Route::get('/tenaga-pendidik/data', [TenagaPendidikController::class, 'data'])->name('tenaga-pendidik.data');
    Route::get('/tenaga-pendidik/export-school-summary', [TenagaPendidikController::class, 'exportSchoolSummary'])->name('tenaga-pendidik.export-school-summary');
    Route::get('/tenaga-pendidik/export-complete', [TenagaPendidikController::class, 'exportComplete'])->name('tenaga-pendidik.export-complete');
    Route::get('/tenaga-pendidik/export-by-school', [TenagaPendidikController::class, 'exportBySchool'])->name('tenaga-pendidik.export-by-school');
    Route::post('/tenaga-pendidik/store', [TenagaPendidikController::class, 'store'])->name('tenaga-pendidik.store');
    Route::put('/tenaga-pendidik/update/{id}', [TenagaPendidikController::class, 'update'])->name('tenaga-pendidik.update');
    Route::delete('/tenaga-pendidik/destroy/{id}', [TenagaPendidikController::class, 'destroy'])->name('tenaga-pendidik.destroy');
    Route::post('/tenaga-pendidik/import', [TenagaPendidikController::class, 'import'])->name('tenaga-pendidik.import');
    Route::post('/tenaga-pendidik/submissions/{submission}/approve', [TenagaPendidikController::class, 'approveSubmission'])->name('tenaga-pendidik.submissions.approve');
    Route::post('/tenaga-pendidik/submissions/{submission}/reject', [TenagaPendidikController::class, 'rejectSubmission'])->name('tenaga-pendidik.submissions.reject');
    Route::post('/tenaga-pendidik/submissions/{submission}/resubmit', [TenagaPendidikController::class, 'resubmitSubmission'])->name('tenaga-pendidik.submissions.resubmit');

    // Status Kepegawaian routes
    Route::get('/status-kepegawaian', [StatusKepegawaianController::class, 'index'])->name('status-kepegawaian.index');
    Route::post('/status-kepegawaian/store', [StatusKepegawaianController::class, 'store'])->name('status-kepegawaian.store');
    Route::put('/status-kepegawaian/update/{id}', [StatusKepegawaianController::class, 'update'])->name('status-kepegawaian.update');
    Route::delete('/status-kepegawaian/destroy/{id}', [StatusKepegawaianController::class, 'destroy'])->name('status-kepegawaian.destroy');
    Route::post('/status-kepegawaian/import', [StatusKepegawaianController::class, 'import'])->name('status-kepegawaian.import');

    // Tahun Pelajaran routes
    Route::get('/tahun-pelajaran', [App\Http\Controllers\TahunPelajaranController::class, 'index'])->name('tahun-pelajaran.index');
    Route::post('/tahun-pelajaran/store', [App\Http\Controllers\TahunPelajaranController::class, 'store'])->name('tahun-pelajaran.store');
    Route::put('/tahun-pelajaran/update/{id}', [App\Http\Controllers\TahunPelajaranController::class, 'update'])->name('tahun-pelajaran.update');
    Route::delete('/tahun-pelajaran/destroy/{id}', [App\Http\Controllers\TahunPelajaranController::class, 'destroy'])->name('tahun-pelajaran.destroy');
    Route::post('/tahun-pelajaran/import', [App\Http\Controllers\TahunPelajaranController::class, 'import'])->name('tahun-pelajaran.import');
});

Route::prefix('sk-yayasan')->middleware(['auth'])->name('sk-yayasan.')->group(function () {
    Route::get('/dokumen/{document}/download', [SkYayasanController::class, 'downloadDocument'])->name('documents.download');
    Route::get('/import-batches/{batch}/attachments/{type}', [SkYayasanController::class, 'downloadImportBatchAttachment'])->name('import-batches.attachments.download');

    Route::middleware(['role:super_admin,admin_yayasan'])->group(function () {
        Route::get('/dashboard', [SkYayasanController::class, 'dashboard'])->name('dashboard');
        Route::get('/nomor-sk', [SkYayasanController::class, 'numberIndex'])->name('numbers.index');
        Route::post('/nomor-sk/hapus', [SkYayasanController::class, 'clearSelectedSchoolDocumentNumbers'])->name('numbers.bulk-clear');
        Route::post('/nomor-sk/atur-rentang', [SkYayasanController::class, 'bulkRenumberSelectedSchoolNumbers'])->name('numbers.bulk-renumber');
        Route::post('/nomor-sk/request/{submission}', [SkYayasanController::class, 'assignDocumentNumberToSubmission'])->name('numbers.assign-request-number');
        Route::patch('/nomor-sk/{document}', [SkYayasanController::class, 'updateDocumentNumber'])->name('numbers.update');
        Route::get('/pengajuan', [SkYayasanController::class, 'superAdminPengajuan'])->name('pengajuan.index');
        Route::get('/pengajuan/export-sekolah-summary', [SkYayasanController::class, 'exportSchoolSubmissionSummary'])->name('pengajuan.export-school-summary');
        Route::get('/pengajuan/import-batches/{batch}/export-pdf', [SkYayasanController::class, 'exportImportBatchPdf'])->name('pengajuan.export-batch-pdf');
        Route::patch('/pengajuan/{submission}/status', [SkYayasanController::class, 'updateSubmissionStatus'])->name('pengajuan.update-status');
        Route::patch('/pengajuan/{submission}/restore', [SkYayasanController::class, 'restoreRejectedSubmission'])->name('pengajuan.restore');
        Route::patch('/import-batches/{batch}/restore', [SkYayasanController::class, 'restoreRejectedImportBatch'])->name('import-batches.restore');
        Route::patch('/import-batches/{batch}/rows', [SkYayasanController::class, 'updateImportBatchRows'])->name('import-batches.rows.update');
        Route::patch('/import-batches/{batch}/review', [SkYayasanController::class, 'reviewImportBatch'])->name('import-batches.review');
        Route::delete('/import-batches/{batch}', [SkYayasanController::class, 'destroyImportBatch'])->name('import-batches.destroy');
        Route::get('/template', [SkYayasanController::class, 'templateIndex'])->name('template.index');
        Route::post('/template', [SkYayasanController::class, 'storeTemplate'])->name('template.store');
        Route::post('/template/{template}/duplicate', [SkYayasanController::class, 'duplicateTemplate'])->name('template.duplicate');
        Route::match(['post', 'put'], '/template/preview-pdf', [SkYayasanController::class, 'previewTemplatePdf'])->name('template.preview-pdf');
        Route::put('/template/{template}', [SkYayasanController::class, 'updateTemplate'])->name('template.update');
        Route::delete('/template/{template}', [SkYayasanController::class, 'destroyTemplate'])->name('template.destroy');
        Route::get('/generate', [SkYayasanController::class, 'generateIndex'])->name('generate.index');
        Route::get('/upload-scan', [SkYayasanController::class, 'scanUploadIndex'])->name('scan-upload.index');
        Route::post('/upload-scan/file', [SkYayasanController::class, 'uploadScanFile'])->name('scan-upload.file');
        Route::patch('/generate/settings', [SkYayasanController::class, 'updateGenerateSettings'])->name('generate.settings.update');
        Route::post('/generate/appointment-nipm-sync', [SkYayasanController::class, 'syncGenerateAppointmentNipm'])->name('generate.appointment-nipm-sync');
        Route::post('/generate/regenerate-all', [SkYayasanController::class, 'regenerateAllDocuments'])->name('generate.regenerate-all');
        Route::patch('/generate/lock-all', [SkYayasanController::class, 'lockAllDocumentNumbers'])->name('generate.lock-all');
        Route::get('/generate/sekolah/{madrasah}', [SkYayasanController::class, 'generateSchoolIndex'])->name('generate.school');
        Route::get('/generate/sekolah/{madrasah}/verifikasi', [SkYayasanController::class, 'verifySchoolIndex'])->name('generate.school.verify');
        Route::patch('/generate/verifikasi/{submission}', [SkYayasanController::class, 'updateSkVerification'])->name('generate.verify.update');
        Route::patch('/generate/sekolah/{madrasah}/submission-letter', [SkYayasanController::class, 'updateGenerateSchoolSubmissionLetter'])->name('generate.school.submission-letter.update');
        Route::patch('/generate/sekolah/{madrasah}/lock-number', [SkYayasanController::class, 'lockSchoolDocumentNumbers'])->name('generate.school.lock-number');
        Route::post('/generate/sekolah/{madrasah}/renumber', [SkYayasanController::class, 'renumberSchoolDocumentNumbers'])->name('generate.school.renumber');
        Route::post('/generate/sekolah/{madrasah}/pdf', [SkYayasanController::class, 'generateSchoolPdf'])->name('generate.school.pdf');
        Route::post('/generate', [SkYayasanController::class, 'generateDocument'])->name('generate.store');
        Route::patch('/generate/{document}/publish', [SkYayasanController::class, 'publishDocument'])->name('generate.publish');
    });

    Route::middleware(['role:admin'])->group(function () {
        Route::get('/perpanjangan', [SkYayasanController::class, 'schoolIndex'])->name('sekolah.index');
        Route::post('/perpanjangan', [SkYayasanController::class, 'storeSchoolSubmission'])->name('sekolah.store');
        Route::patch('/perpanjangan/import-batches/{batch}', [SkYayasanController::class, 'updateRejectedSchoolSubmission'])->name('sekolah.import-batches.update');
        Route::patch('/perpanjangan/import-batches/{batch}/rows', [SkYayasanController::class, 'updateSchoolImportBatchRows'])->name('sekolah.import-batches.rows.update');
        Route::get('/perpanjangan/template-import', [SkYayasanController::class, 'schoolImportTemplate'])->name('sekolah.template-import');
        Route::post('/perpanjangan/import', [SkYayasanController::class, 'importSchoolUsers'])->name('sekolah.import');
    });
});

// customers route
Route::get('/customers', [App\Http\Controllers\CustomerController::class, 'index'])->name('customers.list');

// Presensi Routes - accessible by tenaga_pendidik, admin, super_admin
Route::middleware(['auth'])->group(function () {
    Route::get('/presensi', [PresensiController::class, 'index'])->name('presensi.index');
    Route::get('/presensi/create', [PresensiController::class, 'create'])->name('presensi.create')->middleware('role:tenaga_pendidik,karyawan,admin,super_admin');
    Route::post('/presensi/store', [PresensiController::class, 'store'])->name('presensi.store')->middleware('role:tenaga_pendidik,karyawan,admin,super_admin');
    Route::get('/presensi/laporan', [PresensiController::class, 'laporan'])->name('presensi.laporan');
});

Route::prefix('izin')->middleware(['auth'])->group(function () {
    Route::middleware(['role:tenaga_pendidik'])->group(function () {
        Route::get('/create', [IzinController::class, 'create'])->name('izin.create');
        Route::post('/store', [IzinController::class, 'store'])->name('izin.store');
    });

    Route::middleware(['role:admin,super_admin,pengurus,tenaga_pendidik'])->group(function () {
        Route::get('/', [IzinController::class, 'index'])->name('izin.index');

        // Presensi-based izin
        Route::post('/{presensi}/approve', [IzinController::class, 'approve'])->name('izin.approve');
        Route::post('/{presensi}/reject', [IzinController::class, 'reject'])->name('izin.reject');

        // Izin tugas luar (table izins)
        Route::post('/model/{izin}/approve', [IzinController::class, 'approveIzinModel'])->name('izin.model.approve');
        Route::post('/model/{izin}/reject', [IzinController::class, 'rejectIzinModel'])->name('izin.model.reject');

        // Batch approve/reject routes for kepala madrasah/sekolah
        Route::post('/approve-all', [IzinController::class, 'approveAll'])->name('izin.approve.all');
        Route::post('/reject-all', [IzinController::class, 'rejectAll'])->name('izin.reject.all');
    });
});

// Direct route for /izin/store
Route::post('/izin/store', [IzinController::class, 'store'])->middleware(['auth', 'role:tenaga_pendidik'])->name('izin.store');

// Update User Details
Route::post('/update-profile/{id}', [App\Http\Controllers\HomeController::class, 'updateProfile'])
    ->middleware(['auth', 'throttle:5,1'])
    ->whereNumber('id')
    ->name('updateProfile');
Route::post('/update-password/{id}', [App\Http\Controllers\HomeController::class, 'updatePassword'])
    ->middleware(['auth', 'throttle:5,1'])
    ->whereNumber('id')
    ->name('updatePassword');

// Language Translation
Route::get('index/{locale}', [App\Http\Controllers\HomeController::class, 'lang']);

// Sitemap route
Route::get('/sitemap.xml', [App\Http\Controllers\SitemapController::class, 'index'])->name('sitemap');

use App\Http\Controllers\Auth\LoginController;

Route::get('/login/operator-spp', [LoginController::class, 'showSppOperatorLoginForm'])
    ->middleware(['guest'])
    ->name('login.operator-spp');
Route::post('/login/operator-spp', [LoginController::class, 'loginSppOperator'])
    ->middleware(['guest', 'throttle:6,1'])
    ->name('login.operator-spp.submit');

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware(['auth', 'throttle:10,1'])
    ->name('logout');

// Data Sekolah Routes
Route::middleware(['auth', 'role:super_admin,admin,admin_spp,pengurus'])->prefix('data-sekolah')->name('data-sekolah.')->group(function () {
    Route::get('/siswa', [App\Http\Controllers\DataSekolahController::class, 'siswa'])->name('siswa');
    Route::get('/guru', [App\Http\Controllers\DataSekolahController::class, 'guru'])->name('guru');
    Route::post('/update-siswa/{madrasahId}', [App\Http\Controllers\DataSekolahController::class, 'updateSiswa'])->name('update-siswa');
    Route::post('/update-guru/{madrasahId}', [App\Http\Controllers\DataSekolahController::class, 'updateGuru'])->name('update-guru');
    Route::get('/data-siswa', [App\Http\Controllers\DataSiswaController::class, 'index'])->name('data-siswa.index');
    Route::get('/data-siswa/export-upload-summary', [App\Http\Controllers\DataSiswaController::class, 'exportUploadSummary'])->name('data-siswa.export-upload-summary');
    Route::get('/data-siswa/export-complete', [App\Http\Controllers\DataSiswaController::class, 'exportComplete'])->name('data-siswa.export-complete');
    Route::post('/data-siswa', [App\Http\Controllers\DataSiswaController::class, 'store'])->name('data-siswa.store');
    Route::put('/data-siswa/bulk-update', [App\Http\Controllers\DataSiswaController::class, 'bulkUpdate'])->name('data-siswa.bulk-update');
    Route::put('/data-siswa/{siswa}', [App\Http\Controllers\DataSiswaController::class, 'update'])->name('data-siswa.update');
    Route::post('/data-siswa/{siswa}/reset-login-password', [App\Http\Controllers\DataSiswaController::class, 'resetLoginPassword'])->name('data-siswa.reset-login-password');
    Route::delete('/data-siswa/{siswa}', [App\Http\Controllers\DataSiswaController::class, 'destroy'])->name('data-siswa.destroy');
    Route::post('/data-siswa/import', [App\Http\Controllers\DataSiswaController::class, 'import'])->name('data-siswa.import');
    Route::get('/data-siswa/template', [App\Http\Controllers\DataSiswaController::class, 'template'])->name('data-siswa.template');
    Route::get('/data-siswa/riwayat-akademik/preview', [App\Http\Controllers\StudentAcademicHistoryController::class, 'preview'])
        ->middleware('role:super_admin,admin')
        ->name('data-siswa.academic-history.preview');
    Route::post('/data-siswa/riwayat-akademik', [App\Http\Controllers\StudentAcademicHistoryController::class, 'store'])
        ->middleware('role:super_admin')
        ->name('data-siswa.academic-history.store');
});

// Check tagihan route outside middleware group to avoid authentication issues
Route::get('/uppm/pembayaran/check-tagihan', [App\Http\Controllers\PembayaranController::class, 'checkTagihan'])->name('pembayaran.check-tagihan');

// Payment result route outside middleware to handle Midtrans callbacks
Route::post('/uppm/pembayaran/midtrans/result', [App\Http\Controllers\PembayaranController::class, 'paymentResult'])
    ->middleware(['auth', 'role:super_admin,pengurus', 'throttle:10,1'])
    ->name('uppm.pembayaran.midtrans.result');
Route::post('/uppm/pembayaran/success', [App\Http\Controllers\PembayaranController::class, 'paymentSuccess'])
    ->middleware(['auth', 'role:super_admin,pengurus', 'throttle:10,1'])
    ->name('uppm.pembayaran.success');
Route::post('/uppm/pembayaran/check-status', [App\Http\Controllers\PembayaranController::class, 'checkPaymentStatus'])
    ->middleware(['auth', 'role:super_admin,pengurus', 'throttle:10,1'])
    ->name('uppm.pembayaran.check-status');

// UPPM Routes
Route::middleware(['auth', 'role:super_admin,pengurus'])->prefix('uppm')->name('uppm.')->group(function () {
    Route::get('/', [App\Http\Controllers\UppmController::class, 'index'])->name('index');
    Route::get('/data-sekolah', [App\Http\Controllers\UppmController::class, 'dataSekolah'])->name('data-sekolah');
    Route::get('/perhitungan-iuran', [App\Http\Controllers\UppmController::class, 'perhitunganIuran'])->name('perhitungan-iuran');
    Route::get('/tagihan', [App\Http\Controllers\UppmController::class, 'tagihan'])->name('tagihan');
    Route::get('/invoice', [App\Http\Controllers\UppmController::class, 'invoice'])->name('invoice');
    Route::get('/invoice/download', [App\Http\Controllers\UppmController::class, 'downloadInvoice'])->name('invoice.download');
    Route::get('/pengaturan', [App\Http\Controllers\UppmController::class, 'pengaturan'])->name('pengaturan');
    Route::post('/pengaturan', [App\Http\Controllers\UppmController::class, 'storePengaturan'])->name('pengaturan.store');
    Route::put('/pengaturan/{id}', [App\Http\Controllers\UppmController::class, 'updatePengaturan'])->name('pengaturan.update');
    Route::delete('/pengaturan/{id}', [App\Http\Controllers\UppmController::class, 'destroyPengaturan'])->name('pengaturan.destroy');
    Route::post('/store-tagihan', [App\Http\Controllers\UppmController::class, 'storeTagihan'])->name('store-tagihan');

    // Pembayaran Routes
    Route::get('/pembayaran', [App\Http\Controllers\PembayaranController::class, 'index'])->name('pembayaran');
    Route::get('/pembayaran/{madrasah_id}', [App\Http\Controllers\PembayaranController::class, 'detail'])->name('pembayaran.detail');
    Route::post('/pembayaran/cash', [App\Http\Controllers\PembayaranController::class, 'pembayaranCash'])->name('pembayaran.cash');
    Route::post('/pembayaran/midtrans', [App\Http\Controllers\PembayaranController::class, 'pembayaranMidtrans'])->name('pembayaran.midtrans');
});

Route::middleware(['auth', 'role:super_admin'])->prefix('uppm')->name('uppm.')->group(function () {
    Route::get('/update-uppm', [App\Http\Controllers\UppmController::class, 'updateUppm'])->name('update-uppm');
    Route::post('/update-uppm', [App\Http\Controllers\UppmController::class, 'storeUpdateUppm'])->name('update-uppm.store');
    Route::put('/update-uppm/{uppmPaymentUpdate}', [App\Http\Controllers\UppmController::class, 'updateUpdateUppm'])->name('update-uppm.update');
    Route::delete('/update-uppm/{uppmPaymentUpdate}', [App\Http\Controllers\UppmController::class, 'destroyUpdateUppm'])->name('update-uppm.destroy');
});

// Instrument Talenta Routes
Route::prefix('instumen-talenta')->name('instumen-talenta.')->middleware(['auth'])->group(function () {
    Route::get('/', [App\Http\Controllers\InstumenTalentaController::class, 'index'])->name('index');

    Route::get('/peserta', function () {
        return view('instumen-talenta.peserta');
    })->name('peserta');

    Route::get('/pemateri', function () {
        return view('instumen-talenta.pemateri');
    })->name('pemateri');

    Route::get('/fasilitator', function () {
        return view('instumen-talenta.fasilitator');
    })->name('fasilitator');

    Route::get('/admin', function () {
        return view('instumen-talenta.admin');
    })->name('admin')->middleware(['role:super_admin,admin,pemateri,fasilitator']);

    // Input Data Routes
    Route::get('/input-peserta', [App\Http\Controllers\InstumenTalentaController::class, 'inputPeserta'])->name('input-peserta')->middleware(['role:super_admin,admin']);
    Route::post('/input-peserta', [App\Http\Controllers\InstumenTalentaController::class, 'storePeserta'])->name('store-peserta')->middleware(['role:super_admin,admin']);
    Route::get('/input-kehadiran-peserta', [App\Http\Controllers\InstumenTalentaController::class, 'inputKehadiranPeserta'])->name('input-kehadiran-peserta')->middleware(['role:super_admin,admin']);
    Route::post('/input-kehadiran-peserta', [App\Http\Controllers\InstumenTalentaController::class, 'storeKehadiranPeserta'])->name('store-kehadiran-peserta')->middleware(['role:super_admin,admin']);
    Route::get('/input-kehadiran-peserta/template', [App\Http\Controllers\InstumenTalentaController::class, 'downloadTemplateKehadiranPeserta'])->name('template-kehadiran-peserta')->middleware(['role:super_admin,admin']);
    Route::post('/input-kehadiran-peserta/import', [App\Http\Controllers\InstumenTalentaController::class, 'importKehadiranPeserta'])->name('import-kehadiran-peserta')->middleware(['role:super_admin,admin']);
    Route::delete('/input-kehadiran-peserta/{kehadiranPeserta}', [App\Http\Controllers\InstumenTalentaController::class, 'deleteKehadiranPeserta'])->name('delete-kehadiran-peserta')->middleware(['role:super_admin,admin']);
    Route::post('/store-kelompok', [App\Http\Controllers\InstumenTalentaController::class, 'storeKelompok'])->name('store-kelompok')->middleware(['role:super_admin,admin']);

    Route::get('/input-pemateri', [App\Http\Controllers\InstumenTalentaController::class, 'inputPemateri'])->name('input-pemateri')->middleware(['role:super_admin,admin']);
    Route::post('/input-pemateri', [App\Http\Controllers\InstumenTalentaController::class, 'storePemateri'])->name('store-pemateri')->middleware(['role:super_admin,admin']);

    Route::get('/input-fasilitator', [App\Http\Controllers\InstumenTalentaController::class, 'inputFasilitator'])->name('input-fasilitator')->middleware(['role:super_admin,admin']);
    Route::post('/input-fasilitator', [App\Http\Controllers\InstumenTalentaController::class, 'storeFasilitator'])->name('store-fasilitator')->middleware(['role:super_admin,admin']);

    Route::get('/input-materi', [App\Http\Controllers\InstumenTalentaController::class, 'inputMateri'])->name('input-materi')->middleware(['role:super_admin,admin']);
    Route::post('/input-materi', [App\Http\Controllers\InstumenTalentaController::class, 'storeMateri'])->name('store-materi')->middleware(['role:super_admin,admin']);

    Route::get('/input-layanan-teknis', [App\Http\Controllers\InstumenTalentaController::class, 'inputLayananTeknis'])->name('input-layanan-teknis')->middleware(['role:super_admin,admin']);
    Route::post('/input-layanan-teknis', [App\Http\Controllers\InstumenTalentaController::class, 'storeLayananTeknis'])->name('store-layanan-teknis')->middleware(['role:super_admin,admin']);

    // Penilaian Routes
    Route::get('/penilaian-pemateri', [App\Http\Controllers\InstumenTalentaController::class, 'penilaianPemateri'])->name('penilaian-pemateri');
    Route::get('/penilaian-fasilitator', [App\Http\Controllers\InstumenTalentaController::class, 'penilaianFasilitator'])->name('penilaian-fasilitator');
    Route::get('/penilaian-teknis', [App\Http\Controllers\InstumenTalentaController::class, 'penilaianTeknis'])->name('penilaian-teknis');

    // Instrumen Penilaian pages (separate views)
    Route::get('/instrumen-penilaian', [App\Http\Controllers\InstumenTalentaController::class, 'instrumenPenilaian'])->name('instrumen-penilaian');
    Route::get('/instrumen-penilaian-fasilitator', [App\Http\Controllers\InstumenTalentaController::class, 'instrumenPenilaianFasilitator'])->name('instrumen-penilaian-fasilitator');
    Route::get('/instrumen-penilaian-pemateri', [App\Http\Controllers\InstumenTalentaController::class, 'instrumenPenilaianPemateri'])->name('instrumen-penilaian-pemateri');
    Route::get('/instrumen-penilaian-teknis', [App\Http\Controllers\InstumenTalentaController::class, 'instrumenPenilaianTeknis'])->name('instrumen-penilaian-teknis');
    // Export endpoints for instrumen penilaian
    Route::get('/instrumen-penilaian/fasilitator/export/{id}', [App\Http\Controllers\InstumenTalentaController::class, 'exportFasilitator'])->name('instrumen-penilaian.fasilitator.export');
    Route::get('/instrumen-penilaian/fasilitator/export-all', [App\Http\Controllers\InstumenTalentaController::class, 'exportFasilitatorAll'])->name('instrumen-penilaian.fasilitator.export_all');
    Route::get('/instrumen-penilaian/pemateri/export/{id}', [App\Http\Controllers\InstumenTalentaController::class, 'exportPemateri'])->name('instrumen-penilaian.pemateri.export');
    Route::get('/instrumen-penilaian/pemateri/export-all', [App\Http\Controllers\InstumenTalentaController::class, 'exportPemateriAll'])->name('instrumen-penilaian.pemateri.export_all');
    Route::get('/instrumen-penilaian/teknis/export/{id}', [App\Http\Controllers\InstumenTalentaController::class, 'exportTeknis'])->name('instrumen-penilaian.teknis.export');
    Route::get('/instrumen-penilaian/teknis/export-all', [App\Http\Controllers\InstumenTalentaController::class, 'exportTeknisAll'])->name('instrumen-penilaian.teknis.export_all');

    // Peserta export endpoints (evaluator-centric)
    Route::get('/instrumen-penilaian/peserta/export/{evaluatorId}', [App\Http\Controllers\InstumenTalentaController::class, 'exportPeserta'])->name('instrumen-penilaian.peserta.export');
    Route::get('/instrumen-penilaian/peserta/export-all', [App\Http\Controllers\InstumenTalentaController::class, 'exportPesertaAll'])->name('instrumen-penilaian.peserta.export_all');
    Route::get('/nilai-tugas/export', [App\Http\Controllers\InstumenTalentaController::class, 'exportNilaiTugas'])->name('nilai-tugas.export');
    Route::get('/nilai-tugas/status-penilaian-materi/export', [App\Http\Controllers\InstumenTalentaController::class, 'exportStatusPenilaianMateri'])->name('nilai-tugas.status-penilaian-materi.export');

    // Upload Nilai Ujian (CSV import + CRUD)
    Route::get('/upload-nilai-ujian', [App\Http\Controllers\InstumenTalentaController::class, 'uploadNilaiUjian'])->name('upload-nilai-ujian')->middleware(['role:super_admin,admin']);
    Route::post('/import-nilai-ujian', [App\Http\Controllers\InstumenTalentaController::class, 'importNilaiUjian'])->name('import-nilai-ujian')->middleware(['role:super_admin,admin']);
    Route::post('/update-nilai-ujian/{id}', [App\Http\Controllers\InstumenTalentaController::class, 'updateNilaiUjian'])->name('update-nilai-ujian')->middleware(['role:super_admin,admin']);
    Route::post('/delete-nilai-ujian/{id}', [App\Http\Controllers\InstumenTalentaController::class, 'deleteNilaiUjian'])->name('delete-nilai-ujian')->middleware(['role:super_admin,admin']);

    // Create User for Pemateri
    Route::post('/create-user-pemateri', [App\Http\Controllers\InstumenTalentaController::class, 'createUserForPemateri'])->name('create-user-pemateri')->middleware(['role:super_admin,admin']);

    // Create User for Fasilitator
    Route::post('/create-user-fasilitator', [App\Http\Controllers\InstumenTalentaController::class, 'createUserForFasilitator'])->name('create-user-fasilitator')->middleware(['role:super_admin,admin']);
});

// Talenta Routes
Route::get('/talenta/login', [App\Http\Controllers\TalentaController::class, 'login'])
    ->middleware('guest')
    ->name('talenta.login');
Route::post('/talenta/login', [App\Http\Controllers\TalentaController::class, 'authenticate'])
    ->middleware(['guest', 'throttle:6,1'])
    ->name('talenta.authenticate');
Route::middleware(['auth'])->group(function () {
    Route::get('/talenta/dashboard', [App\Http\Controllers\TalentaController::class, 'dashboard'])->name('talenta.dashboard');
    Route::get('/talenta/data', [App\Http\Controllers\TalentaController::class, 'data'])->name('talenta.data');
    Route::get('/talenta/instrumen-penilaian', [App\Http\Controllers\TalentaController::class, 'instrumenPenilaian'])->name('talenta.instrumen-penilaian');

    // Instrumen Penilaian Routes - Save and Get
    Route::post('/talenta/penilaian-trainer', [App\Http\Controllers\TalentaController::class, 'simpanPenilaianTrainer'])->name('talenta.penilaian-trainer.simpan');
    Route::get('/talenta/penilaian-trainer', [App\Http\Controllers\TalentaController::class, 'getPenilaianTrainer'])->name('talenta.penilaian-trainer.get');
    Route::post('/talenta/penilaian-fasilitator', [App\Http\Controllers\TalentaController::class, 'simpanPenilaianFasilitator'])->name('talenta.penilaian-fasilitator.simpan');
    Route::get('/talenta/penilaian-fasilitator', [App\Http\Controllers\TalentaController::class, 'getPenilaianFasilitator'])->name('talenta.penilaian-fasilitator.get');
    Route::post('/talenta/penilaian-teknis', [App\Http\Controllers\TalentaController::class, 'simpanPenilaianTeknis'])->name('talenta.penilaian-teknis.simpan');
    Route::get('/talenta/penilaian-teknis', [App\Http\Controllers\TalentaController::class, 'getPenilaianTeknis'])->name('talenta.penilaian-teknis.get');
    Route::post('/talenta/penilaian-peserta', [App\Http\Controllers\TalentaController::class, 'simpanPenilaianPeserta'])->name('talenta.penilaian-peserta.simpan');
    Route::get('/talenta/penilaian-peserta', [App\Http\Controllers\TalentaController::class, 'getPenilaianPeserta'])->name('talenta.penilaian-peserta.get');

    Route::get('/talenta/tugas-level-1', [App\Http\Controllers\TalentaController::class, 'tugasLevel1'])->name('talenta.tugas-level-1');
    Route::get('/talenta/penilaian-tugas', [App\Http\Controllers\TalentaController::class, 'penilaianTugas'])->name('talenta.penilaian-tugas');
    Route::post('/talenta/penilaian-tugas/nilai', [App\Http\Controllers\TalentaController::class, 'simpanNilaiTugas'])->name('talenta.simpan-nilai-tugas');
    Route::post('/talenta/logout', [App\Http\Controllers\TalentaController::class, 'logout'])
        ->middleware('throttle:10,1')
        ->name('talenta.logout');
});
// Move POST route outside auth middleware to handle AJAX requests properly
Route::post('/talenta/tugas-level-1', [App\Http\Controllers\TalentaController::class, 'simpanTugasLevel1'])
    ->middleware(['auth', 'throttle:10,1'])
    ->name('talenta.tugas-level-1.simpan');
// Reset / delete uploaded tugas file (allow form POST or AJAX)
Route::post('/talenta/tugas-level-1/reset', [App\Http\Controllers\TalentaController::class, 'resetTugasLevel1'])
    ->middleware(['auth', 'throttle:10,1'])
    ->name('talenta.tugas-level-1.reset');

// Soal management (admin)
Route::middleware(['auth', 'role:super_admin,admin'])->group(function () {
    Route::get('/talenta/soals', [App\Http\Controllers\TalentaController::class, 'soalsIndex'])->name('talenta.soals.index');
    Route::post('/talenta/soals', [App\Http\Controllers\TalentaController::class, 'soalsStore'])->name('talenta.soals.store');
    Route::get('/talenta/soals/{soal}/edit', [App\Http\Controllers\TalentaController::class, 'soalsEdit'])->name('talenta.soals.edit');
    Route::put('/talenta/soals/{soal}', [App\Http\Controllers\TalentaController::class, 'soalsUpdate'])->name('talenta.soals.update');
    Route::delete('/talenta/soals/{soal}', [App\Http\Controllers\TalentaController::class, 'soalsDestroy'])->name('talenta.soals.destroy');
});

// MGMP Routes - Protected by auth and mgmp role
Route::middleware(['auth', 'role:super_admin,admin,pengurus,mgmp'])->prefix('mgmp')->name('mgmp.')->group(function () {
    // Landing page for MGMP (public but inside mgmp namespace)
    Route::get('/', [App\Http\Controllers\MGMPController::class, 'index'])->name('index');

    // Protected MGMP Dashboard routes (for logged in users with mgmp role)
    Route::get('/dashboard', [App\Http\Controllers\MGMPController::class, 'dashboard'])->name('dashboard');
    Route::get('/data-anggota', [App\Http\Controllers\MGMPController::class, 'dataAnggota'])->name('data-anggota');
    Route::get('/data-mgmp', [App\Http\Controllers\MGMPController::class, 'manage'])->name('data-mgmp');
    Route::get('/laporan', [App\Http\Controllers\MGMPController::class, 'laporan'])->name('laporan');
    Route::post('/laporan', [App\Http\Controllers\MGMPController::class, 'storeLaporan'])->name('laporan.store');
    Route::put('/laporan/{report}', [App\Http\Controllers\MGMPController::class, 'updateLaporan'])->name('laporan.update');
    Route::post('/laporan/{report}/cancel', [App\Http\Controllers\MGMPController::class, 'cancelLaporan'])->name('laporan.cancel');

    // CRUD routes for MGMP (store, update, destroy, import)
    Route::post('/', [App\Http\Controllers\MGMPController::class, 'store'])->name('store');
    Route::put('/{id}', [App\Http\Controllers\MGMPController::class, 'update'])->name('update');
    Route::delete('/{id}', [App\Http\Controllers\MGMPController::class, 'destroy'])->name('destroy');
    Route::post('/import', [App\Http\Controllers\MGMPController::class, 'import'])->name('import');

    // Member management routes
    Route::post('/store-member', [App\Http\Controllers\MGMPController::class, 'storeMember'])->name('store-member');
    Route::delete('/members/{member}', [App\Http\Controllers\MGMPController::class, 'destroyMember'])->name('members.destroy');

    // Academica proposals page and upload
    Route::get('/academica', [App\Http\Controllers\MGMPController::class, 'academica'])->name('academica');
    Route::post('/academica/upload', [App\Http\Controllers\MGMPController::class, 'uploadAcademica'])->name('academica.upload');
    Route::post('/academica/article-upload', [App\Http\Controllers\MGMPController::class, 'uploadAcademicaArticle'])->name('academica.article-upload');
    Route::post('/academica/reset-update', [App\Http\Controllers\MGMPController::class, 'storeAcademicaResetUpdate'])
        ->middleware(['throttle:10,1'])
        ->name('academica.reset-update.store');

    // Logout route for MGMP
    Route::post('/logout', [App\Http\Controllers\MGMPController::class, 'logout'])
        ->middleware(['throttle:10,1'])
        ->name('logout');
});

Route::middleware(['auth', 'role:super_admin,admin,pengurus,mgmp,tenaga_pendidik'])->prefix('mgmp')->name('mgmp.')->group(function () {
    Route::get('/kegiatan/{report}/presensi', [App\Http\Controllers\MGMPController::class, 'presensiKegiatan'])->name('kegiatan.presensi');
    Route::post('/kegiatan/{report}/presensi', [App\Http\Controllers\MGMPController::class, 'storePresensiKegiatan'])->name('kegiatan.presensi.store');
});

// Public MGMP landing page (no auth required)
Route::get('/mgmp', [App\Http\Controllers\MGMPController::class, 'index'])->name('mgmp.public');

// fallback, jangan ganggu dashboard & lainnya
Route::fallback([App\Http\Controllers\HomeController::class, 'index'])->name('index');
// App Settings Routes - Super Admin Only
Route::middleware(['auth', 'role:super_admin'])->group(function () {
    Route::get('/app-settings', [App\Http\Controllers\AppSettingsController::class, 'index'])->name('app-settings.index');
    Route::put('/app-settings', [App\Http\Controllers\AppSettingsController::class, 'update'])->name('app-settings.update');
    Route::post('/app-settings/update-version', [App\Http\Controllers\AppSettingsController::class, 'updateVersion'])->name('app-settings.update-version');
    Route::post('/app-settings/check-updates', [App\Http\Controllers\AppSettingsController::class, 'checkForUpdates'])
        ->middleware('throttle:5,1')
        ->name('app-settings.check-updates');
    Route::post('/app-settings/turn-off-debug', [App\Http\Controllers\AppSettingsController::class, 'turnOffDebug'])->name('app-settings.turn-off-debug');
});

// HALAMAN UMUM
Route::prefix('ppdb')->group(function () {
    Route::get('/', [PPDBController::class, 'index'])->name('ppdb.index');
    // Place explicit routes BEFORE the parameterized /{slug} route so they are matched correctly
    Route::get('/cek-status', [PendaftarController::class, 'cekStatus'])
        ->middleware('guest')
        ->name('ppdb.cek-status');
    Route::post('/cek-status', [PendaftarController::class, 'cekStatus'])
        ->middleware(['guest', 'throttle:6,1'])
        ->name('ppdb.cek-status.post');
    Route::post('/verify-otp/{pendaftarId}', [PendaftarController::class, 'verifyOTP'])
        ->middleware(['guest', 'throttle:6,1'])
        ->whereNumber('pendaftarId')
        ->name('ppdb.verify-otp');
    Route::put('/update-data/{pendaftar}', [PendaftarController::class, 'updateData'])
        ->middleware(['guest', 'throttle:6,1'])
        ->whereNumber('pendaftar')
        ->name('ppdb.update-data');
    Route::get('/{slug}', [PPDBController::class, 'showSekolah'])->name('ppdb.sekolah');
    Route::get('/{slug}/daftar', [PendaftarController::class, 'create'])
        ->middleware('guest')
        ->name('ppdb.daftar');
    Route::post('/{slug}/daftar', [PendaftarController::class, 'store'])
        ->middleware(['guest', 'throttle:6,1'])
        ->name('ppdb.store');
    Route::get('/check-nisn/{nisn}', [PendaftarController::class, 'checkNISN'])->name('ppdb.check-nisn');
});

// ADMIN SEKOLAH
Route::middleware(['auth', 'role:admin'])->prefix('ppdb/sekolah')->group(function () {
    Route::get('/dashboard', [AdminSekolahController::class, 'index'])->name('ppdb.sekolah.dashboard');
    Route::get('/pendaftar', [AdminSekolahController::class, 'pendaftar'])->name('ppdb.sekolah.pendaftar');
    Route::get('/verifikasi', [AdminSekolahController::class, 'verifikasi'])->name('ppdb.sekolah.verifikasi');
    Route::get('/seleksi', [AdminSekolahController::class, 'seleksi'])->name('ppdb.sekolah.seleksi');
    Route::get('/export', [AdminSekolahController::class, 'export'])->name('ppdb.sekolah.export');
});

// ADMIN LP. MA'ARIF
Route::middleware(['auth', 'role:super_admin,admin,pengurus'])->prefix('ppdb/lp')->group(function () {
    Route::get('/dashboard', [AdminLPController::class, 'index'])->name('ppdb.lp.dashboard');
    Route::get('/edit/{id}', [AdminLPController::class, 'edit'])->name('ppdb.lp.edit');
    Route::put('/update/{id}', [AdminLPController::class, 'update'])->name('ppdb.lp.update');
    Route::get('/ppdb-settings/{id}', [AdminLPController::class, 'ppdbSettings'])->name('ppdb.lp.ppdb-settings');
    Route::put('/ppdb-settings/{id}', [AdminLPController::class, 'updatePPDBSettings'])->name('ppdb.lp.update-ppdb-settings');
    Route::post('/jalur/{id}', [AdminLPController::class, 'storeJalur'])->name('ppdb.lp.store-jalur');
    Route::put('/jalur/{jalurId}', [AdminLPController::class, 'updateJalur'])->name('ppdb.lp.update-jalur');
    Route::delete('/jalur/{jalurId}', [AdminLPController::class, 'deleteJalur'])->name('ppdb.lp.delete-jalur');
    Route::get('/pendaftar/{slug}', [AdminLPController::class, 'pendaftar'])->name('ppdb.lp.pendaftar');
    Route::get('/pendaftar/{madrasahId}/check', [AdminLPController::class, 'checkPendaftar'])->name('ppdb.lp.check-pendaftar');
    Route::get('/pendaftar/{madrasahId}/export', [AdminLPController::class, 'export'])->name('ppdb.lp.export');
    Route::get('/pendaftar-detail/{id}', [AdminLPController::class, 'showPendaftarDetail'])->name('ppdb.lp.pendaftar-detail');
    Route::post('/pendaftar/{id}/update-status', [AdminLPController::class, 'updateStatus'])->name('ppdb.lp.update-status');
});

// PPDB Admin routes for pendaftar management
Route::middleware(['auth', 'role:super_admin'])->prefix('ppdb/admin')->group(function () {
    Route::get('/detail/{pendaftar}', [AdminLPController::class, 'detail'])->name('ppdb.admin.detail');
    Route::post('/upload-berkas', [AdminLPController::class, 'uploadBerkas'])->name('ppdb.admin.upload-berkas');
});

// PPDB SETTINGS
Route::middleware(['auth', 'role:super_admin'])->prefix('ppdb/settings')->group(function () {
    Route::get('/', [App\Http\Controllers\PPDB\PPDBController::class, 'settingsIndex'])->name('ppdb.settings.index');
    Route::get('/edit/{id}', [App\Http\Controllers\PPDB\PPDBController::class, 'settingsEdit'])->name('ppdb.settings.edit');
    Route::put('/update/{id}', [App\Http\Controllers\PPDB\PPDBController::class, 'settingsUpdate'])->name('ppdb.settings.update');
});

// DEBUG ROUTES - REMOVE IN PRODUCTION
if (env('APP_DEBUG') === true) {
    Route::get('/debug/ppdb-status', function () {
        $madrasahs = \App\Models\Madrasah::select('id', 'name', 'ppdb_status')
            ->with(['ppdbSettings' => function ($q) {
                $q->where('tahun', now()->year)->select('id', 'sekolah_id', 'slug', 'tahun', 'status');
            }])
            ->limit(10)
            ->get();

        return response()->json([
            'total' => count($madrasahs),
            'data' => $madrasahs->map(function ($m) {
                return [
                    'id' => $m->id,
                    'name' => $m->name,
                    'ppdb_status_db' => $m->ppdb_status,
                    'ppdb_setting_exists' => $m->ppdbSettings->count() > 0,
                    'ppdb_setting_slug' => $m->ppdbSettings->first()?->slug,
                    'is_buka' => $m->ppdb_status === 'buka',
                ];
            })->toArray(),
        ], 200);
    })->name('debug.ppdb-status');
}

// Midtrans Webhook Callback - TANPA AUTH & CSRF
Route::post('/midtrans/callback', [App\Http\Controllers\PembayaranController::class, 'midtransCallback'])
    ->middleware(['midtrans.callback', 'throttle:30,1'])
    ->name('midtrans.callback');
Route::post('/spp-siswa/bni-va/callback', [App\Http\Controllers\SppSiswaPaymentController::class, 'callback'])
    ->middleware(['bni-va.callback', 'throttle:30,1'])
    ->name('spp-siswa.bni-va.callback');

// Pending Registration Routes - Super Admin Only
Route::middleware(['auth', 'role:super_admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/pending-registrations', [App\Http\Controllers\Admin\PendingRegistrationController::class, 'index'])->name('pending-registrations.index');
    Route::post('/pending-registrations/{id}/approve', [App\Http\Controllers\Admin\PendingRegistrationController::class, 'approve'])->name('pending-registrations.approve');
    Route::post('/pending-registrations/{id}/reject', [App\Http\Controllers\Admin\PendingRegistrationController::class, 'reject'])->name('pending-registrations.reject');

    // Laporan Akhir Tahun Admin Routes
    Route::get('/laporan-akhir-tahun', [App\Http\Controllers\Admin\LaporanAkhirTahunAdminController::class, 'index'])->name('laporan-akhir-tahun.index');
    Route::get('/laporan-akhir-tahun/pdf/{id}', [App\Http\Controllers\Admin\LaporanAkhirTahunAdminController::class, 'pdf'])->name('laporan-akhir-tahun.pdf');
});

require __DIR__.'/bpppmnu.php';
require __DIR__.'/smart-event.php';
