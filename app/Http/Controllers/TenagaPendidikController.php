<?php

namespace App\Http\Controllers;

use App\Exports\TenagaPendidikSchoolSummaryExport;
use App\Exports\TenagaPendidikCompleteExport;
use App\Exports\PendataanGtkExport;
use App\Imports\TenagaPendidikImport;
use App\Models\Madrasah;
use App\Models\StatusKepegawaian;
use App\Models\User;
use App\Models\TeacherSubmission;
use App\Mail\TeacherSubmissionStatusMail;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use DataTables;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Eye\CompositeEye;
use BaconQrCode\Renderer\Eye\ModuleEye;
use BaconQrCode\Renderer\Eye\SimpleCircleEye;
use BaconQrCode\Renderer\Module\RoundnessModule;
use BaconQrCode\Renderer\RendererStyle\EyeFill;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\Gradient;
use BaconQrCode\Renderer\RendererStyle\GradientType;

class TenagaPendidikController extends Controller
{
    public function submissions(Request $request)
    {
        $user = auth()->user();
        $this->ensureAuthorizedRole($user);

        $query = TeacherSubmission::query()
            ->with(['submitter:id,name,email', 'reviewer:id,name', 'madrasah:id,name'])
            ->when(trim(strtolower($user->role)) === 'admin', fn ($q) => $q->where('madrasah_id', $user->madrasah_id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('madrasah_id') && trim(strtolower($user->role)) === 'super_admin', fn ($q) => $q->where('madrasah_id', $request->integer('madrasah_id')))
            ->latest();

        $submissions = $query->paginate(20)->withQueryString();
        $counts = TeacherSubmission::query()
            ->when(trim(strtolower($user->role)) === 'admin', fn ($q) => $q->where('madrasah_id', $user->madrasah_id))
            ->selectRaw("status, COUNT(*) as total")
            ->groupBy('status')->pluck('total', 'status');

        return view('masterdata.tenaga-pendidik.submissions', [
            'submissions' => $submissions,
            'counts' => $counts,
            'statusKepegawaian' => StatusKepegawaian::query()->orderBy('name')->get(['id', 'name']),
            'mengajarOptions' => $this->teachingOptions(),
            'madrasahs' => Madrasah::query()
                ->when(trim(strtolower($user->role)) === 'admin', fn ($q) => $q->whereKey($user->madrasah_id))
                ->orderBy('name')->get(['id', 'name', 'scod']),
            'isSuperAdmin' => trim(strtolower($user->role)) === 'super_admin',
        ]);
    }

    public function index()
    {
        $user = auth()->user();
        $this->ensureAuthorizedRole($user);

        $madrasahs = Madrasah::query()
            ->when(trim(strtolower($user->role)) === 'admin', fn ($query) => $query->whereKey($user->madrasah_id))
            ->orderBy('name')
            ->get(['id', 'name', 'scod']);
        $statusKepegawaian = StatusKepegawaian::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('masterdata.tenaga-pendidik.index', [
            'madrasahs' => $madrasahs,
            'statusKepegawaian' => $statusKepegawaian,
            'userRole' => trim(strtolower($user->role)),
            'isSuperAdmin' => trim(strtolower($user->role)) === 'super_admin',
            'submissions' => TeacherSubmission::query()
                ->with(['submitter:id,name', 'madrasah:id,name'])
                ->when(trim(strtolower($user->role)) === 'admin', fn ($q) => $q->where('madrasah_id', $user->madrasah_id))
                ->latest()
                ->get(),
        ]);
    }

    public function data(Request $request)
    {
        $user = auth()->user();
        $this->ensureAuthorizedRole($user);

        $query = $this->tenagaPendidikDataQuery($user);
        $isAdmin = trim(strtolower($user->role)) === 'admin';
        $isSuperAdmin = trim(strtolower($user->role)) === 'super_admin';

        return DataTables::eloquent($query)
            ->addIndexColumn()
            ->addColumn('nama_dengan_gelar', fn ($row) => $row->nama_dengan_gelar)
            ->editColumn('nuist_id', fn ($row) => $row->nuist_id ?: '-')
            ->editColumn('kartanu', fn ($row) => $row->kartanu ?: '-')
            ->editColumn('nuptk', fn ($row) => $row->nuptk ?: '-')
            ->editColumn('pendidikan_terakhir', fn ($row) => $row->pendidikan_terakhir ?: '-')
            ->editColumn('madrasah_name', fn ($row) => $row->madrasah_name ?: '-')
            ->editColumn('status_kepegawaian_name', fn ($row) => $row->status_kepegawaian_name ?: '-')
            ->editColumn('ketugasan', fn ($row) => $row->ketugasan ?: '-')
            ->editColumn('mengajar', fn ($row) => $row->mengajar ?: '-')
            ->editColumn('alamat', fn ($row) => $row->alamat ?: '-')
            ->addColumn('qr_token_display', fn ($row) => $isSuperAdmin ? ($row->qr_token ?: '-') : '')
            ->addColumn('qr', function ($row) use ($isSuperAdmin) {
                if (! $isSuperAdmin) {
                    return '';
                }

                $uri = $this->identityQrDataUri($row->qr_token ?: $row->nuist_id);

                return $uri
                    ? sprintf('<button type="button" class="btn btn-sm btn-light border show-qr-btn p-1" data-id="%d" title="Lihat QR"><img src="%s" alt="QR" width="48" height="48"></button>', $row->id, e($uri))
                    : '<span class="text-muted">-</span>';
            })
            ->addColumn('avatar_url', function ($row) {
                return $row->avatar ? asset('storage/' . $row->avatar) : null;
            })
            ->addColumn('tanggal_lahir_form', function ($row) {
                return $row->tanggal_lahir ? Carbon::parse($row->tanggal_lahir)->format('Y-m-d') : '';
            })
            ->addColumn('tanggal_lahir_display', function ($row) {
                return $row->tanggal_lahir ? Carbon::parse($row->tanggal_lahir)->translatedFormat('j F Y') : '-';
            })
            ->addColumn('tmt_form', function ($row) {
                return $row->tmt ? Carbon::parse($row->tmt)->format('Y-m-d') : '';
            })
            ->addColumn('tmt_display', function ($row) {
                return $row->tmt ? Carbon::parse($row->tmt)->translatedFormat('j F Y') : '-';
            })
            ->addColumn('pemenuhan_beban_kerja_lain_label', function ($row) {
                return (int) $row->pemenuhan_beban_kerja_lain === 1 ? 'Ya' : 'Tidak';
            })
            ->addColumn('action', function ($row) use ($isAdmin) {
                $buttons = [];

                if ($isAdmin) {
                    $buttons[] = sprintf(
                        '<button type="button" class="btn btn-sm btn-info view-tenaga-pendidik-btn" data-id="%d"><i class="bx bx-show"></i> View</button>',
                        $row->id
                    );
                    $buttons[] = sprintf(
                        '<button type="button" class="btn btn-sm btn-warning edit-tenaga-pendidik-btn" data-id="%d"><i class="bx bx-edit"></i> Edit</button>',
                        $row->id
                    );

                    return implode(' ', $buttons);
                }

                $buttons[] = sprintf(
                    '<button type="button" class="btn btn-sm btn-warning edit-tenaga-pendidik-btn" data-id="%d"><i class="bx bx-edit"></i> Edit</button>',
                    $row->id
                );
                $buttons[] = sprintf(
                    '<button type="button" class="btn btn-sm btn-danger delete-tenaga-pendidik-btn" data-id="%d" data-name="%s">Delete</button>',
                    $row->id,
                    e($row->name)
                );

                return implode(' ', $buttons);
            })
            ->filterColumn('madrasah_name', function ($query, $keyword) {
                $query->where('madrasahs.name', 'like', '%' . $keyword . '%');
            })
            ->filterColumn('status_kepegawaian_name', function ($query, $keyword) {
                $query->where('status_kepegawaian.name', 'like', '%' . $keyword . '%');
            })
            ->rawColumns(['action', 'qr'])
            ->toJson();
    }

    private function identityQrDataUri(?string $nuistId): ?string
    {
        if (blank($nuistId)) {
            return null;
        }

        $size = 240;
        $darkGreen = new Rgb(5, 70, 40);
        $gold = new Rgb(201, 162, 39);
        $fill = Fill::withForegroundGradient(
            new Rgb(255, 255, 255),
            new Gradient($darkGreen, new Rgb(22, 150, 85), GradientType::DIAGONAL()),
            new EyeFill($darkGreen, $gold),
            new EyeFill($darkGreen, $gold),
            new EyeFill($darkGreen, $gold)
        );
        $eye = new CompositeEye(new ModuleEye(new RoundnessModule(RoundnessModule::MEDIUM)), SimpleCircleEye::instance());
        $style = new RendererStyle($size, 2, new RoundnessModule(0.8), $eye, $fill);
        $writer = new Writer(new ImageRenderer($style, new SvgImageBackEnd()));
        $svg = $writer->writeString((string) $nuistId, 'ISO-8859-1', ErrorCorrectionLevel::H());

        $logoPath = public_path('images/logo-maarif-nu-qr.png');
        if (is_file($logoPath)) {
            $logoSize = (int) round($size * 0.18);
            $boxSize = $logoSize + 10;
            $boxPos = ($size - $boxSize) / 2;
            $logoPos = ($size - $logoSize) / 2;
            $overlay = sprintf(
                '<rect x="%1$s" y="%1$s" width="%2$d" height="%2$d" rx="6" fill="#fff"/><image x="%3$s" y="%3$s" width="%4$d" height="%4$d" preserveAspectRatio="xMidYMid meet" href="data:image/png;base64,%5$s"/>',
                $boxPos, $boxSize, $logoPos, $logoSize, base64_encode(file_get_contents($logoPath))
            );
            $svg = str_replace('</svg>', $overlay . '</svg>', $svg);
        }

        $frame = sprintf('<rect x="3" y="3" width="%1$d" height="%1$d" rx="14" fill="none" stroke="#0a6e3f" stroke-width="3"/>', $size - 6);
        $svg = str_replace('</svg>', $frame . '</svg>', $svg);

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    public function exportSchoolSummary()
    {
        $user = auth()->user();
        $this->ensureAuthorizedRole($user);

        $rows = $this->schoolSummaryRows($user);
        $fileName = 'rekap_tenaga_pendidik_per_sekolah_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new TenagaPendidikSchoolSummaryExport($rows), $fileName);
    }

    public function exportComplete()
    {
        $user = auth()->user();
        $this->ensureAuthorizedRole($user);

        $query = $this->tenagaPendidikDataQuery($user)
            ->with([
                'madrasah:id,name,scod',
                'statusKepegawaian:id,name',
                'skYayasanRequestsAsEmployee' => function ($requestQuery) {
                    $requestQuery
                        ->with([
                            'madrasah:id,name,scod',
                            'template:id,name',
                            'importBatch.rows',
                        ])
                        ->latest('submitted_at')
                        ->latest('id');
                },
            ])
            ->orderByRaw("CAST(COALESCE(NULLIF(madrasahs.scod, ''), '0') AS UNSIGNED) ASC")
            ->orderBy('madrasahs.scod')
            ->orderBy('users.name');

        $fileName = 'data_tenaga_pendidik_lengkap_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(
            new TenagaPendidikCompleteExport($query->get()),
            $fileName
        );
    }

    public function exportBySchool(Request $request)
    {
        $user = auth()->user();
        $this->ensureAuthorizedRole($user);

        $validated = $request->validate([
            'madrasah_id' => ['required', 'integer', 'exists:madrasahs,id'],
        ]);

        $madrasah = Madrasah::query()->findOrFail($validated['madrasah_id']);

        if (trim(strtolower($user->role)) === 'admin' && (int) $madrasah->id !== (int) $user->madrasah_id) {
            abort(403, 'Unauthorized access');
        }

        $gtk = User::query()
            ->where('role', 'tenaga_pendidik')
            ->where('madrasah_id', $madrasah->id)
            ->with(['madrasah', 'statusKepegawaian', 'gtkPendataan'])
            ->orderByRaw("CASE WHEN LOWER(TRIM(COALESCE(ketugasan, ''))) LIKE '%kepala%' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();

        $schoolName = Str::slug($madrasah->name) ?: 'sekolah-' . $madrasah->id;
        $fileName = 'data-gtk-' . $schoolName . '-' . now()->format('Ymd-His') . '.xlsx';

        return Excel::download(new PendataanGtkExport($gtk), $fileName);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'gelar' => 'nullable|string|max:100',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => ['required', 'string', 'min:8', 'regex:/[A-Z]/', 'regex:/[a-z]/', 'regex:/[0-9]/', 'regex:/[^A-Za-z0-9]/'],
            'password_confirmation' => 'required|same:password',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'surat_permohonan' => 'required|file|mimes:pdf|max:5120',
            'madrasah_id' => 'nullable|exists:madrasahs,id',
            'ketugasan' => 'nullable|in:tenaga pendidik,penjaga sekolah,kepala madrasah/sekolah',
            'mengajar' => 'nullable|string|max:255',
        ]);

        $avatarPath = $request->hasFile('avatar')
            ? $request->file('avatar')->store('tenaga_pendidik', 'public')
            : null;
        $suratPermohonanPath = $request->file('surat_permohonan')->store('tenaga_pendidik/surat_permohonan', 'public');

        $actor = auth()->user();
        $madrasahId = $actor->role === 'admin' ? $actor->madrasah_id : $request->madrasah_id;
        if (!$madrasahId) {
            return back()->withErrors(['madrasah_id' => 'Madrasah wajib dipilih.'])->withInput();
        }

        $submission = TeacherSubmission::create([
            'submitted_by' => $actor->id,
            'madrasah_id' => $madrasahId,
            'status' => 'menunggu_review',
            'payload' => array_merge($request->except(['_token', 'avatar', 'surat_permohonan', 'password_confirmation']), [
                'madrasah_id' => $madrasahId,
                'avatar_path' => $avatarPath,
                'surat_permohonan_path' => $suratPermohonanPath,
                'password' => Crypt::encryptString($request->password),
            ]),
        ]);

        $submission = $submission->load(['submitter', 'madrasah']);
        $this->notifySubmission($submission, 'submitted');

        return redirect()->route('tenaga-pendidik.submissions')->with('success', 'Pengajuan tenaga pendidik berhasil dikirim dan menunggu review super admin.');
    }

