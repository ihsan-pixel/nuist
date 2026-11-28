@extends('layouts.master')
@section('title', 'VA Number Siswa')
@section('css')
<style>
.bendahara-page{--b-ink:#102d28;--b-muted:#6b7b75;--b-line:#e5eee9;--b-teal:#004b4c;--b-green:#0e8549;--b-gold:#efaa0c;background:radial-gradient(circle at 100% 0,rgba(239,170,12,.12),transparent 28%),linear-gradient(180deg,#f7fbf9 0%,#eef5f2 100%);border-radius:24px;padding:4px 0 24px}
.bendahara-page .card{border:1px solid rgba(255,255,255,.88);border-radius:20px;background:rgba(255,255,255,.78);backdrop-filter:blur(16px);box-shadow:0 14px 36px rgba(16,45,40,.09);overflow:hidden}
.bendahara-page .card-body{padding:24px}
.bendahara-page h5{color:var(--b-ink);font-weight:800}
.bendahara-page .form-control,.bendahara-page .form-select{border-color:#dce7e2;border-radius:12px;min-height:44px;background:rgba(255,255,255,.86)}
.bendahara-page .form-control:focus,.bendahara-page .form-select:focus{border-color:rgba(14,133,73,.45);box-shadow:0 0 0 .2rem rgba(14,133,73,.12)}
.bendahara-page .btn{border-radius:11px;font-weight:700;transition:transform .18s ease,box-shadow .18s ease}
.bendahara-page .btn:hover{transform:translateY(-1px);box-shadow:0 8px 18px rgba(16,45,40,.12)}
.bendahara-page .btn-primary{border:0;background:linear-gradient(135deg,var(--b-teal),var(--b-green))}
.bendahara-page .table-responsive{border-radius:16px;overflow-x:auto}
.bendahara-page table{margin-bottom:0}
.bendahara-page thead th{background:linear-gradient(135deg,#edf7f2,#f8fbfa);border-bottom:1px solid var(--b-line);color:var(--b-ink);font-size:.76rem;text-transform:uppercase;letter-spacing:.04em;white-space:nowrap}
.bendahara-page tbody td{border-color:#edf2ef;color:#465a54;vertical-align:middle}
.bendahara-page tbody tr:hover{background:rgba(14,133,73,.035)}
.bendahara-page .alert{border:1px solid rgba(255,255,255,.9);border-radius:14px;background:rgba(255,255,255,.72);box-shadow:0 8px 22px rgba(16,45,40,.05)}
@media(max-width:767.98px){.bendahara-page .card-body{padding:18px}.bendahara-page{border-radius:16px}}
</style>
@endsection
@section('content')
<div class="bendahara-page">
@component('components.breadcrumb') @slot('li_1') SPP Siswa @endslot @slot('title') VA Number Siswa @endslot @endcomponent
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="row g-4">
    <div class="col-lg-4"><div class="card"><div class="card-body"><h5>Tambah VA Siswa</h5><p class="text-muted small">Nomor tagihan, nominal, periode, dan pembayaran akan ditambahkan pada tahap berikutnya.</p>
        <form method="POST" action="{{ route('spp-siswa.va-number.store') }}">@csrf
            @if(!$restricted)<label class="form-label">Sekolah/Madrasah</label><select name="madrasah_id" class="form-select mb-3" required><option value="">Pilih sekolah</option>@foreach($madrasahs as $m)<option value="{{ $m->id }}" @selected($madrasahId == $m->id)>{{ $m->scod }} - {{ $m->name }}</option>@endforeach</select>@else<input type="hidden" name="madrasah_id" value="{{ $madrasahId }}">@endif
            <label class="form-label">Siswa</label><select name="siswa_id" class="form-select mb-3" required><option value="">Pilih siswa</option>@foreach($students as $s)<option value="{{ $s->id }}">{{ $s->nisn }} - {{ $s->nama_lengkap }}</option>@endforeach</select>
            <label class="form-label">Kode BNI</label><input name="kode_bni" class="form-control mb-3" placeholder="Contoh: 46064">
            <label class="form-label">VA Number</label><input name="virtual_account" class="form-control mb-3" inputmode="numeric" required placeholder="Nomor VA dari BNI">
            <button class="btn btn-primary w-100">Simpan VA</button>
        </form></div></div></div>
    <div class="col-lg-8"><div class="card"><div class="card-body"><h5>VA Number Siswa</h5><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Sekolah</th><th>Siswa</th><th>Kode BNI</th><th>VA Number</th><th></th></tr></thead><tbody>@forelse($vas as $va)<tr><td>{{ $va->madrasah->scod ?? '-' }}</td><td>{{ $va->siswa->nama_lengkap ?? '-' }}<small class="d-block text-muted">{{ $va->siswa->nisn ?? '-' }}</small></td><td>{{ $va->kode_bni ?: '-' }}</td><td class="fw-semibold">{{ $va->virtual_account }}</td><td><form method="POST" action="{{ route('spp-siswa.va-number.destroy', $va) }}" onsubmit="return confirm('Hapus VA ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Hapus</button></form></td></tr>@empty<tr><td colspan="5" class="text-center text-muted">Belum ada VA siswa.</td></tr>@endforelse</tbody></table></div>{{ $vas->links() }}</div></div></div>
</div>
@endsection
