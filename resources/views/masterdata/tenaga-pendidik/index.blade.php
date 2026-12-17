@extends('layouts.master')

@section('title') Tenaga Pendidik @endsection

@section('content')
@php
    $userRole = trim(strtolower(auth()->user()->role));
    $isAllowed = in_array($userRole, ['super_admin', 'admin', 'pengurus']);
@endphp
@if($isAllowed)
@component('components.breadcrumb')
    @slot('li_1') Master Data @endslot
    @slot('title') Tenaga Pendidik @endslot
@endcomponent

@section('css')
<link href="{{ asset('build/css/bootstrap.min.css') }}" rel="stylesheet" />
<link href="{{ asset('build/css/icons.min.css') }}" rel="stylesheet" />
<link href="{{ asset('build/css/app.min.css') }}" rel="stylesheet" />
<link href="{{ asset('build/libs/datatables.net-bs4/css/dataTables.bootstrap4.min.css') }}" rel="stylesheet" />
<link href="{{ asset('build/libs/datatables.net-buttons-bs4/css/buttons.bootstrap4.min.css') }}" rel="stylesheet" />
<link href="{{ asset('build/libs/datatables.net-responsive-bs4/css/responsive.bootstrap4.min.css') }}" rel="stylesheet" />
<style>
    .tp-modal-dialog {
        max-width: min(1180px, calc(100vw - 2rem));
    }

    .tp-modal-form {
        display: flex;
        flex-direction: column;
        min-height: 0;
        height: 100%;
    }

    .tp-modal-content {
        display: flex;
        flex-direction: column;
        max-height: calc(100vh - 2rem);
        overflow: hidden;
    }

    .tp-modal-body {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
        overscroll-behavior: contain;
        padding-bottom: 1.5rem;
    }

    .tp-form-section {
        background: #f8fafc;
        border: 1px solid #e9edf4;
        border-radius: 1rem;
        padding: 1.25rem;
        height: 100%;
    }

    .tp-form-section-title {
        display: flex;
        align-items: center;
        gap: .5rem;
        font-size: 1rem;
        font-weight: 600;
        color: #334155;
        margin-bottom: 1rem;
    }

    .tp-form-hint {
        background: linear-gradient(135deg, #eff6ff 0%, #f8fafc 100%);
        border: 1px solid #dbeafe;
        border-radius: 1rem;
        padding: 1rem 1.25rem;
    }

    .tp-form-label {
        font-weight: 600;
        margin-bottom: .4rem;
    }

    .tp-page{--tp-green:#08745a;--tp-ink:#192d37;--tp-muted:#6c7c86;position:relative;padding:8px 0 24px}
    body:has(.tp-page){background:linear-gradient(135deg,rgba(222,227,230,.92),rgba(238,241,243,.88) 52%,rgba(215,222,225,.92))}body:has(.tp-page) .main-content{background:transparent!important}
    .tp-page:before,.tp-page:after{content:"";position:absolute;z-index:-1;border-radius:50%;filter:blur(2px);pointer-events:none;animation:tp-float 10s ease-in-out infinite}.tp-page:before{width:280px;height:280px;right:-100px;top:-90px;background:rgba(42,190,153,.15)}.tp-page:after{width:230px;height:230px;left:-100px;bottom:-100px;background:rgba(98,158,255,.11);animation-direction:reverse;animation-duration:12s}
    .tp-page .tp-shell{border:1px solid rgba(255,255,255,.86);border-radius:22px;background:rgba(255,255,255,.68);backdrop-filter:blur(18px);box-shadow:0 8px 26px rgba(32,70,78,.08);overflow:hidden;animation:tp-in .72s both}.tp-page .tp-toolbar{display:flex;align-items:center;justify-content:space-between;gap:18px;padding:22px 24px;border-bottom:1px solid #e5edef}.tp-page .tp-toolbar > .d-flex{width:100%}.tp-page .tp-eyebrow{margin:0 0 4px;color:var(--tp-green);font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase}.tp-page .tp-title{margin:0;color:var(--tp-ink);font-size:22px;font-weight:700}.tp-page .tp-subtitle{margin:5px 0 0;color:var(--tp-muted);font-size:12px}.tp-page .tp-actions{display:flex;flex-wrap:wrap;justify-content:flex-end;gap:8px;margin-left:auto}.tp-page .tp-actions .btn{border:0;border-radius:12px;padding:.62rem .85rem;box-shadow:0 8px 18px rgba(8,116,90,.14)}.tp-page .tp-content{padding:20px 24px 24px}.tp-page .tp-info{border:1px solid #dce7e9;border-radius:12px;background:rgba(255,255,255,.55);color:var(--tp-muted);font-size:12px}.tp-page .table-panel{border:1px solid #e5edef;border-radius:16px;background:rgba(255,255,255,.58);overflow-x:auto}.tp-page table.dataTable{width:100%!important;table-layout:auto;min-width:1550px}.tp-page table.dataTable thead th{border:0;border-bottom:1px solid #e5edef;background:#f1f6f6;color:var(--tp-ink);font-size:11px;padding:13px 14px;white-space:nowrap}.tp-page table.dataTable tbody td{border:0;border-bottom:1px solid #edf2f3;color:#465a64;font-size:12px;padding:14px;vertical-align:middle;white-space:normal!important;overflow-wrap:anywhere;word-break:break-word}.tp-page table.dataTable th:nth-child(1),.tp-page table.dataTable td:nth-child(1){width:54px}.tp-page table.dataTable th:nth-child(2),.tp-page table.dataTable td:nth-child(2){min-width:210px}.tp-page table.dataTable th:nth-child(3),.tp-page table.dataTable td:nth-child(3){min-width:230px}.tp-page table.dataTable th:nth-child(4),.tp-page table.dataTable td:nth-child(4),.tp-page table.dataTable th:nth-child(5),.tp-page table.dataTable td:nth-child(5),.tp-page table.dataTable th:nth-child(6),.tp-page table.dataTable td:nth-child(6){min-width:120px}.tp-page table.dataTable th:nth-child(7),.tp-page table.dataTable td:nth-child(7){min-width:180px}.tp-page table.dataTable th:nth-child(8),.tp-page table.dataTable td:nth-child(8){min-width:190px}.tp-page table.dataTable th:nth-child(9),.tp-page table.dataTable td:nth-child(9){min-width:180px}.tp-page table.dataTable th:nth-child(10),.tp-page table.dataTable td:nth-child(10){width:100px}.tp-page table.dataTable th:nth-child(11),.tp-page table.dataTable td:nth-child(11),.tp-page table.dataTable th:nth-child(12),.tp-page table.dataTable td:nth-child(12){min-width:150px}.tp-page table.dataTable th:nth-child(13),.tp-page table.dataTable td:nth-child(13){min-width:250px}.tp-page table.dataTable th:last-child,.tp-page table.dataTable td:last-child{width:125px}.tp-page .dataTables_wrapper{padding:16px}.tp-page .dataTables_wrapper .dt-buttons{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:14px}.tp-page .dataTables_wrapper .dt-button{border:0!important;border-radius:8px!important;color:#fff!important;font-size:11px;font-weight:600;padding:.46rem .8rem}.tp-page .dataTables_wrapper .buttons-copy{background:linear-gradient(90deg,#0f766e,#14b8a6)!important}.tp-page .dataTables_wrapper .buttons-excel{background:linear-gradient(90deg,#2563eb,#60a5fa)!important}.tp-page .dataTables_wrapper .buttons-pdf{background:linear-gradient(90deg,#7c3aed,#a78bfa)!important}.tp-page .dataTables_wrapper .buttons-print{background:linear-gradient(90deg,#d97706,#fbbf24)!important}.tp-page .dataTables_wrapper .buttons-colvis,.tp-page .dataTables_wrapper .buttons-columnVisibility{background:linear-gradient(90deg,#db2777,#f472b6)!important}.tp-page div.dt-button-collection{width:245px!important;padding:10px!important;border:1px solid #e3eaec!important;border-radius:16px!important;background:#f8fafb!important;box-shadow:0 12px 28px rgba(32,70,78,.14)!important}.tp-page div.dt-button-collection button.dt-button{display:block!important;width:100%!important;margin:0 0 6px!important;padding:13px 18px!important;border:0!important;border-radius:14px!important;background:#fff!important;background-image:none!important;color:#192d37!important;box-shadow:0 4px 10px rgba(32,70,78,.07)!important;text-align:left!important;font-size:15px!important}.tp-page .modal-content{border:1px solid rgba(255,255,255,.9);border-radius:18px;box-shadow:0 18px 50px rgba(22,53,61,.18);overflow:hidden}.tp-page .modal-header{border-bottom:1px solid #e5edef;background:#f6faf9}.tp-page .modal-footer{border-top:1px solid #e5edef}.tp-page .modal{z-index:2000!important;pointer-events:none}.tp-page .modal.show{pointer-events:auto}.tp-page .modal.show .modal-dialog{position:relative;z-index:2001;pointer-events:auto}@keyframes tp-in{from{opacity:0;transform:translateY(18px) scale(.99);filter:blur(3px)}to{opacity:1;transform:none;filter:none}}@keyframes tp-float{0%,100%{transform:translate3d(0,0,0)}50%{transform:translate3d(0,14px,0)}}
    .tp-page .tp-actions .dropdown-menu{min-width:245px;border:1px solid #e5edef;border-radius:14px;padding:.45rem;box-shadow:0 12px 28px rgba(32,70,78,.14)}.tp-page .tp-actions .dropdown-item{border-radius:9px;padding:.58rem .7rem;font-size:12px}.tp-page .tp-actions .dropdown-item:hover{background:#eef8f5;color:#08745a}
    @media(max-width:767.98px){.tp-page .tp-toolbar{align-items:flex-start;flex-direction:column;padding:18px}.tp-page .tp-actions{width:100%;justify-content:stretch}.tp-page .tp-actions .btn{flex:1}.tp-page .tp-content{padding:14px}.tp-page .dataTables_wrapper{padding:10px}.tp-page .dataTables_wrapper .dataTables_length,.tp-page .dataTables_wrapper .dataTables_filter{float:none!important;text-align:left!important;margin-bottom:10px}.tp-page .dataTables_wrapper .dt-buttons{gap:5px}.tp-page .dataTables_wrapper .dt-button{flex:1 1 auto;text-align:center}.tp-modal-dialog{max-width:calc(100vw - 1.5rem)}}
    @media(max-width:390px){.tp-page .dataTables_wrapper .dt-buttons{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}.tp-page .dataTables_wrapper .dt-button{width:100%}}

    .tp-page table.dataTable th:nth-child(1),.tp-page table.dataTable td:nth-child(1){width:68px;min-width:68px}.tp-page table.dataTable th:nth-child(4),.tp-page table.dataTable td:nth-child(4){width:96px;min-width:96px;max-width:110px}
    body:has(.tp-page) .modal-backdrop{z-index:1990!important}

    @media (min-width: 992px) {
        .tp-modal-dialog {
            width: min(1100px, calc(100vw - 4rem));
            margin-top: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .tp-modal-content {
            height: min(780px, calc(100vh - 3rem));
            max-height: min(780px, calc(100vh - 3rem));
        }

        .tp-modal-body {
            padding-bottom: 1rem;
        }
    }
</style>
@endsection

<div class="row tp-page">
    <div class="col-12">
        <div class="card tp-shell">
            <div class="card-header tp-toolbar">
                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                    <div>
                        <p class="tp-eyebrow">MASTER DATA</p><h4 class="tp-title">Data Tenaga Pendidik</h4>
                        <p class="tp-subtitle">Kelola data tenaga pendidik, status kepegawaian, dan penugasan.</p>
                    </div>
                    <div class="d-flex flex-wrap gap-2 tp-actions">
                        <a href="{{ route('tenaga-pendidik.submissions') }}" class="btn btn-outline-primary">
                            <i class="bx bx-task me-1"></i> Pengajuan
                            @if(isset($submissions) && $submissions->whereIn('status', ['menunggu_review', 'perlu_perbaikan'])->count())
                                <span class="badge rounded-pill bg-danger ms-1">{{ $submissions->whereIn('status', ['menunggu_review', 'perlu_perbaikan'])->count() }}</span>
                            @endif
                        </a>
                        @if(in_array($userRole, ['super_admin', 'pengurus'], true))
                            <div class="dropdown">
                                <button class="btn btn-outline-success dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="bx bx-dots-horizontal-rounded me-1"></i> Aksi Lainnya
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                    <li><h6 class="dropdown-header">Ekspor Data</h6></li>
                                    <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#modalExportSekolah"><i class="bx bx-spreadsheet me-2"></i> Export Excel per Sekolah</button></li>
                                    <li><a href="{{ route('tenaga-pendidik.export-complete') }}" class="dropdown-item"><i class="bx bx-download me-2"></i> Download Data Lengkap</a></li>
                                    <li><a href="{{ route('tenaga-pendidik.export-school-summary') }}" class="dropdown-item"><i class="bx bx-download me-2"></i> Download Rekap Sekolah</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#modalImportTP"><i class="bx bx-upload me-2"></i> Import Data TP</button></li>
                                </ul>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
            <div class="card-body tp-content">
                <div class="alert tp-info mb-3">
                    <div class="d-flex flex-column flex-lg-row justify-content-between gap-2">
                        <div>
                            <strong>Export data lengkap</strong><br>
                            <span class="text-muted small">File berisi semua tenaga pendidik yang Anda akses, diurutkan berdasarkan SCOD, dan memakai format tanggal Indonesia.</span>
                        </div>
                        <div class="text-muted small">
                            Pencarian, urut, dan paging diproses di server.
                        </div>
                    </div>
                </div>

                @if(isset($submissions) && $submissions->isNotEmpty())
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div><h6 class="mb-1">Pengajuan Tenaga Pendidik</h6><small class="text-muted">Alur pengajuan dan review akun baru.</small></div>
                                <span class="badge bg-light text-dark">{{ $submissions->count() }} pengajuan</span>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead><tr><th>Nama</th><th>Madrasah</th><th>Pengaju</th><th>Status</th><th>Catatan</th><th>Aksi</th></tr></thead>
                                    <tbody>
                                    @foreach($submissions as $submission)
                                        @php($payload = $submission->payload ?? [])
                                        <tr>
                                            <td><strong>{{ $payload['nama'] ?? '-' }}</strong><br><small class="text-muted">{{ $payload['email'] ?? '-' }}</small></td>
                                            <td>{{ optional($submission->madrasah)->name ?: '-' }}</td>
                                            <td>{{ optional($submission->submitter)->name ?: '-' }}</td>
                                            <td><span class="badge bg-{{ $submission->status === 'disetujui' ? 'success' : ($submission->status === 'perlu_perbaikan' ? 'warning text-dark' : 'info') }}">{{ str_replace('_', ' ', ucfirst($submission->status)) }}</span></td>
                                            <td class="small">{{ $submission->review_note ?: '-' }}</td>
                                            <td class="text-nowrap">
                                                @if($isSuperAdmin && $submission->status !== 'disetujui')
                                                    <form method="POST" action="{{ route('tenaga-pendidik.submissions.approve', $submission) }}" class="d-inline">@csrf<button class="btn btn-sm btn-success" onclick="return confirm('Approve pengajuan ini?')"><i class="bx bx-check"></i> Approve</button></form>
                                                    <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectSubmission{{ $submission->id }}"><i class="bx bx-x"></i> Minta Perbaikan</button>
                                                @elseif($userRole === 'admin' && $submission->status === 'perlu_perbaikan')
                                                    <form method="POST" action="{{ route('tenaga-pendidik.submissions.resubmit', $submission) }}" class="d-inline">@csrf<input type="hidden" name="review_note" value="Perbaikan telah dilakukan dan data diajukan kembali."><button class="btn btn-sm btn-primary"><i class="bx bx-refresh"></i> Ajukan Ulang</button></form>
                                                @endif
                                            </td>
                                        </tr>
                                        @if($isSuperAdmin && $submission->status !== 'disetujui')
                                            <div class="modal fade" id="rejectSubmission{{ $submission->id }}" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><form method="POST" action="{{ route('tenaga-pendidik.submissions.reject', $submission) }}">@csrf<div class="modal-header"><h5 class="modal-title">Minta Perbaikan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><p class="small text-muted">Berikan catatan yang harus diperbaiki oleh admin sekolah.</p><textarea name="review_note" class="form-control" rows="4" required></textarea></div><div class="modal-footer"><button type="submit" class="btn btn-danger">Kirim Catatan</button></div></form></div></div></div>
                                        @endif
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                @endif

        <div class="table-panel"><div class="table-responsive">
            <table class="table table-bordered dt-responsive w-100" id="datatable-buttons">
                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        {{-- <th>Foto</th> --}}
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Nuist ID</th>
                        <th>Kartanu</th>
                        <th>NUPTK</th>
                        <th>Pendidikan Terakhir</th>
                        <th>Madrasah</th>
                        <th>Status Kepegawaian</th>
                        <th>TMT</th>
                        <th>Ketugasan</th>
                        <th>Mengajar</th>
                        <th>Alamat</th>
                        @if($isSuperAdmin)<th>Token QR</th><th>QR ID</th>@endif
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
            </div></div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalExportSekolah" tabindex="-1" aria-labelledby="modalExportSekolahLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('tenaga-pendidik.export-by-school') }}" method="GET">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="modalExportSekolahLabel">Export Data GTK per Sekolah</h5>
                        <p class="text-muted small mb-0">File mengikuti data hasil Pendataan GTK, termasuk nama dan gelar.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <label for="export_madrasah_id" class="form-label fw-semibold">Sekolah/Madrasah</label>
                    <select name="madrasah_id" id="export_madrasah_id" class="form-select" required>
                        <option value="">-- Pilih Sekolah/Madrasah --</option>
                        @foreach($madrasahs as $madrasah)
                            <option value="{{ $madrasah->id }}" @selected($userRole === 'admin' && (int) auth()->user()->madrasah_id === (int) $madrasah->id)>
                                {{ $madrasah->scod ? $madrasah->scod . ' - ' : '' }}{{ $madrasah->name }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text">Data diurutkan dengan kepala sekolah lebih dahulu, kemudian berdasarkan nama.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">
                        <i class="bx bx-download me-1"></i> Download Excel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@if($isSuperAdmin)
<div class="modal fade" id="modalQrTP" tabindex="-1">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">QR Identitas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <img id="qrIdImg" src="" alt="QR Identitas" class="img-fluid mb-2" style="max-width:240px;background:#fff">
                <div class="fw-semibold" id="qrIdName"></div>
                <div class="text-muted small" id="qrIdNumber"></div>
            </div>
            <div class="modal-footer">
                <a id="qrIdDownload" class="btn btn-primary" href="#" download>Unduh QR</a>
            </div>
        </div>
    </div>
</div>
@endif

<div class="modal fade" id="modalViewTP" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detail Tenaga Pendidik</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-4">
                    <img id="view_tp_avatar" src="" alt="Foto tenaga pendidik" class="rounded-circle border-3 border-primary mb-3 d-none" width="120" height="120" style="object-fit: cover;">
                    <div id="view_tp_avatar_placeholder" class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 120px; height: 120px;">
                        <i class="bx bx-user text-muted" style="font-size: 3rem;"></i>
                    </div>
                    <h4 class="mb-1" id="view_tp_name">-</h4>
                    <p class="text-muted mb-0" id="view_tp_email">-</p>
                    <small class="text-primary fw-bold" id="view_tp_nuist_id">NUist ID: -</small>
                </div>

                <div class="card border-0 bg-light mb-3">
                    <div class="card-header bg-white border-bottom-0">
                        <h6 class="mb-0 text-primary">
                            <i class="bx bx-user-circle me-2"></i>Informasi Pribadi
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">Tempat Lahir</label>
                                <p class="mb-0" id="view_tp_tempat_lahir">-</p>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">Tanggal Lahir</label>
                                <p class="mb-0" id="view_tp_tanggal_lahir">-</p>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">No HP</label>
                                <p class="mb-0" id="view_tp_no_hp">-</p>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">Kartu NU</label>
                                <p class="mb-0" id="view_tp_kartanu">-</p>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-bold text-muted small">Alamat</label>
                                <p class="mb-0" id="view_tp_alamat">-</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 bg-light mb-3">
                    <div class="card-header bg-white border-bottom-0">
                        <h6 class="mb-0 text-primary">
                            <i class="bx bx-briefcase me-2"></i>Informasi Kepegawaian
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">NIP Ma'arif</label>
                                <p class="mb-0" id="view_tp_nip">-</p>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">NUPTK</label>
                                <p class="mb-0" id="view_tp_nuptk">-</p>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">NPK</label>
                                <p class="mb-0" id="view_tp_npk">-</p>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">Status Kepegawaian</label>
                                <p class="mb-0" id="view_tp_status_kepegawaian">-</p>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">TMT</label>
                                <p class="mb-0" id="view_tp_tmt">-</p>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">Ketugasan</label>
                                <p class="mb-0" id="view_tp_ketugasan">-</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 bg-light mb-3">
                    <div class="card-header bg-white border-bottom-0">
                        <h6 class="mb-0 text-primary">
                            <i class="bx bx-graduation me-2"></i>Informasi Pendidikan
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">Pendidikan Terakhir</label>
                                <p class="mb-0" id="view_tp_pendidikan_terakhir">-</p>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">Tahun Lulus</label>
                                <p class="mb-0" id="view_tp_tahun_lulus">-</p>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">Program Studi</label>
                                <p class="mb-0" id="view_tp_program_studi">-</p>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">Mengajar</label>
                                <p class="mb-0" id="view_tp_mengajar">-</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 bg-light mb-0">
                    <div class="card-header bg-white border-bottom-0">
                        <h6 class="mb-0 text-primary">
                            <i class="bx bx-building me-2"></i>Informasi Penugasan
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">Madrasah Utama</label>
                                <p class="mb-0" id="view_tp_madrasah">-</p>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">Pemenuhan Beban Kerja Lain</label>
                                <p class="mb-0" id="view_tp_beban_kerja">-</p>
                            </div>
                            <div class="col-12 d-none" id="view_tp_madrasah_tambahan_wrapper">
                                <label class="form-label fw-bold text-muted small">Madrasah Tambahan</label>
                                <p class="mb-0" id="view_tp_madrasah_tambahan">-</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalEditTP" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable tp-modal-dialog">
        <div class="modal-content tp-modal-content">
            <form id="editTenagaPendidikForm" method="POST" enctype="multipart/form-data" class="tp-modal-form">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title mb-1">Edit Tenaga Pendidik</h5>
                        <p class="text-muted mb-0 small">Perubahan disimpan ke data user yang dipilih.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body tp-modal-body">
                    <div class="row g-4">
                        <div class="col-lg-6">
                            <div class="tp-form-section">
                                <div class="tp-form-section-title">
                                    <i class="bx bx-lock-alt text-primary"></i>
                                    <span>Akun & Penugasan</span>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">Nama Lengkap</label>
                                        <input type="text" name="nama" id="edit_nama" class="form-control" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">Email</label>
                                        <input type="email" name="email" id="edit_email" class="form-control" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">Password (Kosongkan jika tidak diubah)</label>
                                        <input type="password" name="password" id="edit_password" class="form-control">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">Madrasah</label>
                                        @if($userRole === 'super_admin')
                                            <select name="madrasah_id" id="edit_madrasah_id" class="form-control">
                                                <option value="">-- Pilih Madrasah --</option>
                                                @foreach($madrasahs as $madrasah)
                                                    <option value="{{ $madrasah->id }}">{{ $madrasah->name }}</option>
                                                @endforeach
                                            </select>
                                        @else
                                            <input type="text" id="edit_madrasah_name" class="form-control" readonly>
                                            <input type="hidden" name="madrasah_id" id="edit_madrasah_id">
                                        @endif
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">Status Kepegawaian</label>
                                        <select name="status_kepegawaian_id" id="edit_status_kepegawaian_id" class="form-control">
                                            <option value="">-- Pilih Status Kepegawaian --</option>
                                            @foreach($statusKepegawaian as $status)
                                                <option value="{{ $status->id }}">{{ $status->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">Ketugasan</label>
                                        <select name="ketugasan" id="edit_ketugasan" class="form-control">
                                            <option value="">-- Pilih Ketugasan --</option>
                                            <option value="tenaga pendidik">Tenaga Pendidik</option>
                                            <option value="penjaga sekolah">Penjaga Sekolah</option>
                                            <option value="kepala madrasah/sekolah">Kepala Madrasah/Sekolah</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">Mengajar</label>
                                        <input type="text" name="mengajar" id="edit_mengajar" class="form-control">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">TMT</label>
                                        <input type="date" name="tmt" id="edit_tmt" class="form-control">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="tp-form-section">
                                <div class="tp-form-section-title">
                                    <i class="bx bx-user text-primary"></i>
                                    <span>Profil Pribadi</span>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">Tempat Lahir</label>
                                        <input type="text" name="tempat_lahir" id="edit_tempat_lahir" class="form-control">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">Tanggal Lahir</label>
                                        <input type="date" name="tanggal_lahir" id="edit_tanggal_lahir" class="form-control">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">No HP</label>
                                        <input type="text" name="no_hp" id="edit_no_hp" class="form-control">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">Kartu NU</label>
                                        <input type="text" name="kartanu" id="edit_kartanu" class="form-control">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label tp-form-label">Alamat</label>
                                        <textarea name="alamat" id="edit_alamat" class="form-control" rows="4"></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="tp-form-section">
                                <div class="tp-form-section-title">
                                    <i class="bx bx-id-card text-primary"></i>
                                    <span>Data Kepegawaian</span>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">NIP Ma'arif</label>
                                        <input type="text" name="nip" id="edit_nip" class="form-control">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">NUPTK</label>
                                        <input type="text" name="nuptk" id="edit_nuptk" class="form-control">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">NPK</label>
                                        <input type="text" name="npk" id="edit_npk" class="form-control">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">Pemenuhan Beban Kerja di Sekolah/Madrasah Lain</label>
                                        <select name="pemenuhan_beban_kerja_lain" id="edit_pemenuhan_beban_kerja_lain" class="form-control">
                                            <option value="">-- Pilih --</option>
                                            <option value="1">Iya</option>
                                            <option value="0">Tidak</option>
                                        </select>
                                    </div>
                                    <div class="col-12 d-none" id="edit_madrasah_tambahan_container">
                                        <label class="form-label tp-form-label">Madrasah Tambahan</label>
                                        <select name="madrasah_id_tambahan" id="edit_madrasah_id_tambahan" class="form-control">
                                            <option value="">-- Pilih Madrasah --</option>
                                            @foreach($madrasahs as $madrasah)
                                                <option value="{{ $madrasah->id }}">{{ $madrasah->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="tp-form-section">
                                <div class="tp-form-section-title">
                                    <i class="bx bx-book-content text-primary"></i>
                                    <span>Pendidikan & Lampiran</span>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">Pendidikan Terakhir</label>
                                        <input type="text" name="pendidikan_terakhir" id="edit_pendidikan_terakhir" class="form-control">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">Tahun Lulus</label>
                                        <input type="number" name="tahun_lulus" id="edit_tahun_lulus" class="form-control">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label tp-form-label">Program Studi</label>
                                        <input type="text" name="program_studi" id="edit_program_studi" class="form-control">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label tp-form-label">Foto Profile</label>
                                        <input type="file" name="avatar" id="edit_avatar" class="form-control">
                                        <small class="text-muted">Opsional, boleh dikosongkan.</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambahTP" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable tp-modal-dialog">
        <div class="modal-content tp-modal-content">
            <form action="{{ route('tenaga-pendidik.store') }}" method="POST" enctype="multipart/form-data" class="tp-modal-form">
                @csrf
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title mb-1">Tambah Tenaga Pendidik</h5>
                        <p class="text-muted mb-0 small">Lengkapi data utama tenaga pendidik. Struktur field tetap sama sehingga proses simpan tidak berubah.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body tp-modal-body">
                    <div class="tp-form-hint mb-4">
                        <div class="d-flex flex-column flex-lg-row justify-content-between gap-2">
                            <div>
                                <div class="fw-semibold text-primary mb-1">Informasi wajib</div>
                                <div class="text-muted small">Nama, email, dan password wajib diisi. Data lainnya bisa dilengkapi sekarang atau nanti.</div>
                            </div>
                            <div class="text-muted small">
                                <i class="bx bx-shield-quarter me-1"></i>
                                Pengiriman data tetap memakai endpoint dan field yang sama seperti sebelumnya.
                            </div>
                        </div>
                    </div>

                    <div class="row g-4">
                        <div class="col-lg-6">
                            <div class="tp-form-section">
                                <div class="tp-form-section-title">
                                    <i class="bx bx-lock-alt text-primary"></i>
                                    <span>Akun & Penugasan</span>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">Nama Lengkap</label>
                                        <input type="text" name="nama" class="form-control" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">Email</label>
                                        <input type="email" name="email" class="form-control" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">Password</label>
                                        <input type="password" name="password" class="form-control" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">Madrasah</label>
                                        <select name="madrasah_id" class="form-control">
                                            <option value="">-- Pilih Madrasah --</option>
                                            @foreach($madrasahs as $madrasah)
                                                <option value="{{ $madrasah->id }}">{{ $madrasah->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">Status Kepegawaian</label>
                                        <select name="status_kepegawaian_id" class="form-control">
                                            <option value="">-- Pilih Status Kepegawaian --</option>
                                            @foreach($statusKepegawaian as $status)
                                                <option value="{{ $status->id }}">{{ $status->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">Ketugasan</label>
                                        <select name="ketugasan" class="form-control">
                                            <option value="">-- Pilih Ketugasan --</option>
                                            <option value="tenaga pendidik">Tenaga Pendidik</option>
                                            <option value="penjaga sekolah">Penjaga Sekolah</option>
                                            <option value="kepala madrasah/sekolah">Kepala Madrasah/Sekolah</option>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">Mengajar</label>
                                        <input type="text" name="mengajar" class="form-control">
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">TMT</label>
                                        <input type="date" name="tmt" class="form-control">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="tp-form-section">
                                <div class="tp-form-section-title">
                                    <i class="bx bx-user text-primary"></i>
                                    <span>Profil Pribadi</span>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">Tempat Lahir</label>
                                        <input type="text" name="tempat_lahir" class="form-control">
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">Tanggal Lahir</label>
                                        <input type="date" name="tanggal_lahir" class="form-control">
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">No HP</label>
                                        <input type="text" name="no_hp" class="form-control">
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">Kartu NU</label>
                                        <input type="text" name="kartanu" class="form-control">
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label tp-form-label">Alamat</label>
                                        <textarea name="alamat" class="form-control" rows="4"></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="tp-form-section">
                                <div class="tp-form-section-title">
                                    <i class="bx bx-id-card text-primary"></i>
                                    <span>Data Kepegawaian</span>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">NIP Ma'arif</label>
                                        <input type="text" name="nip" class="form-control">
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">NUPTK</label>
                                        <input type="text" name="nuptk" class="form-control">
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">NPK</label>
                                        <input type="text" name="npk" class="form-control">
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">Pemenuhan Beban Kerja di Sekolah/Madrasah Lain</label>
                                        <select name="pemenuhan_beban_kerja_lain" id="pemenuhan_beban_kerja_lain_add" class="form-control">
                                            <option value="">-- Pilih --</option>
                                            <option value="1">Iya</option>
                                            <option value="0">Tidak</option>
                                        </select>
                                    </div>

                                    <div class="col-12" id="madrasah_tambahan_add_container" style="display: none;">
                                        <label class="form-label tp-form-label">Madrasah Tambahan</label>
                                        <select name="madrasah_id_tambahan" class="form-control">
                                            <option value="">-- Pilih Madrasah --</option>
                                            @foreach($madrasahs as $madrasah)
                                                <option value="{{ $madrasah->id }}">{{ $madrasah->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="tp-form-section">
                                <div class="tp-form-section-title">
                                    <i class="bx bx-book-content text-primary"></i>
                                    <span>Pendidikan & Lampiran</span>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">Pendidikan Terakhir</label>
                                        <input type="text" name="pendidikan_terakhir" class="form-control">
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label tp-form-label">Tahun Lulus</label>
                                        <input type="number" name="tahun_lulus" class="form-control">
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label tp-form-label">Program Studi</label>
                                        <input type="text" name="program_studi" class="form-control">
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label tp-form-label">Foto Profile</label>
                                        <input type="file" name="avatar" class="form-control">
                                        <small class="text-muted">Opsional, boleh dikosongkan.</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@else
<div class="alert alert-danger text-center">
    <h4>Akses Ditolak</h4>
    <p>Anda tidak memiliki izin untuk mengakses halaman ini.</p>
</div>
@endif

<!-- Modal Import -->
<div class="modal fade" id="modalImportTP" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" style="max-height: 90vh; overflow-y: auto;">
        <form action="{{ route('tenaga-pendidik.import') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bx bx-upload me-2"></i>Import Data Tenaga Pendidik
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="file" class="form-label">
                                    <i class="bx bx-file me-1"></i>Pilih File Excel (.xlsx, .xls, .csv)
                                </label>
                                <input type="file" name="file" id="file" class="form-control" accept=".xlsx,.xls,.csv" required>
                            </div>

                            <div class="alert alert-info">
                                <strong><i class="bx bx-info-circle me-1"></i>Catatan Penting:</strong>
                                <ul class="mb-0 mt-2">
                                    <li>File Excel HARUS memiliki baris header dengan nama kolom yang sesuai</li>
                                    <li>Password akan dibuat otomatis menggunakan NIP (jika ada) atau default 'nuist123'</li>
                                    <li>Email harus unik dan belum terdaftar</li>
                                    <li>Gunakan ID numerik untuk madrasah_id dan status_kepegawaian_id</li>
                                    <li><strong>PERUBAHAN BARU:</strong> Kolom 'ketugasan' menggunakan enum: 'tenaga pendidik' atau 'kepala madrasah/sekolah'</li>
                                    <li><strong>PERUBAHAN BARU:</strong> Kolom 'mengajar' wajib diisi</li>
                                </ul>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="card border-primary">
                                <div class="card-header bg-primary text-white">
                                    <h6 class="mb-0"><i class="bx bx-download me-1"></i>Template & Panduan</h6>
                                </div>
                                <div class="card-body p-3">
                                    <div class="d-grid gap-2">
                                        <a href="{{ asset('template/tenaga_pendidik_template.xlsx') }}"
                                           class="btn btn-outline-primary btn-sm" download>
                                            <i class="bx bx-download me-1"></i>Download Template Excel
                                        </a>
                                        <a href="{{ asset('template/tenaga_pendidik_template.csv') }}"
                                           class="btn btn-outline-success btn-sm" download>
                                            <i class="bx bx-user me-1"></i>Download Template CSV
                                        </a>
                                        {{-- <a href="{{ asset('template/tenaga_pendidik_kepala_madrasah.csv') }}"
                                           class="btn btn-outline-danger btn-sm" download>
                                            <i class="bx bx-crown me-1"></i>Download Template CSV Kepala Sekolah
                                        </a> --}}
                                        <a href="{{ asset('template/tenaga_pendidik_import_structure.txt') }}"
                                           class="btn btn-outline-info btn-sm" target="_blank">
                                            <i class="bx bx-file-blank me-1"></i>Lihat Struktur Data
                                        </a>
                                        {{-- <a href="{{ asset('template/tenaga_pendidik_template.csv') }}"
                                           class="btn btn-outline-success btn-sm" download>
                                            <i class="bx bx-data me-1"></i>Download Template CSV Kosong
                                        </a>
                                        <a href="{{ asset('template/tenaga_pendidik_contoh.csv') }}"
                                           class="btn btn-outline-warning btn-sm" download>
                                            <i class="bx bx-file me-1"></i>Download Contoh Data Guru
                                        </a>
                                        <a href="{{ asset('template/tenaga_pendidik_kepala_madrasah.csv') }}"
                                           class="btn btn-outline-danger btn-sm" download>
                                            <i class="bx bx-crown me-1"></i>Download Contoh Data Kepala Sekolah
                                        </a> --}}
                                        <a href="{{ asset('template/panduan_import_tenaga_pendidik.txt') }}"
                                           class="btn btn-outline-secondary btn-sm" target="_blank">
                                            <i class="bx bx-book me-1"></i>Baca Panduan Lengkap
                                        </a>
                                    </div>

                                    <hr class="my-3">

                                    <div class="text-muted small">
                                        <strong>Kolom Wajib:</strong><br>
                                        nama, email, tempat_lahir, tanggal_lahir, no_hp, kartanu, nip, nuptk, madrasah_id, pendidikan_terakhir, tahun_lulus, program_studi, status_kepegawaian_id, tmt, ketugasan, mengajar, alamat<br>
                                        <strong>Kolom Opsional:</strong><br>
                                        npk, pemenuhan_beban_kerja_lain, madrasah_id_tambahan
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mt-3">
                        <div class="col-12">
                            <div class="card border-warning">
                                <div class="card-header bg-warning text-dark">
                                    <h6 class="mb-0"><i class="bx bx-list-ul me-1"></i>Referensi ID</h6>
                                </div>
                                <div class="card-body p-3">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <strong>ID Madrasah (Contoh):</strong>
                                            <div class="small text-muted mt-1">
                                                10 - SMA Ma'arif 1 Sleman<br>
                                                16 - SMK Ma'arif 1 Sleman<br>
                                                23 - SMK Ma'arif 1 Yogyakarta<br>
                                                <em>...dan lainnya (lihat struktur data lengkap)</em>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <strong>ID Status Kepegawaian:</strong>
                                            <div class="small text-muted mt-1">
                                                1 - PNS Sertifikasi<br>
                                                3 - GTY Sertifikasi<br>
                                                5 - GTY Non Sertifikasi<br>
                                                6 - GTT<br>
                                                <em>...dan lainnya (lihat struktur data lengkap)</em>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bx bx-x me-1"></i>Batal
                    </button>
                    <button type="submit" class="btn btn-success">
                        <i class="bx bx-upload me-1"></i>Import Data
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

@endsection

@section('script')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('build/libs/datatables.net/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('build/libs/datatables.net-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('build/libs/datatables.net-buttons/js/dataTables.buttons.min.js') }}"></script>
    <script src="{{ asset('build/libs/datatables.net-buttons-bs4/js/buttons.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('build/libs/jszip/jszip.min.js') }}"></script>
    <script src="{{ asset('build/libs/pdfmake/build/pdfmake.min.js') }}"></script>
    <script src="{{ asset('build/libs/pdfmake/build/vfs_fonts.js') }}"></script>
    <script src="{{ asset('build/libs/datatables.net-buttons/js/buttons.html5.min.js') }}"></script>
    <script src="{{ asset('build/libs/datatables.net-buttons/js/buttons.print.min.js') }}"></script>
    <script src="{{ asset('build/libs/datatables.net-buttons/js/buttons.colVis.min.js') }}"></script>
    <script src="{{ asset('build/libs/datatables.net-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('build/libs/datatables.net-responsive-bs4/js/responsive.bootstrap4.min.js') }}"></script>

    <script>
        $(document).ready(function () {
            const userRole = @json($userRole);
            const isSuperAdmin = @json($userRole === 'super_admin');
            const editModal = new bootstrap.Modal(document.getElementById('modalEditTP'));
            const viewModal = new bootstrap.Modal(document.getElementById('modalViewTP'));
            const rowDataMap = {};

            const toText = (value, fallback = '-') => {
                return value === null || value === undefined || value === '' ? fallback : value;
            };

            const toggleEditMadrasahTambahan = () => {
                const value = $('#edit_pemenuhan_beban_kerja_lain').val();
                $('#edit_madrasah_tambahan_container').toggleClass('d-none', value !== '1');
            };

            const fillViewModal = (data) => {
                $('#view_tp_name').text(toText(data.name));
                $('#view_tp_email').text(toText(data.email));
                $('#view_tp_nuist_id').text(`NUist ID: ${toText(data.nuist_id)}`);
                $('#view_tp_tempat_lahir').text(toText(data.tempat_lahir));
                $('#view_tp_tanggal_lahir').text(toText(data.tanggal_lahir_display));
                $('#view_tp_no_hp').text(toText(data.no_hp));
                $('#view_tp_kartanu').text(toText(data.kartanu));
                $('#view_tp_alamat').text(toText(data.alamat));
                $('#view_tp_nip').text(toText(data.nip));
                $('#view_tp_nuptk').text(toText(data.nuptk));
                $('#view_tp_npk').text(toText(data.npk));
                $('#view_tp_status_kepegawaian').text(toText(data.status_kepegawaian_name));
                $('#view_tp_tmt').text(toText(data.tmt_display));
                $('#view_tp_ketugasan').text(toText(data.ketugasan));
                $('#view_tp_pendidikan_terakhir').text(toText(data.pendidikan_terakhir));
                $('#view_tp_tahun_lulus').text(toText(data.tahun_lulus));
                $('#view_tp_program_studi').text(toText(data.program_studi));
                $('#view_tp_mengajar').text(toText(data.mengajar));
                $('#view_tp_madrasah').text(toText(data.madrasah_name));
                $('#view_tp_beban_kerja').text(toText(data.pemenuhan_beban_kerja_lain_label));

                const hasMadrasahTambahan = data.pemenuhan_beban_kerja_lain_label === 'Ya' && data.madrasah_tambahan_name;
                $('#view_tp_madrasah_tambahan_wrapper').toggleClass('d-none', !hasMadrasahTambahan);
                $('#view_tp_madrasah_tambahan').text(toText(data.madrasah_tambahan_name));

                if (data.avatar_url) {
                    $('#view_tp_avatar').attr('src', data.avatar_url).removeClass('d-none');
                    $('#view_tp_avatar_placeholder').addClass('d-none');
                } else {
                    $('#view_tp_avatar').attr('src', '').addClass('d-none');
                    $('#view_tp_avatar_placeholder').removeClass('d-none');
                }
            };

            const fillEditModal = (data) => {
                const updateUrl = @json(route('tenaga-pendidik.update', '__ID__')).replace('__ID__', data.id);

                $('#editTenagaPendidikForm').attr('action', updateUrl);
                $('#edit_nama').val(data.name || '');
                $('#edit_email').val(data.email || '');
                $('#edit_password').val('');
                $('#edit_tempat_lahir').val(data.tempat_lahir || '');
                $('#edit_tanggal_lahir').val(data.tanggal_lahir_form || '');
                $('#edit_no_hp').val(data.no_hp || '');
                $('#edit_kartanu').val(data.kartanu || '');
                $('#edit_nip').val(data.nip || '');
                $('#edit_nuptk').val(data.nuptk || '');
                $('#edit_npk').val(data.npk || '');
                $('#edit_status_kepegawaian_id').val(data.status_kepegawaian_id || '');
                $('#edit_tmt').val(data.tmt_form || '');
                $('#edit_pendidikan_terakhir').val(data.pendidikan_terakhir || '');
                $('#edit_tahun_lulus').val(data.tahun_lulus || '');
                $('#edit_program_studi').val(data.program_studi || '');
                $('#edit_ketugasan').val(data.ketugasan || '');
                $('#edit_mengajar').val(data.mengajar || '');
                $('#edit_alamat').val(data.alamat || '');
                $('#edit_pemenuhan_beban_kerja_lain').val(
                    data.pemenuhan_beban_kerja_lain === 1 || data.pemenuhan_beban_kerja_lain === '1' ? '1' : '0'
                );
                $('#edit_madrasah_id_tambahan').val(data.madrasah_id_tambahan || '');

                if (isSuperAdmin) {
                    $('#edit_madrasah_id').val(data.madrasah_id || '');
                } else {
                    $('#edit_madrasah_name').val(data.madrasah_name || '-');
                    $('#edit_madrasah_id').val(data.madrasah_id || '');
                }

                toggleEditMadrasahTambahan();
            };

            @if(session('success'))
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: @json(session('success')),
                    confirmButtonColor: '#0e8549'
                });
            @endif

            @if(session('error'))
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    text: @json(session('error')),
                    confirmButtonColor: '#d33'
                });
            @endif

            let table = $("#datatable-buttons").DataTable({
                processing: true,
                serverSide: true,
                responsive: true,
                lengthChange: true,
                autoWidth: false,
                deferRender: true,
                pageLength: 25,
                ajax: "{{ route('tenaga-pendidik.data') }}",
                order: [[7, 'asc'], [1, 'asc']],
                columns: [
                    { data: 'DT_RowIndex', name: 'DT_RowIndex', searchable: false, orderable: false },
                    { data: 'nama_dengan_gelar', name: 'users.name' },
                    { data: 'email', name: 'users.email' },
                    { data: 'nuist_id', name: 'users.nuist_id' },
                    { data: 'kartanu', name: 'users.kartanu' },
                    { data: 'nuptk', name: 'users.nuptk' },
                    { data: 'pendidikan_terakhir', name: 'users.pendidikan_terakhir' },
                    { data: 'madrasah_name', name: 'madrasahs.name' },
                    { data: 'status_kepegawaian_name', name: 'status_kepegawaian.name' },
                    { data: 'tmt_display', name: 'users.tmt' },
                    { data: 'ketugasan', name: 'users.ketugasan' },
                    { data: 'mengajar', name: 'users.mengajar' },
                    { data: 'alamat', name: 'users.alamat' },
                    ...(isSuperAdmin ? [{ data: 'qr_token_display', name: 'users.qr_token', searchable: false, orderable: false, render: (v) => v && v !== '-' ? '<code>' + v + '</code>' : '-' }, { data: 'qr', name: 'qr', searchable: false, orderable: false }] : []),
                    { data: 'action', name: 'action', searchable: false, orderable: false }
                ],
                buttons: ["copy", "excel", "pdf", "print", "colvis"],
                language: {
                    emptyTable: 'Belum ada data tenaga pendidik.',
                    processing: 'Memuat data...'
                }
            });

            table.buttons().container()
                .appendTo('#datatable-buttons_wrapper .col-md-6:eq(0)');

            table.on('xhr.dt', function (e, settings, json) {
                Object.keys(rowDataMap).forEach((key) => delete rowDataMap[key]);

                (json.data || []).forEach((item) => {
                    rowDataMap[item.id] = item;
                });
            });

            $(document).on('click', '.show-qr-btn', function () {
                const data = rowDataMap[$(this).data('id')];
                const qrUrl = $(this).find('img').attr('src');
                if (!data || !qrUrl) {
                    return;
                }

                $('#qrIdImg').attr('src', qrUrl);
                $('#qrIdName').text(data.nama_dengan_gelar || data.name || '');
                $('#qrIdNumber').text(data.qr_token_display || data.nuist_id || '');
                $('#qrIdDownload').attr({
                    href: qrUrl,
                    download: 'qr-' + (data.qr_token_display || data.nuist_id || data.id) + '.svg'
                });
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalQrTP')).show();
            });

            $(document).on('click', '.view-tenaga-pendidik-btn', function () {
                const data = rowDataMap[$(this).data('id')];
                if (!data) {
                    return;
                }

                fillViewModal(data);
                viewModal.show();
            });

            $(document).on('click', '.edit-tenaga-pendidik-btn', function () {
                const data = rowDataMap[$(this).data('id')];
                if (!data) {
                    return;
                }

                fillEditModal(data);
                editModal.show();
            });

            $(document).on('click', '.delete-tenaga-pendidik-btn', function () {
                const teacherId = $(this).data('id');
                const teacherName = $(this).data('name') || 'data ini';
                const deleteUrl = @json(route('tenaga-pendidik.destroy', '__ID__')).replace('__ID__', teacherId);

                Swal.fire({
                    title: 'Hapus tenaga pendidik?',
                    text: `Data ${teacherName} akan dihapus permanen.`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Ya, hapus',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (!result.isConfirmed) {
                        return;
                    }

                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = deleteUrl;
                    form.innerHTML = `
                        <input type="hidden" name="_token" value="{{ csrf_token() }}">
                        <input type="hidden" name="_method" value="DELETE">
                    `;
                    document.body.appendChild(form);
                    form.submit();
                });
            });

            $('#pemenuhan_beban_kerja_lain_add').change(function() {
                if ($(this).val() == '1') {
                    $('#madrasah_tambahan_add_container').show();
                } else {
                    $('#madrasah_tambahan_add_container').hide();
                }
            });
            $('#edit_pemenuhan_beban_kerja_lain').change(toggleEditMadrasahTambahan);
        });
    </script>
@endsection