    public function approveSubmission(TeacherSubmission $submission)
    {
        abort_unless(auth()->user()->role === 'super_admin', 403);
        abort_if($submission->status === 'disetujui', 422, 'Pengajuan sudah disetujui.');

        $payload = $submission->payload;
        if (User::where('email', $payload['email'])->exists()) {
            return back()->with('error', 'Email '.$payload['email'].' sudah dipakai akun lain. Minta perbaikan data pengajuan ini.');
        }
        $user = User::create([
            'name' => $payload['nama'], 'gelar' => $payload['gelar'] ?? null, 'email' => $payload['email'],
            'password' => Hash::make(Crypt::decryptString($payload['password'])), 'role' => 'tenaga_pendidik',
            'madrasah_id' => $submission->madrasah_id,
            'tempat_lahir' => $payload['tempat_lahir'] ?? null, 'tanggal_lahir' => $payload['tanggal_lahir'] ?? null,
            'no_hp' => $payload['no_hp'] ?? null, 'kartanu' => $payload['kartanu'] ?? null,
            'nip' => $payload['nip'] ?? null, 'nuptk' => $payload['nuptk'] ?? null, 'npk' => $payload['npk'] ?? null,
            'pendidikan_terakhir' => $payload['pendidikan_terakhir'] ?? null, 'tahun_lulus' => $payload['tahun_lulus'] ?? null,
            'program_studi' => $payload['program_studi'] ?? null, 'status_kepegawaian_id' => $payload['status_kepegawaian_id'] ?? null,
            'tmt' => $payload['tmt'] ?? null, 'ketugasan' => $payload['ketugasan'] ?? null, 'mengajar' => $payload['mengajar'] ?? null,
            'avatar' => $payload['avatar_path'] ?? null, 'alamat' => $payload['alamat'] ?? null,
            'pemenuhan_beban_kerja_lain' => $payload['pemenuhan_beban_kerja_lain'] ?? null,
            'madrasah_id_tambahan' => $payload['madrasah_id_tambahan'] ?? null,
        ]);
        $submission->update(['status' => 'disetujui', 'reviewed_by' => auth()->id(), 'reviewed_at' => now(), 'review_note' => null]);
        $this->notifySubmission($submission->fresh(['submitter', 'madrasah']), 'approved');
        return back()->with('success', 'Pengajuan disetujui dan akun tenaga pendidik berhasil dibuat.');
    }

