@extends('layouts.master')

@section('title')Tagihan Siswa @endsection

@section('content')
@component('components.breadcrumb')
    @slot('li_1') SPP Siswa @endslot
    @slot('title') Tagihan @endslot
@endcomponent

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
@endif
@if(session('warning'))
    <div class="alert alert-warning alert-dismissible fade show">{{ session('warning') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
@endif

@if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show">
        <strong>Terjadi kesalahan.</strong>
        <ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

@if($userRole === 'admin_spp' && !$hasActiveBniVaSetting)
    <div class="alert alert-warning">
        Admin SPP hanya dapat membuat tagihan setelah tersedia pengaturan aktif dengan provider `BNI Virtual Account`.
    </div>
@endif

<div class="card mb-4">
    <div class="card-body">
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 align-items-lg-center">
            <div>
                <h4 class="mb-1">Tagihan Siswa</h4>
                {{-- <p class="text-muted mb-0">Tagihan pada modul ini dikunci khusus untuk pembuatan tagihan SPP siswa.</p> --}}
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#exportBniVaModal" {{ !$hasActiveBniVaSetting ? 'disabled' : '' }}><i class="bx bx-credit-card me-1"></i>CSV BNI VA</button>
                <button class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#importBniVaModal"><i class="bx bx-upload me-1"></i>Import VA Existing</button>
                <a class="btn btn-outline-secondary" href="{{ route('spp-siswa.tagihan.template', $selectedMadrasahId ? ['madrasah_id' => $selectedMadrasahId] : []) }}"><i class="bx bx-download me-1"></i>Template Import</a>
                <button class="btn btn-outline-info" data-bs-toggle="modal" data-bs-target="#importTagihanModal" {{ $userRole === 'admin_spp' && !$hasActiveBniVaSetting ? 'disabled' : '' }}><i class="bx bx-upload me-1"></i>Import Tagihan</button>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#bulkTagihanModal" {{ $userRole === 'admin_spp' && !$hasActiveBniVaSetting ? 'disabled' : '' }}><i class="bx bx-layer-plus me-1"></i>Buat Tagihan Massal</button>
                <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#createTagihanModal" {{ $userRole === 'admin_spp' && !$hasActiveBniVaSetting ? 'disabled' : '' }}><i class="bx bx-plus me-1"></i>Buat Tagihan</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="importBniVaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="{{ route('spp-siswa.bni-va.import') }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-header"><h5 class="modal-title">Import VA BNI Existing</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="alert alert-info">Gunakan file CSV/TXT hasil copy dari Google Spreadsheet. Sistem mencocokkan SCOD dari nomor tagihan, kemudian mencocokkan nama siswa. VA yang sudah ada tidak dibuat ulang.</div>
                    <label class="form-label" for="bni_va_import_file">File data BNI</label>
                    <input id="bni_va_import_file" type="file" name="file" class="form-control" accept=".csv,.txt" required>
                    <div class="form-text">Header: Nomor Tagihan, VA, Nama Siswa, Email, No Hp, Nominal, Experied Date, Experied Time, Description.</div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-success"><i class="bx bx-upload me-1"></i>Import VA</button></div>
            </form>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET">
            <div class="row g-3 align-items-end">
                @if($userRole !== 'admin_spp')
                    <div class="col-md-3">
                        <label class="form-label">Madrasah</label>
                        <select name="madrasah_id" class="form-select">
                            <option value="">Semua Madrasah</option>
                            @foreach($madrasahOptions as $madrasah)
                                <option value="{{ $madrasah->id }}" {{ (string) $selectedMadrasahId === (string) $madrasah->id ? 'selected' : '' }}>{{ $madrasah->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="col-md-2"><label class="form-label">Kelas</label><input type="text" name="kelas" value="{{ request('kelas') }}" class="form-control"></div>
                <div class="col-md-2"><label class="form-label">Jurusan</label><input type="text" name="jurusan" value="{{ request('jurusan') }}" class="form-control"></div>
                <div class="col-md-2"><label class="form-label">Jenis Tagihan</label><input type="text" name="jenis_tagihan" value="{{ request('jenis_tagihan') }}" class="form-control" placeholder="SPP"></div>
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="belum_lunas" @selected(request('status') === 'belum_lunas')>Belum Lunas</option>
                        <option value="sebagian" @selected(request('status') === 'sebagian')>Sebagian</option>
                        <option value="lunas" @selected(request('status') === 'lunas')>Lunas</option>
                    </select>
                </div>
                <div class="col-md-3"><label class="form-label">Pencarian</label><input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="No tagihan, jenis, nama, NIS"></div>
                <div class="col-md-2 d-grid"><button class="btn btn-primary">Filter</button></div>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>No Tagihan</th>
                        <th>Jenis</th>
                        <th>Siswa</th>
                        <th>Periode</th>
                        <th>Jatuh Tempo</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Virtual Account</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($bills as $index => $bill)
                    @php($latestVa = $bill->transactions->firstWhere('payment_channel', 'bni_va'))
                    @php($studentVa = $studentVirtualAccounts->get($bill->siswa_id))
                    <tr>
                        <td>{{ $bills->firstItem() + $index }}</td>
                        <td>{{ $bill->nomor_tagihan }}</td>
                        <td>{{ $bill->jenis_tagihan ?? 'SPP' }}</td>
                        <td>
                            <div class="fw-semibold">{{ $bill->siswa->nama_lengkap ?? '-' }}</div>
                            <small class="text-muted">{{ $bill->siswa->nis ?? '-' }} | {{ $bill->siswa->kelas ?? '-' }}</small>
                        </td>
                        <td>{{ $bill->periode }}</td>
                        <td>{{ optional($bill->jatuh_tempo)->format('d M Y') }}</td>
                        <td>Rp {{ number_format($bill->total_tagihan, 0, ',', '.') }}</td>
                        <td><span class="badge bg-{{ $bill->status === 'lunas' ? 'success' : ($bill->status === 'sebagian' ? 'warning' : 'danger') }}">{{ ucfirst(str_replace('_', ' ', $bill->status)) }}</span></td>
                        <td>
                            @if(($bill->setting->payment_provider ?? 'manual') === 'bni_va' && $bill->status !== 'lunas')
                                @if($studentVa)
                                    <div class="fw-semibold">{{ $studentVa->virtual_account }}</div>
                                    <small class="text-muted d-block">{{ $studentVa->tahun_ajaran }} · {{ $studentVa->expired_at->format('d M Y H:i') }}</small>
                                    <span class="badge bg-{{ $studentVa->status === 'active' ? 'success' : 'info' }}-subtle text-{{ $studentVa->status === 'active' ? 'success' : 'info' }}">{{ ucfirst($studentVa->status) }}</span>
                                @elseif($latestVa && $latestVa->va_number)
                                    <div class="fw-semibold">{{ $latestVa->va_number }}</div>
                                    <small class="text-muted d-block">VA tagihan lama · {{ optional($latestVa->va_expired_at)->format('d M Y H:i') ?? 'Belum ada expiry' }}</small>
                                @else
                                    <small class="text-muted d-block">Belum dibuat pada CSV BNI.</small>
                                @endif
                            @else
                                <span class="text-muted">Manual</span>
                            @endif
                        </td>
                        <td>
                            <form method="POST" action="{{ route('spp-siswa.tagihan.destroy', $bill) }}" onsubmit="return confirm('Hapus tagihan ini? Data yang sudah punya transaksi pembayaran tidak bisa dihapus.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="text-center text-muted">Belum ada tagihan siswa.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $bills->links() }}
    </div>
</div>

<div class="modal fade" id="exportBniVaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="{{ route('spp-siswa.bni-va.export') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Buat dan Unduh CSV BNI Virtual Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        Satu VA dibuat untuk setiap siswa per tahun ajaran. Ekspor ulang akan memakai nomor VA yang sama. Nominal dikirim sebagai <strong>0 (open amount)</strong>.
                    </div>
                    <div class="row g-3">
                        @if($userRole !== 'admin_spp')
                            <div class="col-md-6">
                                <label class="form-label">Madrasah</label>
                                <select name="madrasah_id" class="form-select" required>
                                    @foreach($madrasahOptions as $madrasah)
                                        <option value="{{ $madrasah->id }}" @selected((string) $selectedMadrasahId === (string) $madrasah->id)>{{ $madrasah->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @else
                            <input type="hidden" name="madrasah_id" value="{{ $selectedMadrasahId }}">
                        @endif
                        <div class="col-md-6">
                            <label class="form-label">Pengaturan Tahun Ajaran</label>
                            <select name="setting_id" class="form-select" required>
                                @foreach($settings->where('payment_provider', 'bni_va') as $setting)
                                    <option value="{{ $setting->id }}">{{ $setting->tahun_ajaran }} - BNI VA</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Jurusan</label>
                            <select name="jurusan" class="form-select"><option value="">Semua</option>@foreach($jurusanOptions as $jurusan)<option value="{{ $jurusan }}">{{ $jurusan }}</option>@endforeach</select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Kelas</label>
                            <select name="kelas" class="form-select"><option value="">Semua</option>@foreach($kelasOptions as $kelas)<option value="{{ $kelas }}">{{ $kelas }}</option>@endforeach</select>
                        </div>
                        <div class="col-md-4"><label class="form-label">Prefix VA BNI (8 digit)</label><input type="text" name="va_prefix" class="form-control" inputmode="numeric" pattern="[0-9]{8}" maxlength="8" value="{{ old('va_prefix', '98879105') }}" required><div class="form-text">Pastikan sesuai Virtual Code resmi dari BNI.</div></div>
                        <div class="col-md-4"><label class="form-label">Berlaku Sampai</label><input type="date" name="expired_date" class="form-control" value="{{ old('expired_date', now()->month >= 7 ? now()->addYear()->format('Y-06-30') : now()->format('Y-06-30')) }}" required></div>
                        <div class="col-md-4"><label class="form-label">Jam Kedaluwarsa</label><input type="time" name="expired_time" class="form-control" value="{{ old('expired_time', '20:00') }}" required></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-primary"><i class="bx bx-download me-1"></i>Buat & Unduh CSV</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="bulkTagihanModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="{{ route('spp-siswa.tagihan.bulk-store') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Buat Tagihan Massal Siswa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <div class="fw-semibold mb-2">Informasi pembuatan tagihan massal</div>
                        <ul class="mb-0 ps-3">
                            <li>Tagihan massal pada modul ini hanya akan membuat tagihan <strong>SPP</strong>.</li>
                            <li>Tagihan akan dibuat untuk seluruh siswa yang sesuai dengan filter madrasah, jurusan, dan kelas.</li>
                            <li>Status tagihan akan otomatis disimpan sebagai <strong>Belum Lunas</strong>.</li>
                            <li>Jatuh tempo akan otomatis terisi tanggal terakhir dari bulan dan tahun pada periode yang dipilih, tetapi tetap bisa diedit manual.</li>
                        </ul>
                    </div>
                    <div class="row g-3">
                        @if($userRole !== 'admin_spp')
                            <div class="col-md-6">
                                <label class="form-label">Madrasah</label>
                                <select name="madrasah_id" class="form-select" required>
                                    @foreach($madrasahOptions as $madrasah)
                                        <option value="{{ $madrasah->id }}" {{ (string) $selectedMadrasahId === (string) $madrasah->id ? 'selected' : '' }}>{{ $madrasah->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @else
                            <input type="hidden" name="madrasah_id" value="{{ $selectedMadrasahId }}">
                        @endif
                        <div class="col-md-6">
                            <label class="form-label">Pengaturan</label>
                            <select name="setting_id" class="form-select" {{ $userRole === 'admin_spp' ? 'required' : '' }}>
                                @if($userRole !== 'admin_spp')
                                    <option value="">Manual tanpa pengaturan</option>
                                @endif
                                @foreach($settings as $setting)
                                    <option value="{{ $setting->id }}">{{ $setting->tahun_ajaran }} - {{ strtoupper(str_replace('_', ' ', $setting->payment_provider ?? 'manual')) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Jurusan</label>
                            <select name="jurusan" class="form-select">
                                <option value="">Semua Jurusan</option>
                                @foreach($jurusanOptions as $jurusan)
                                    <option value="{{ $jurusan }}">{{ $jurusan }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Kelas</label>
                            <select name="kelas" class="form-select">
                                <option value="">Semua Kelas</option>
                                @foreach($kelasOptions as $kelas)
                                    <option value="{{ $kelas }}">{{ $kelas }}</option>
                                @endforeach
                            </select>
                        </div>
                        <input type="hidden" name="jenis_tagihan" value="SPP">
                        <div class="col-md-4">
                            <label class="form-label">Jenis Tagihan</label>
                            <input type="text" class="form-control" value="SPP" readonly>
                        </div>
                        <div class="col-md-4"><label class="form-label">Periode</label><input type="month" name="periode" id="bulkTagihanPeriode" class="form-control" value="{{ old('periode') }}" required></div>
                        <div class="col-md-4"><label class="form-label">Nominal</label><input type="number" min="0" name="nominal" class="form-control" value="{{ old('nominal') }}" placeholder="Isi nominal tagihan" required></div>
                        <div class="col-md-12"><label class="form-label">Catatan</label><input type="text" name="catatan" class="form-control" value="{{ old('catatan') }}"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-primary">Buat Tagihan Massal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="importTagihanModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="{{ route('spp-siswa.tagihan.import') }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Import Tagihan Siswa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        Gunakan template import dan pastikan kolom `jenis_tagihan` berisi `SPP` pada semua baris.
                    </div>
                    <div class="row g-3">
                        @if($userRole !== 'admin_spp')
                            <div class="col-md-6">
                                <label class="form-label">Madrasah</label>
                                <select name="madrasah_id" class="form-select" required>
                                    @foreach($madrasahOptions as $madrasah)
                                        <option value="{{ $madrasah->id }}" {{ (string) $selectedMadrasahId === (string) $madrasah->id ? 'selected' : '' }}>{{ $madrasah->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @else
                            <input type="hidden" name="madrasah_id" value="{{ $selectedMadrasahId }}">
                        @endif
                        <div class="col-md-6">
                            <label class="form-label">Pengaturan</label>
                            <select name="setting_id" class="form-select" {{ $userRole === 'admin_spp' ? 'required' : '' }}>
                                @if($userRole !== 'admin_spp')
                                    <option value="">Manual tanpa pengaturan</option>
                                @endif
                                @foreach($settings as $setting)
                                    <option value="{{ $setting->id }}">{{ $setting->tahun_ajaran }} - {{ strtoupper(str_replace('_', ' ', $setting->payment_provider ?? 'manual')) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">File Excel / CSV</label>
                            <input type="file" name="file" class="form-control" accept=".xlsx,.xls,.csv" required>
                            <div class="form-text">Kolom wajib: nis, jenis_tagihan, periode, jatuh_tempo, nominal. Nilai `jenis_tagihan` hanya boleh `SPP`.</div>
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <a class="btn btn-outline-secondary w-100" href="{{ route('spp-siswa.tagihan.template', $selectedMadrasahId ? ['madrasah_id' => $selectedMadrasahId] : []) }}"><i class="bx bx-download me-1"></i>Template Import</a>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-info text-white">Import Tagihan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="createTagihanModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="{{ route('spp-siswa.tagihan.store') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Buat Tagihan Siswa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        @if($userRole !== 'admin_spp')
                            <div class="col-md-6">
                                <label class="form-label">Madrasah</label>
                                <select name="madrasah_id" class="form-select" required>
                                    @foreach($madrasahOptions as $madrasah)
                                        <option value="{{ $madrasah->id }}" {{ (string) $selectedMadrasahId === (string) $madrasah->id ? 'selected' : '' }}>{{ $madrasah->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @else
                            <input type="hidden" name="madrasah_id" value="{{ $selectedMadrasahId }}">
                        @endif
                        <div class="col-md-6">
                            <label class="form-label">Siswa</label>
                            <select name="siswa_id" class="form-select" required>
                                <option value="">Pilih Siswa</option>
                                @foreach($students as $student)
                                    <option value="{{ $student->id }}">{{ $student->nama_lengkap }} - {{ $student->nis }} - {{ $student->kelas }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Pengaturan</label>
                            <select name="setting_id" class="form-select" {{ $userRole === 'admin_spp' ? 'required' : '' }}>
                                @if($userRole !== 'admin_spp')
                                    <option value="">Manual tanpa pengaturan</option>
                                @endif
                                @foreach($settings as $setting)
                                    <option value="{{ $setting->id }}">{{ $setting->tahun_ajaran }} - {{ strtoupper(str_replace('_', ' ', $setting->payment_provider ?? 'manual')) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <input type="hidden" name="jenis_tagihan" value="SPP">
                        <div class="col-md-4">
                            <label class="form-label">Jenis Tagihan</label>
                            <input type="text" class="form-control" value="SPP" readonly>
                        </div>
                        <div class="col-md-4"><label class="form-label">Periode</label><input type="month" name="periode" id="createTagihanPeriode" class="form-control" value="{{ old('periode') }}" required></div>
                        <div class="col-md-4"><label class="form-label">Jatuh Tempo</label><input type="date" name="jatuh_tempo" id="createTagihanJatuhTempo" class="form-control" value="{{ old('jatuh_tempo') }}"></div>
                        <div class="col-md-4"><label class="form-label">Nominal</label><input type="number" min="0" name="nominal" class="form-control" value="{{ old('nominal') }}" required></div>
                        <div class="col-md-12">
                            <div class="alert alert-light border mb-0">
                                <div class="fw-semibold mb-2">Informasi pembuatan tagihan</div>
                                <ul class="mb-0 ps-3">
                                    <li>Status tagihan akan otomatis disimpan sebagai <strong>Belum Lunas</strong>.</li>
                                    <li>Jatuh tempo akan otomatis terisi tanggal terakhir dari bulan dan tahun pada periode yang dipilih.</li>
                                    <li>Tanggal jatuh tempo tetap dapat disesuaikan secara manual sebelum tagihan disimpan.</li>
                                </ul>
                            </div>
                        </div>
                        <div class="col-md-12"><label class="form-label">Catatan</label><input type="text" name="catatan" class="form-control" value="{{ old('catatan') }}"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-success">Simpan Tagihan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const formatMonthEnd = (periode) => {
        if (!periode || !/^\d{4}-\d{2}$/.test(periode)) {
            return '';
        }

        const [year, month] = periode.split('-').map(Number);
        const lastDay = new Date(year, month, 0).getDate();

        return `${year}-${String(month).padStart(2, '0')}-${String(lastDay).padStart(2, '0')}`;
    };

    const bindDueDateAutofill = (periodeInputId, jatuhTempoInputId) => {
        const periodeInput = document.getElementById(periodeInputId);
        const jatuhTempoInput = document.getElementById(jatuhTempoInputId);

        if (!periodeInput || !jatuhTempoInput) {
            return;
        }

        const syncJatuhTempo = () => {
            const autoDate = formatMonthEnd(periodeInput.value);

            if (autoDate) {
                jatuhTempoInput.value = autoDate;
            }
        };

        if (!jatuhTempoInput.value && periodeInput.value) {
            syncJatuhTempo();
        }

        periodeInput.addEventListener('change', syncJatuhTempo);
    };

    bindDueDateAutofill('createTagihanPeriode', 'createTagihanJatuhTempo');
    bindDueDateAutofill('bulkTagihanPeriode', 'bulkTagihanJatuhTempo');
});
</script>
@endsection
