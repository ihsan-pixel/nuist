<?php

namespace App\Http\Controllers;

use App\Exports\SppSiswaBillTemplateExport;
use App\Imports\SppSiswaBillImport;
use App\Models\Madrasah;
use App\Models\Siswa;
use App\Models\SppSiswaBill;
use App\Models\SppSiswaSetting;
use App\Models\SppSiswaTransaction;
use App\Models\SppSiswaVirtualAccount;
use App\Services\BniVaCsvService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SppSiswaController extends Controller
{
    public function dashboard(Request $request)
    {
        $scope = $this->resolveScope($request);
        $selectedMadrasahId = $scope['selectedMadrasahId'];
        $userRole = $this->normalizedRole();

        $stats = $this->buildStats($selectedMadrasahId);
        $monitoring = $this->buildMonitoring($selectedMadrasahId, $stats);
        $activeSetting = $this->settingQuery($selectedMadrasahId)
            ->with('madrasah')
            ->where('is_active', true)
            ->latest('updated_at')
            ->first();
        $selectedMadrasah = $selectedMadrasahId
            ? Madrasah::query()->find($selectedMadrasahId)
            : null;

        $recentBills = $this->billQuery($selectedMadrasahId)
            ->with(['siswa', 'madrasah'])
            ->latest()
            ->take(8)
            ->get();

        $recentTransactions = $this->transactionQuery($selectedMadrasahId)
            ->with(['bill', 'siswa', 'madrasah'])
            ->latest('tanggal_bayar')
            ->take(8)
            ->get();

        $attentionBills = $this->billQuery($selectedMadrasahId)
            ->with(['siswa', 'madrasah'])
            ->whereIn('status', ['belum_lunas', 'sebagian'])
            ->orderBy('jatuh_tempo')
            ->take(8)
            ->get();

        return view('spp-siswa.dashboard', [
            'madrasahOptions' => $scope['madrasahOptions'],
            'selectedMadrasahId' => $selectedMadrasahId,
            'selectedMadrasah' => $selectedMadrasah,
            'stats' => $stats,
            'monitoring' => $monitoring,
            'activeSetting' => $activeSetting,
            'recentBills' => $recentBills,
            'recentTransactions' => $recentTransactions,
            'attentionBills' => $attentionBills,
            'userRole' => $userRole,
        ]);
    }

    public function tagihan(Request $request)
    {
        $scope = $this->resolveScope($request);
        $selectedMadrasahId = $scope['selectedMadrasahId'];
        $studentBaseQuery = $this->studentQuery($selectedMadrasahId);
        $user = auth()->user();

        $bills = $this->billQuery($selectedMadrasahId)
            ->with(['siswa', 'madrasah', 'setting', 'transactions' => fn ($query) => $query->latest('id')])
            ->when($request->filled('kelas'), function ($query) use ($request) {
                $query->whereHas('siswa', fn ($siswa) => $siswa->where('kelas', 'like', '%' . trim((string) $request->kelas) . '%'));
            })
            ->when($request->filled('jurusan'), function ($query) use ($request) {
                $query->whereHas('siswa', fn ($siswa) => $siswa->where('jurusan', 'like', '%' . trim((string) $request->jurusan) . '%'));
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->when($request->filled('jenis_tagihan'), fn ($query) => $query->where('jenis_tagihan', trim((string) $request->jenis_tagihan)))
            ->when($request->filled('q'), function ($query) use ($request) {
                $keyword = trim((string) $request->q);
                $query->where(function ($builder) use ($keyword) {
                    $builder->where('nomor_tagihan', 'like', '%' . $keyword . '%')
                        ->orWhere('jenis_tagihan', 'like', '%' . $keyword . '%')
                        ->orWhere('periode', 'like', '%' . $keyword . '%')
                        ->orWhereHas('siswa', function ($siswa) use ($keyword) {
                            $siswa->where('nama_lengkap', 'like', '%' . $keyword . '%')
                                ->orWhere('nis', 'like', '%' . $keyword . '%');
                        });
                });
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $students = (clone $studentBaseQuery)->orderBy('nama_lengkap')->get();
        $settings = $this->settingQuery($selectedMadrasahId)
            ->where('is_active', true)
            ->when($this->isAdminSppRole($user->role), fn ($query) => $query->where('payment_provider', 'bni_va'))
            ->orderByDesc('tahun_ajaran')
            ->get();
        $jurusanOptions = (clone $studentBaseQuery)
            ->select('jurusan')
            ->whereNotNull('jurusan')
            ->distinct()
            ->orderBy('jurusan')
            ->pluck('jurusan');
        $kelasOptions = (clone $studentBaseQuery)
            ->select('kelas')
            ->whereNotNull('kelas')
            ->distinct()
            ->orderBy('kelas')
            ->pluck('kelas');
        $jenisTagihanOptions = $this->billQuery($selectedMadrasahId)
            ->select('jenis_tagihan')
            ->whereNotNull('jenis_tagihan')
            ->distinct()
            ->orderBy('jenis_tagihan')
            ->pluck('jenis_tagihan');

        $hasActiveBniVaSetting = $this->hasActiveBniVaSettingForMadrasah($selectedMadrasahId);
        $studentVirtualAccounts = SppSiswaVirtualAccount::query()
            ->when($selectedMadrasahId, fn ($query) => $query->where('madrasah_id', $selectedMadrasahId))
            ->latest('expired_at')
            ->get()
            ->unique('siswa_id')
            ->keyBy('siswa_id');

        return view('spp-siswa.tagihan', [
            'madrasahOptions' => $scope['madrasahOptions'],
            'selectedMadrasahId' => $selectedMadrasahId,
            'bills' => $bills,
            'students' => $students,
            'settings' => $settings,
            'jurusanOptions' => $jurusanOptions,
            'kelasOptions' => $kelasOptions,
            'jenisTagihanOptions' => $jenisTagihanOptions,
            'userRole' => $this->normalizedRole($user->role),
            'hasActiveBniVaSetting' => $hasActiveBniVaSetting,
            'studentVirtualAccounts' => $studentVirtualAccounts,
        ]);
    }

    public function exportBniVa(Request $request, BniVaCsvService $service): StreamedResponse|RedirectResponse
    {
        $validated = $request->validate([
            'madrasah_id' => $this->madrasahRules(),
            'setting_id' => ['required', 'integer', Rule::exists('spp_siswa_settings', 'id')],
            'jurusan' => ['nullable', 'string', 'max:100'],
            'kelas' => ['nullable', 'string', 'max:50'],
            'va_prefix' => ['required', 'digits:8'],
            'expired_date' => ['required', 'date'],
            'expired_time' => ['required', 'date_format:H:i'],
        ]);

        $madrasahId = (int) $validated['madrasah_id'];
        $this->ensureMadrasahAccess($madrasahId);
        $setting = SppSiswaSetting::query()
            ->whereKey($validated['setting_id'])
            ->where('madrasah_id', $madrasahId)
            ->where('payment_provider', 'bni_va')
            ->where('is_active', true)
            ->firstOrFail();
        $madrasah = Madrasah::query()->findOrFail($madrasahId);
        $students = $this->studentQuery($madrasahId)
            ->where('is_active', true)
            ->when(filled($validated['jurusan'] ?? null), fn ($query) => $query->where('jurusan', trim($validated['jurusan'])))
            ->when(filled($validated['kelas'] ?? null), fn ($query) => $query->where('kelas', trim($validated['kelas'])))
            ->orderBy('nama_lengkap')
            ->get();

        if ($students->isEmpty()) {
            return back()->withErrors(['students' => 'Tidak ada siswa aktif yang cocok dengan filter ekspor BNI.'])->withInput();
        }

        $expiredAt = Carbon::parse($validated['expired_date'] . ' ' . $validated['expired_time'], config('app.timezone'));
        if ($expiredAt->isPast()) {
            return back()->withErrors(['expired_date' => 'Masa berlaku VA harus berada di masa mendatang.'])->withInput();
        }

        $accounts = $service->generate($madrasah, $setting, $students, $expiredAt, $validated['va_prefix'], auth()->id());
        preg_match_all('/\d{4}/', $setting->tahun_ajaran, $yearMatches);
        $years = $yearMatches[0] ?? [];
        $academicCode = count($years) === 2 ? 'TA' . substr($years[0], -2) . substr($years[1], -2) : preg_replace('/\D+/', '', $setting->tahun_ajaran);
        $filename = sprintf('bni-upload-ready-%s-%s.csv', $madrasah->scod ?: $madrasah->id, $academicCode);

        return response()->streamDownload(function () use ($accounts, $service) {
            $stream = fopen('php://output', 'wb');
            fputcsv($stream, BniVaCsvService::HEADERS);
            foreach ($accounts as $account) {
                fputcsv($stream, $service->csvRow($account));
            }
            fclose($stream);
            SppSiswaVirtualAccount::query()->whereKey($accounts->pluck('id'))->update([
                'status' => 'exported',
                'exported_at' => now(),
            ]);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function importBniVa(Request $request, BniVaCsvService $service): RedirectResponse
    {
        $validated = $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:5120']]);
        $summary = $service->importExisting($validated['file'], auth()->id());
        $message = "Import selesai: {$summary['imported']} VA baru, {$summary['updated']} VA diperbarui.";
        if ($summary['failed'] !== []) {
            $message .= ' Gagal '.count($summary['failed']).' baris. '.implode(' | ', array_slice($summary['failed'], 0, 5));
        }
        return back()->with($summary['failed'] === [] ? 'success' : 'warning', $message);
    }

    public function storeTagihan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'madrasah_id' => $this->madrasahRules(),
            'siswa_id' => ['required', 'integer', Rule::exists('siswa', 'id')],
            'setting_id' => ['nullable', 'integer', Rule::exists('spp_siswa_settings', 'id')],
            'periode' => ['required', 'date_format:Y-m'],
            'jatuh_tempo' => ['nullable', 'date'],
            'nominal' => ['required', 'numeric', 'min:0'],
            'catatan' => ['nullable', 'string'],
        ]);

        $this->ensureMadrasahAccess((int) $validated['madrasah_id']);
        $this->ensureTagihanCreationAllowed((int) $validated['madrasah_id'], $validated['setting_id'] ?? null);

        $siswa = Siswa::query()
            ->whereKey($validated['siswa_id'])
            ->where('madrasah_id', $validated['madrasah_id'])
            ->firstOrFail();

        $setting = null;
        if (!empty($validated['setting_id'])) {
            $setting = SppSiswaSetting::query()
                ->whereKey($validated['setting_id'])
                ->where('madrasah_id', $validated['madrasah_id'])
                ->firstOrFail();
        }

        $periodeDate = Carbon::createFromFormat('Y-m', $validated['periode'])->startOfMonth();
        $nominal = (float) $validated['nominal'];
        $jenisTagihan = $this->fixedBillType();
        $jatuhTempo = !empty($validated['jatuh_tempo'])
            ? Carbon::parse($validated['jatuh_tempo'])->toDateString()
            : $this->resolveMonthEndDueDate($periodeDate);

        SppSiswaBill::create([
            'siswa_id' => $siswa->id,
            'madrasah_id' => $siswa->madrasah_id,
            'setting_id' => $setting?->id,
            'jenis_tagihan' => $jenisTagihan,
            'nomor_tagihan' => $this->generateBillNumber($siswa, $periodeDate, $jenisTagihan),
            'periode' => $periodeDate->format('Y-m'),
            'jatuh_tempo' => $jatuhTempo,
            'nominal' => $nominal,
            'total_tagihan' => $nominal,
            'status' => 'belum_lunas',
            'catatan' => $validated['catatan'] ?? null,
        ]);

        return back()->with('success', 'Tagihan siswa berhasil dibuat.');
    }

    public function storeBulkTagihan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'madrasah_id' => $this->madrasahRules(),
            'setting_id' => ['nullable', 'integer', Rule::exists('spp_siswa_settings', 'id')],
            'jurusan' => ['nullable', 'string', 'max:100'],
            'kelas' => ['nullable', 'string', 'max:50'],
            'periode' => ['required', 'date_format:Y-m'],
            'jatuh_tempo' => ['nullable', 'date'],
            'nominal' => ['required', 'numeric', 'min:0'],
            'catatan' => ['nullable', 'string'],
        ]);

        $this->ensureMadrasahAccess((int) $validated['madrasah_id']);
        $this->ensureTagihanCreationAllowed((int) $validated['madrasah_id'], $validated['setting_id'] ?? null);

        $setting = null;
        if (!empty($validated['setting_id'])) {
            $setting = SppSiswaSetting::query()
                ->whereKey($validated['setting_id'])
                ->where('madrasah_id', $validated['madrasah_id'])
                ->firstOrFail();
        }

        $periodeDate = Carbon::createFromFormat('Y-m', $validated['periode'])->startOfMonth();
        $jatuhTempo = !empty($validated['jatuh_tempo'])
            ? Carbon::parse($validated['jatuh_tempo'])->toDateString()
            : $this->resolveMonthEndDueDate($periodeDate);
        $nominal = (float) $validated['nominal'];
        $jenisTagihan = $this->fixedBillType();

        $students = $this->studentQuery((int) $validated['madrasah_id'])
            ->when(!empty($validated['jurusan']), fn ($query) => $query->where('jurusan', trim((string) $validated['jurusan'])))
            ->when(!empty($validated['kelas']), fn ($query) => $query->where('kelas', trim((string) $validated['kelas'])))
            ->orderBy('nama_lengkap')
            ->get();

        if ($students->isEmpty()) {
            return back()->withErrors([
                'jurusan' => 'Tidak ada siswa yang cocok dengan filter madrasah, jurusan, dan kelas tersebut.',
            ])->withInput();
        }

        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($students, $validated, $setting, $periodeDate, $jatuhTempo, $nominal, $jenisTagihan, &$created, &$skipped) {
            foreach ($students as $siswa) {
                $exists = SppSiswaBill::query()
                    ->where('siswa_id', $siswa->id)
                    ->where('periode', $periodeDate->format('Y-m'))
                    ->where('jenis_tagihan', $jenisTagihan)
                    ->exists();

                if ($exists) {
                    $skipped++;
                    continue;
                }

                SppSiswaBill::create([
                    'siswa_id' => $siswa->id,
                    'madrasah_id' => $siswa->madrasah_id,
                    'setting_id' => $setting?->id,
                    'jenis_tagihan' => $jenisTagihan,
                    'nomor_tagihan' => $this->generateBillNumber($siswa, $periodeDate, $jenisTagihan),
                    'periode' => $periodeDate->format('Y-m'),
                    'jatuh_tempo' => $jatuhTempo,
                    'nominal' => $nominal,
                    'total_tagihan' => $nominal,
                    'status' => 'belum_lunas',
                    'catatan' => $validated['catatan'] ?? null,
                ]);

                $created++;
            }
        });

        return back()->with(
            'success',
            "Tagihan massal {$jenisTagihan} selesai. {$created} tagihan dibuat, {$skipped} dilewati karena siswa, periode, dan jenis tagihan yang sama sudah ada."
        );
    }

    public function importTagihan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'madrasah_id' => $this->madrasahRules(),
            'setting_id' => ['nullable', 'integer', Rule::exists('spp_siswa_settings', 'id')],
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv'],
        ]);

        $this->ensureMadrasahAccess((int) $validated['madrasah_id']);
        $this->ensureTagihanCreationAllowed((int) $validated['madrasah_id'], $validated['setting_id'] ?? null);

        $madrasah = Madrasah::query()->findOrFail($validated['madrasah_id']);
        $setting = null;

        if (!empty($validated['setting_id'])) {
            $setting = SppSiswaSetting::query()
                ->whereKey($validated['setting_id'])
                ->where('madrasah_id', $validated['madrasah_id'])
                ->firstOrFail();
        }

        $import = new SppSiswaBillImport($madrasah, $setting);

        try {
            Excel::import($import, $request->file('file'));
        } catch (\Throwable $throwable) {
            return back()->withErrors([
                'file' => $throwable->getMessage(),
            ])->withInput();
        }

        return back()->with(
            'success',
            "Import tagihan SPP selesai. {$import->created} tagihan dibuat, {$import->skipped} dilewati karena siswa dan periode yang sama sudah ada."
        );
    }

    public function templateTagihan(Request $request)
    {
        $madrasah = null;

        if ($request->filled('madrasah_id')) {
            $this->ensureMadrasahAccess((int) $request->madrasah_id);
            $madrasah = Madrasah::query()->findOrFail($request->integer('madrasah_id'));
        }

        return Excel::download(new SppSiswaBillTemplateExport($madrasah), 'template-import-tagihan-siswa.xlsx');
    }

    public function destroyTagihan(SppSiswaBill $bill): RedirectResponse
    {
        $this->ensureMadrasahAccess((int) $bill->madrasah_id);

        if ($bill->transactions()->exists()) {
            return back()->withErrors([
                'tagihan' => 'Tagihan yang sudah memiliki transaksi pembayaran tidak dapat dihapus.',
            ]);
        }

        $bill->delete();

        return back()->with('success', 'Tagihan siswa berhasil dihapus.');
    }

    public function transaksi(Request $request)
    {
        $scope = $this->resolveScope($request);
        $selectedMadrasahId = $scope['selectedMadrasahId'];

        $transactions = $this->transactionQuery($selectedMadrasahId)
            ->with(['bill', 'siswa', 'madrasah', 'creator'])
            ->when($request->filled('status_verifikasi'), fn ($query) => $query->where('status_verifikasi', $request->status_verifikasi))
            ->when($request->filled('q'), function ($query) use ($request) {
                $keyword = trim((string) $request->q);
                $query->where(function ($builder) use ($keyword) {
                    $builder->where('nomor_transaksi', 'like', '%' . $keyword . '%')
                        ->orWhereHas('siswa', function ($siswa) use ($keyword) {
                            $siswa->where('nama_lengkap', 'like', '%' . $keyword . '%')
                                ->orWhere('nis', 'like', '%' . $keyword . '%');
                        })
                        ->orWhereHas('bill', fn ($bill) => $bill
                            ->where('nomor_tagihan', 'like', '%' . $keyword . '%')
                            ->orWhere('jenis_tagihan', 'like', '%' . $keyword . '%'));
                });
            })
            ->latest('tanggal_bayar')
            ->paginate(12)
            ->withQueryString();

        $bills = $this->billQuery($selectedMadrasahId)
            ->with('siswa')
            ->orderByDesc('jatuh_tempo')
            ->get();

        return view('spp-siswa.transaksi', [
            'madrasahOptions' => $scope['madrasahOptions'],
            'selectedMadrasahId' => $selectedMadrasahId,
            'transactions' => $transactions,
            'bills' => $bills,
            'userRole' => $this->normalizedRole(),
        ]);
    }

    public function storeTransaksi(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'bill_id' => ['required', 'integer', Rule::exists('spp_siswa_bills', 'id')],
            'tanggal_bayar' => ['required', 'date'],
            'nominal_bayar' => ['required', 'numeric', 'min:0'],
            'metode_pembayaran' => ['required', 'string', 'max:100'],
            'keterangan' => ['nullable', 'string'],
        ]);

        $bill = SppSiswaBill::query()->with('siswa')->findOrFail($validated['bill_id']);
        $this->ensureMadrasahAccess((int) $bill->madrasah_id);

        DB::transaction(function () use ($validated, $bill) {
            SppSiswaTransaction::create([
                'bill_id' => $bill->id,
                'siswa_id' => $bill->siswa_id,
                'madrasah_id' => $bill->madrasah_id,
                'nomor_transaksi' => $this->generateTransactionNumber($bill),
                'tanggal_bayar' => $validated['tanggal_bayar'],
                'nominal_bayar' => $validated['nominal_bayar'],
                'metode_pembayaran' => $validated['metode_pembayaran'],
                'status_verifikasi' => 'diverifikasi',
                'keterangan' => $validated['keterangan'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $verifiedPaid = SppSiswaTransaction::query()
                ->where('bill_id', $bill->id)
                ->where('status_verifikasi', 'diverifikasi')
                ->sum('nominal_bayar');

            $status = 'belum_lunas';
            if ($verifiedPaid >= $bill->total_tagihan) {
                $status = 'lunas';
            } elseif ($verifiedPaid > 0) {
                $status = 'sebagian';
            }

            $bill->update(['status' => $status]);
        });

        return back()->with('success', 'Transaksi SPP siswa berhasil disimpan.');
    }

    public function laporan(Request $request)
    {
        $scope = $this->resolveScope($request);
        $selectedMadrasahId = $scope['selectedMadrasahId'];
        $studentQuery = $this->studentQuery($selectedMadrasahId);
        $billQuery = $this->billQuery($selectedMadrasahId);
        $transactionQuery = $this->transactionQuery($selectedMadrasahId);

        $reportRows = (clone $studentQuery)
            ->withCount([
                'sppBills as total_tagihan',
                'sppBills as tagihan_lunas' => fn ($query) => $query->where('status', 'lunas'),
                'sppBills as tagihan_belum_lunas' => fn ($query) => $query->whereIn('status', ['belum_lunas', 'sebagian']),
            ])
            ->withSum('sppBills as total_nominal_tagihan', 'total_tagihan')
            ->withSum(['sppTransactions as total_nominal_terbayar' => fn ($query) => $query->where('status_verifikasi', 'diverifikasi')], 'nominal_bayar')
            ->orderBy('nama_lengkap')
            ->paginate(15)
            ->withQueryString();

        $classSummary = $this->studentQuery($selectedMadrasahId)
            ->select('kelas', DB::raw('COUNT(*) as jumlah_siswa'))
            ->groupBy('kelas')
            ->orderBy('kelas')
            ->get();

        return view('spp-siswa.laporan', [
            'madrasahOptions' => $scope['madrasahOptions'],
            'selectedMadrasahId' => $selectedMadrasahId,
            'reportRows' => $reportRows,
            'classSummary' => $classSummary,
            'reportSummary' => [
                'total_siswa' => (clone $studentQuery)->count(),
                'total_kelas' => (clone $studentQuery)->distinct()->count('kelas'),
                'total_tagihan' => (clone $billQuery)->count(),
                'nominal_tagihan' => (clone $billQuery)->sum('total_tagihan'),
                'nominal_terbayar' => (clone $transactionQuery)->where('status_verifikasi', 'diverifikasi')->sum('nominal_bayar'),
            ],
            'userRole' => $this->normalizedRole(),
        ]);
    }

    public function pengaturan(Request $request)
    {
        $scope = $this->resolveScope($request);
        $selectedMadrasahId = $scope['selectedMadrasahId'];

        $settings = $this->settingQuery($selectedMadrasahId)
            ->with('madrasah')
            ->orderByDesc('tahun_ajaran')
            ->paginate(10)
            ->withQueryString();

        return view('spp-siswa.pengaturan', [
            'madrasahOptions' => $scope['madrasahOptions'],
            'selectedMadrasahId' => $selectedMadrasahId,
            'settings' => $settings,
            'userRole' => $this->normalizedRole(),
        ]);
    }

    public function storePengaturan(Request $request): RedirectResponse
    {
        $validated = $this->validatePengaturan($request);

        $this->ensureMadrasahAccess((int) $validated['madrasah_id']);

        SppSiswaSetting::updateOrCreate(
            [
                'madrasah_id' => $validated['madrasah_id'],
                'tahun_ajaran' => $validated['tahun_ajaran'],
            ],
            [
                'payment_provider' => $validated['payment_provider'],
                'is_active' => $request->boolean('is_active', true),
                'catatan' => $validated['catatan'] ?? null,
            ]
        );

        return back()->with('success', 'Pengaturan SPP siswa berhasil disimpan.');
    }

    public function updatePengaturan(Request $request, SppSiswaSetting $setting): RedirectResponse
    {
        $validated = $this->validatePengaturan($request);

        $this->ensureMadrasahAccess((int) $setting->madrasah_id);

        if ((int) $validated['madrasah_id'] !== (int) $setting->madrasah_id) {
            throw ValidationException::withMessages([
                'madrasah_id' => 'Madrasah pengaturan tidak boleh diubah.',
            ]);
        }

        $setting->update([
            'tahun_ajaran' => $validated['tahun_ajaran'],
            'payment_provider' => $validated['payment_provider'],
            'is_active' => $request->boolean('is_active', false),
            'catatan' => $validated['catatan'] ?? null,
        ]);

        return back()->with('success', 'Pengaturan SPP siswa berhasil diperbarui.');
    }

    private function resolveScope(Request $request): array
    {
        $user = auth()->user();
        $isAdminSppRole = $this->isAdminSppRole($user->role);
        $madrasahOptions = $isAdminSppRole
            ? Madrasah::query()->whereKey($user->madrasah_id)->orderBy('name')->get()
            : Madrasah::query()->orderBy('name')->get();

        $selectedMadrasahId = $isAdminSppRole
            ? (int) $user->madrasah_id
            : $request->integer('madrasah_id');

        return [
            'madrasahOptions' => $madrasahOptions,
            'selectedMadrasahId' => $selectedMadrasahId,
        ];
    }

    private function buildStats(?int $madrasahId): array
    {
        $studentQuery = $this->studentQuery($madrasahId);
        $billQuery = $this->billQuery($madrasahId);
        $transactionQuery = $this->transactionQuery($madrasahId);

        return [
            'total_siswa' => (clone $studentQuery)->count(),
            'total_tagihan' => (clone $billQuery)->count(),
            'tagihan_lunas' => (clone $billQuery)->where('status', 'lunas')->count(),
            'tagihan_belum_lunas' => (clone $billQuery)->whereIn('status', ['belum_lunas', 'sebagian'])->count(),
            'total_transaksi' => (clone $transactionQuery)->count(),
            'nominal_tagihan' => (clone $billQuery)->sum('total_tagihan'),
            'nominal_terbayar' => (clone $transactionQuery)->where('status_verifikasi', 'diverifikasi')->sum('nominal_bayar'),
            'pengaturan_aktif' => $this->settingQuery($madrasahId)->where('is_active', true)->count(),
        ];
    }

    private function buildMonitoring(?int $madrasahId, array $stats): array
    {
        $today = now();
        $monthStart = $today->copy()->startOfMonth();
        $monthEnd = $today->copy()->endOfMonth();
        $billQuery = $this->billQuery($madrasahId);
        $transactionQuery = $this->transactionQuery($madrasahId);
        $studentsWithBills = (clone $billQuery)->distinct()->count('siswa_id');
        $outstandingAmount = max(0, (float) $stats['nominal_tagihan'] - (float) $stats['nominal_terbayar']);

        return [
            'created_today' => (clone $billQuery)->whereDate('created_at', $today)->count(),
            'created_this_month' => (clone $billQuery)->whereBetween('created_at', [$monthStart, $monthEnd])->count(),
            'overdue_count' => (clone $billQuery)
                ->whereIn('status', ['belum_lunas', 'sebagian'])
                ->whereDate('jatuh_tempo', '<', $today)
                ->count(),
            'pending_verification' => (clone $transactionQuery)->where('status_verifikasi', 'menunggu')->count(),
            'students_with_bills' => $studentsWithBills,
            'coverage_ratio' => $stats['total_siswa'] > 0
                ? round(($studentsWithBills / $stats['total_siswa']) * 100, 1)
                : 0,
            'paid_ratio' => (float) $stats['nominal_tagihan'] > 0
                ? round(((float) $stats['nominal_terbayar'] / (float) $stats['nominal_tagihan']) * 100, 1)
                : 0,
            'outstanding_amount' => $outstandingAmount,
        ];
    }

    private function studentQuery(?int $madrasahId)
    {
        return Siswa::query()->when($madrasahId, fn ($query) => $query->where('madrasah_id', $madrasahId));
    }

    private function billQuery(?int $madrasahId)
    {
        return SppSiswaBill::query()->when($madrasahId, fn ($query) => $query->where('madrasah_id', $madrasahId));
    }

    private function transactionQuery(?int $madrasahId)
    {
        return SppSiswaTransaction::query()->when($madrasahId, fn ($query) => $query->where('madrasah_id', $madrasahId));
    }

    private function settingQuery(?int $madrasahId)
    {
        return SppSiswaSetting::query()->when($madrasahId, fn ($query) => $query->where('madrasah_id', $madrasahId));
    }

    private function madrasahRules(): array
    {
        $user = auth()->user();

        return [
            'required',
            'integer',
            $this->isAdminSppRole($user->role)
                ? Rule::in([$user->madrasah_id])
                : Rule::exists('madrasahs', 'id'),
        ];
    }

    private function ensureMadrasahAccess(int $madrasahId): void
    {
        $user = auth()->user();

        abort_if($this->isAdminSppRole($user->role) && (int) $user->madrasah_id !== $madrasahId, 403);
    }

    private function ensureTagihanCreationAllowed(int $madrasahId, ?int $settingId): void
    {
        $user = auth()->user();

        if (!$this->isAdminSppRole($user->role)) {
            return;
        }

        if (!$this->hasActiveBniVaSettingForMadrasah($madrasahId)) {
            throw ValidationException::withMessages([
                'setting_id' => 'Admin SPP hanya bisa membuat tagihan setelah tersedia pengaturan aktif dengan provider BNI Virtual Account.',
            ]);
        }

        if (!$settingId) {
            throw ValidationException::withMessages([
                'setting_id' => 'Admin SPP wajib memilih pengaturan aktif BNI Virtual Account saat membuat tagihan.',
            ]);
        }

        $validSetting = SppSiswaSetting::query()
            ->whereKey($settingId)
            ->where('madrasah_id', $madrasahId)
            ->where('is_active', true)
            ->where('payment_provider', 'bni_va')
            ->exists();

        if (!$validSetting) {
            throw ValidationException::withMessages([
                'setting_id' => 'Pengaturan yang dipilih untuk Admin SPP harus menggunakan provider BNI Virtual Account.',
            ]);
        }
    }

    private function validatePengaturan(Request $request): array
    {
        return $request->validate([
            'madrasah_id' => $this->madrasahRules(),
            'tahun_ajaran' => ['required', 'string', 'max:20'],
            'payment_provider' => ['required', Rule::in($this->allowedPaymentProviders())],
            'is_active' => ['nullable', 'boolean'],
            'catatan' => ['nullable', 'string'],
        ]);
    }

    private function hasActiveBniVaSettingForMadrasah(?int $madrasahId): bool
    {
        if (!$madrasahId) {
            return false;
        }

        return SppSiswaSetting::query()
            ->where('madrasah_id', $madrasahId)
            ->where('is_active', true)
            ->where('payment_provider', 'bni_va')
            ->exists();
    }

    private function allowedPaymentProviders(): array
    {
        return $this->normalizedRole() === 'super_admin'
            ? ['manual', 'bni_va']
            : ['bni_va'];
    }

    private function fixedBillType(): string
    {
        return 'SPP';
    }

    private function resolveMonthEndDueDate(Carbon $periodeDate): string
    {
        return $periodeDate->copy()->endOfMonth()->toDateString();
    }

    private function isAdminSppRole(?string $role = null): bool
    {
        return $this->normalizedRole($role) === 'admin_spp';
    }

    private function normalizedRole(?string $role = null): string
    {
        return preg_replace('/\s+/', '_', trim(strtolower((string) ($role ?? auth()->user()->role)))) ?? '';
    }

    private function generateBillNumber(Siswa $siswa, Carbon $periode, string $jenisTagihan = 'SPP'): string
    {
        return SppSiswaBill::makeBillNumber($siswa, $periode, $jenisTagihan);
    }

    private function generateTransactionNumber(SppSiswaBill $bill): string
    {
        return sprintf(
            'TRX-SPP-%s-%04d',
            now()->format('Ymd'),
            SppSiswaTransaction::query()->whereDate('created_at', today())->count() + 1 + $bill->id
        );
    }
}