    public function rejectSubmission(Request $request, TeacherSubmission $submission)
    {
        abort_unless(auth()->user()->role === 'super_admin', 403);
        $validated = $request->validate(['review_note' => 'required|string|max:2000']);
        $submission->update(['status' => 'perlu_perbaikan', 'review_note' => $validated['review_note'], 'reviewed_by' => auth()->id(), 'reviewed_at' => now()]);
        $this->notifySubmission($submission->fresh(['submitter', 'madrasah']), 'needs_revision');
        return back()->with('success', 'Pengajuan dikembalikan untuk diperbaiki.');
    }

    public function resubmitSubmission(Request $request, TeacherSubmission $submission)
    {
        abort_unless(auth()->user()->role === 'admin' && (int) $submission->madrasah_id === (int) auth()->user()->madrasah_id, 403);
        $validated = $request->validate(['review_note' => 'required|string|max:2000']);
        $submission->update(['status' => 'menunggu_review', 'review_note' => $validated['review_note'], 'reviewed_by' => null, 'reviewed_at' => null]);
        $this->notifySubmission($submission->fresh(['submitter', 'madrasah']), 'submitted');
        return back()->with('success', 'Pengajuan berhasil diajukan ulang untuk direview.');
    }

    private function notifySubmission(?TeacherSubmission $submission, string $event): void
    {
        if (!$submission) return;
        $recipients = array_values(array_unique(array_filter([
            optional($submission->submitter)->email,
            data_get($submission->payload, 'email'),
            'nuistnu@gmail.com',
        ])));
        if (!$recipients) return;

        // Email hanya pemberitahuan; kegagalan SMTP tidak boleh menggagalkan pengajuan yang sudah tersimpan.
        try {
            Mail::to($recipients)->queue(new TeacherSubmissionStatusMail($submission, $event));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function teachingOptions()
    {
        return collect([
            'Guru Kelas',
            'Pendidikan Agama Islam',
            'Al-Qur’an Hadis',
            'Akidah Akhlak',
            'Fikih',
            'Sejarah Kebudayaan Islam',
            'Aswaja/Ke-NU-an',
            'Tahfidz',
            'Bahasa Arab',
            'Bahasa Indonesia',
            'Bahasa Inggris',
            'Bahasa Jawa',
            'Matematika',
            'Ilmu Pengetahuan Alam',
            'Ilmu Pengetahuan Sosial',
            'Ilmu Pengetahuan Alam dan Sosial (IPAS)',
            'Pendidikan Pancasila dan Kewarganegaraan',
            'Sejarah Indonesia',
            'Sosiologi',
            'Geografi',
            'Ekonomi',
            'Biologi',
            'Fisika',
            'Kimia',
            'Pendidikan Jasmani dan Olahraga',
            'Bimbingan dan Konseling',
            'Informatika',
            'Koding dan Kecerdasan Artifisial',
            'Seni Budaya',
            'Prakarya dan Kewirausahaan',
            'Akuntansi',
            'Perbankan Syariah',
            'Perhotelan',
            'Farmasi',
            'Kuliner',
            'Tata Busana',
            'Tata Kecantikan',
            'Desain Komunikasi Visual',
            'Multimedia',
            'Rekayasa Perangkat Lunak',
            'Teknik Komputer dan Jaringan',
            'Teknik Kendaraan Ringan dan Otomotif',
            'Teknik Sepeda Motor',
            'Teknik Elektronika dan Audio Video',
            'Teknik Instalasi Tenaga Listrik',
            'Teknik Otomasi Industri',
            'Teknik Mesin dan Otomotif',
            'Bendahara',
            'Operator Sekolah',
            'Tata Usaha',
            'Kepala Sekolah',
            'Keamanan',
            'Kebersihan',
            'Perpustakaan',
            'Kasir',
            'Toolman',
        ]);
    }

    private function legacyStore(Request $request)
    {

        $inputPassword = $validated['password'];

        $tmtDate = null;
        if ($request->tmt) {
            try {
                $tmtDate = \Carbon\Carbon::createFromFormat('d/m/Y', $request->tmt)->format('Y-m-d');
            } catch (\Exception $e) {
                $tmtDate = $request->tmt;
            }
        }

        $user = User::updateOrCreate(
            ['email' => $validated['email']],
            [
                'name' => $validated['nama'],
                'password' => Hash::make($inputPassword),
                'tempat_lahir' => $request->tempat_lahir,
                'tanggal_lahir' => $request->tanggal_lahir,
                'no_hp' => $request->no_hp,
                'kartanu' => $request->kartanu,
                'nip' => $request->nip,
                'nuptk' => $request->nuptk,
                'npk' => $request->npk,
                'madrasah_id' => $request->madrasah_id,
                'pendidikan_terakhir' => $request->pendidikan_terakhir,
                'tahun_lulus' => $request->tahun_lulus,
                'program_studi' => $request->program_studi,
                'status_kepegawaian_id' => $request->status_kepegawaian_id,
                'tmt' => $tmtDate,
                'ketugasan' => $request->ketugasan,
                'mengajar' => $request->mengajar,
                'avatar' => $avatarPath,
                'alamat' => $request->alamat,
                'pemenuhan_beban_kerja_lain' => $request->pemenuhan_beban_kerja_lain,
                'madrasah_id_tambahan' => $request->madrasah_id_tambahan,
                'role' => 'tenaga_pendidik',
            ]
        );

        return redirect()->route('tenaga-pendidik.index')->with('success', 'Tenaga pendidik berhasil ditambahkan. Mohon ganti password setelah login.');
    }

    public function update(Request $request, $id)
    {
        $actor = auth()->user();
        $user = User::where('role', 'tenaga_pendidik')->findOrFail($id);

        if ($actor->role === 'admin' && (int) $user->madrasah_id !== (int) $actor->madrasah_id) {
            abort(403, 'Unauthorized access');
        }

        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,'.$user->id,
            'password' => 'nullable|string|min:6',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'madrasah_id' => 'nullable|exists:madrasahs,id',
            'ketugasan' => 'nullable|in:tenaga pendidik,penjaga sekolah,kepala madrasah/sekolah',
            'mengajar' => 'nullable|string|max:255',
        ]);

        if ($request->hasFile('avatar')) {
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }
            $user->avatar = $request->file('avatar')->store('tenaga_pendidik', 'public');
        }

