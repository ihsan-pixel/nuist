@extends('layouts.master')
@section('title', 'VA Number Siswa')
@section('content')
@component('components.breadcrumb') @slot('li_1') SPP Siswa @endslot @slot('title') VA Number Siswa @endslot @endcomponent
<div class="card mb-4 overflow-visible"><div class="card-body d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
    <div><h4 class="mb-1">VA Number Siswa</h4><p class="text-muted mb-0">Kelola nomor VA dan Kode BNI siswa sebelum membuat tagihan.</p></div>
    <div class="dropdown"><button class="btn btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="bx bx-layer-plus me-1"></i>Aksi</button><ul class="dropdown-menu dropdown-menu-end shadow-sm"> <li><button class="dropdown-item" type="button" data-bs-toggle="modal" data-bs-target="#addVaModal"><i class="bx bx-plus me-2 text-primary"></i>Tambah VA Siswa</button></li>@if(auth()->user()->role === 'super_admin')<li><button class="dropdown-item" type="button" data-bs-toggle="modal" data-bs-target="#schoolBniCodeModal"><i class="bx bx-buildings me-2 text-success"></i>Input Kode BNI Sekolah</button></li>@endif</ul></div>
</div></div>

<div class="card"><div class="card-body"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Sekolah</th><th>Siswa</th><th>Tingkat</th><th>Kode BNI</th><th>VA Number</th><th></th></tr></thead><tbody>@forelse($vas as $va)<tr><td>{{ $va->madrasah->scod ?? '-' }}</td><td>{{ $va->siswa->nama_lengkap ?? '-' }}<small class="d-block text-muted">{{ $va->siswa->nisn ?? '-' }}</small></td><td>{{ $va->siswa->tingkat ?? '-' }}</td><td>{{ $va->kode_bni ?: '-' }}</td><td class="fw-semibold">{{ $va->virtual_account }}</td><td><form method="POST" action="{{ route('spp-siswa.va-number.destroy', $va) }}" onsubmit="return confirm('Hapus VA ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Hapus</button></form></td></tr>@empty<tr><td colspan="6" class="text-center text-muted py-4">Belum ada VA siswa.</td></tr>@endforelse</tbody></table></div>{{ $vas->links() }}</div></div>

<div class="modal fade" id="addVaModal" tabindex="-1" aria-labelledby="addVaModalLabel" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content"><form method="POST" action="{{ route('spp-siswa.va-number.store') }}">@csrf
    <div class="modal-header"><h5 class="modal-title" id="addVaModalLabel">Tambah VA Siswa</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
    <div class="modal-body"><p class="text-muted small">Nomor tagihan, nominal, periode, dan pembayaran belum diproses pada tahap ini.</p><div class="row g-3">
            @if(!$restricted)<label class="form-label">Sekolah/Madrasah</label><select name="madrasah_id" class="form-select mb-3" required><option value="">Pilih sekolah</option>@foreach($madrasahs as $m)<option value="{{ $m->id }}" @selected($madrasahId == $m->id)>{{ $m->scod }} - {{ $m->name }}</option>@endforeach</select>@else<input type="hidden" name="madrasah_id" value="{{ $madrasahId }}">@endif
            <div class="col-12"> <label class="form-label">Siswa</label><select name="siswa_id" class="form-select" required><option value="">Pilih siswa</option>@foreach($students as $s)<option value="{{ $s->id }}">{{ $s->nisn }} - {{ $s->nama_lengkap }}</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label">Kode BNI</label><input name="kode_bni" class="form-control" placeholder="Contoh: 46064"></div>
            <div class="col-md-6"><label class="form-label">VA Number</label><input name="virtual_account" class="form-control" inputmode="numeric" required placeholder="Nomor VA dari BNI"></div>
    </div></div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan VA</button></div>
</form></div></div></div>
@if(auth()->user()->role === 'super_admin')
<div class="modal fade" id="schoolBniCodeModal" tabindex="-1" aria-labelledby="schoolBniCodeModalLabel" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form method="POST" action="{{ route('spp-siswa.va-number.school-code.store') }}">@csrf
    <div class="modal-header"><h5 class="modal-title" id="schoolBniCodeModalLabel">Input Kode BNI Sekolah</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
    <div class="modal-body"><p class="small text-muted">Kode BNI terdiri dari 5–6 digit.</p><label class="form-label">Sekolah/Madrasah</label><select name="madrasah_id" class="form-select mb-3" required><option value="">Pilih sekolah</option>@foreach($madrasahs as $m)<option value="{{ $m->id }}">{{ $m->scod ?: '-' }} - {{ $m->name }}{{ $m->kode_bni ? ' ('.$m->kode_bni.')' : '' }}</option>@endforeach</select><label class="form-label">Kode BNI</label><input name="kode_bni" class="form-control" inputmode="numeric" pattern="[0-9]{5,6}" maxlength="6" required placeholder="Contoh: 46064"></div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-success">Simpan Kode BNI</button></div>
</form></div></div></div>
@endif
@push('scripts')
<link rel="stylesheet" href="{{ asset('build/libs/sweetalert2/sweetalert2.min.css') }}">
<script src="{{ asset('build/libs/sweetalert2/sweetalert2.min.js') }}"></script>
<style>.bendahara-swal{border-radius:22px!important;background:rgba(255,255,255,.92)!important;backdrop-filter:blur(18px);box-shadow:0 20px 60px rgba(16,45,40,.2)!important;border:1px solid rgba(255,255,255,.95)!important}.bendahara-swal-confirm{border-radius:10px!important;background:linear-gradient(135deg,#004b4c,#0e8549)!important;color:#fff!important;padding:.65rem 1.3rem!important}</style>
<script>document.addEventListener('DOMContentLoaded',()=>{const base={customClass:{popup:'bendahara-swal',confirmButton:'bendahara-swal-confirm'},buttonsStyling:false};@if(session('success'))Swal.fire({...base,icon:'success',title:'Berhasil',text:@json(session('success')),timer:2200,showConfirmButton:false});@elseif($errors->any())Swal.fire({...base,icon:'error',title:'Data belum tersimpan',html:@json(implode('<br>', $errors->all()))});@endif});</script>
@endpush
@endsection
