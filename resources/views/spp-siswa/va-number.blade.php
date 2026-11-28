@extends('layouts.master')
@section('title', 'VA Number Siswa')
@section('content')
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