        $madrasahId = $actor->role === 'super_admin'
            ? $request->madrasah_id
            : $user->madrasah_id;

        $user->name = $validated['nama'];
        $user->email = $validated['email'];
        if(!empty($validated['password'])){
            $user->password = Hash::make($validated['password']);
        }
        $user->tempat_lahir = $request->tempat_lahir;
        $user->tanggal_lahir = $request->tanggal_lahir;
        $user->no_hp = $request->no_hp;
        $user->kartanu = $request->kartanu;
        $user->nip = $request->nip;
        $user->nuptk = $request->nuptk;
        $user->npk = $request->npk;
        $user->madrasah_id = $madrasahId;
        $user->pendidikan_terakhir = $request->pendidikan_terakhir;
        $user->tahun_lulus = $request->tahun_lulus;
        $user->program_studi = $request->program_studi;
        $user->status_kepegawaian_id = $request->status_kepegawaian_id;
        $user->tmt = $request->tmt;
        $user->ketugasan = $request->ketugasan;
        $user->mengajar = $request->mengajar;
        $user->alamat = $request->alamat;
        $user->pemenuhan_beban_kerja_lain = $request->pemenuhan_beban_kerja_lain;
        $user->madrasah_id_tambahan = $request->madrasah_id_tambahan;
        $user->save();

        return redirect()->route('tenaga-pendidik.index')->with('success', 'Tenaga pendidik berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $actor = auth()->user();
        $user = User::where('role', 'tenaga_pendidik')->findOrFail($id);

        if ($actor->role === 'admin' && (int) $user->madrasah_id !== (int) $actor->madrasah_id) {
            abort(403, 'Unauthorized access');
        }

        if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }

        $user->delete();

        return redirect()->route('tenaga-pendidik.index')->with('success', 'Tenaga pendidik berhasil dihapus.');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv'
        ]);

        try {
            Excel::import(new TenagaPendidikImport, $request->file('file'));
            return redirect()->route('tenaga-pendidik.index')->with('success', 'Data tenaga pendidik berhasil diimport!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal import data: '.$e->getMessage());
        }
    }

    private function ensureAuthorizedRole(User $user): void
    {
        if (!in_array(trim(strtolower($user->role)), ['super_admin', 'admin', 'pengurus'], true)) {
            abort(403, 'Unauthorized access');
        }
    }

    private function tenagaPendidikDataQuery(User $user)
    {
        $query = User::query()
            ->leftJoin('madrasahs', 'users.madrasah_id', '=', 'madrasahs.id')
            ->leftJoin('madrasahs as madrasah_tambahan', 'users.madrasah_id_tambahan', '=', 'madrasah_tambahan.id')
            ->leftJoin('status_kepegawaian', 'users.status_kepegawaian_id', '=', 'status_kepegawaian.id')
            ->where('users.role', 'tenaga_pendidik')
            ->whereNotNull('users.madrasah_id')
            ->select([
                'users.id',
                'users.name',
                'users.gelar',
                'users.email',
                'users.nuist_id',
                ...(Schema::hasColumn('users', 'qr_token') ? ['users.qr_token'] : []),
                'users.kartanu',
                'users.nip',
                'users.nuptk',
                'users.npk',
                'users.tempat_lahir',
                'users.tanggal_lahir',
                'users.no_hp',
                'users.pendidikan_terakhir',
                'users.tahun_lulus',
                'users.program_studi',
                'users.tmt',
                'users.ketugasan',
                'users.mengajar',
                'users.alamat',
                'users.avatar',
                'users.status_kepegawaian_id',
                'users.madrasah_id',
                'users.pemenuhan_beban_kerja_lain',
                'users.madrasah_id_tambahan',
                'madrasahs.name as madrasah_name',
                'madrasahs.scod as madrasah_scod',
                'status_kepegawaian.name as status_kepegawaian_name',
                'madrasah_tambahan.name as madrasah_tambahan_name',
            ])
            ->orderBy('madrasahs.scod')
            ->orderBy('users.name');

        if (trim(strtolower($user->role)) === 'admin') {
            $query->where('users.madrasah_id', $user->madrasah_id);
        }

        return $query;
    }

    private function schoolSummaryRows(User $user)
    {
        $query = Madrasah::query()
            ->leftJoin('users', function ($join) {
                $join->on('madrasahs.id', '=', 'users.madrasah_id')
                    ->where('users.role', '=', 'tenaga_pendidik');
            })
            ->select([
                'madrasahs.id',
                'madrasahs.scod',
                'madrasahs.name',
                DB::raw('SUM(CASE WHEN users.status_kepegawaian_id IN (3, 4, 5, 6) THEN 1 ELSE 0 END) as jumlah_guru'),
                DB::raw('SUM(CASE WHEN users.status_kepegawaian_id IN (7, 8) THEN 1 ELSE 0 END) as jumlah_karyawan'),
                DB::raw('SUM(CASE WHEN users.status_kepegawaian_id IN (3, 4, 5, 6, 7, 8) THEN 1 ELSE 0 END) as total'),
            ])
            ->groupBy('madrasahs.id', 'madrasahs.scod', 'madrasahs.name')
            ->orderBy('madrasahs.scod')
            ->orderBy('madrasahs.name');

        if (trim(strtolower($user->role)) === 'admin') {
            $query->where('madrasahs.id', $user->madrasah_id);
        }

        return $query->get()->map(function ($row, $index) {
            return [
                'no' => $index + 1,
                'scod' => $row->scod,
                'madrasah' => $row->name,
                'jumlah_guru' => (int) $row->jumlah_guru,
                'jumlah_karyawan' => (int) $row->jumlah_karyawan,
                'total' => (int) $row->total,
            ];
        });
    }
}
