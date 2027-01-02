@extends('smart-event.layout')
@section('smart-event-content')
<div class="se-head"><div><a href="{{ route('smart-event.events.show',$event) }}" class="small text-decoration-none">← {{ $event->name }}</a><h1 class="h3 se-title mt-2 mb-1">Data Peserta</h1><p class="text-muted mb-0">{{ number_format($participants->total()) }} peserta dalam event ini.</p></div><div class="se-actions"><details class="se-menu"><summary class="btn btn-outline-secondary">Ekspor &amp; template <i class="mdi mdi-chevron-down" aria-hidden="true"></i></summary><div class="se-menu-list"><a href="{{ route('smart-event.participants.export',[$event,'xlsx'=>1]) }}">Export XLSX</a><a href="{{ route('smart-event.participants.export',$event) }}">Export CSV</a><a href="{{ route('smart-event.participants.template',$event) }}">Template XLSX</a><a href="{{ route('smart-event.participants.template-csv',$event) }}">Template CSV</a></div></details>@if($event->allows(auth()->user(), 'event.manage'))<form method="post" action="{{ route('smart-event.participants.renumber',$event) }}" data-se-confirm data-title="Susun ulang nomor?" data-text="Semua nomor peserta dan nomor kartu diganti sesuai kategori (contoh VIP-01) tanpa mengubah urutannya. QR tetap berlaku, tetapi kartu yang sudah dicetak masih memuat nomor lama." data-button="Ya, susun ulang">@csrf<button class="btn btn-outline-secondary">Nomori ulang</button></form>@endif<a class="btn btn-success" href="{{ route('smart-event.participants.create',$event) }}"><i class="mdi mdi-plus" aria-hidden="true"></i>Tambah peserta</a></div></div>
@php
    $activeCategory = (string) request('category_id');
    // Pindah kategori mempertahankan pencarian/filter lain dan kembali ke halaman 1.
    $categoryUrl = fn ($id) => route('smart-event.participants.index', [$event] + array_filter(array_merge(request()->only(['q', 'is_vip', 'card_status']), ['category_id' => $id]), fn ($value) => $value !== null && $value !== ''));
    $pills = collect([['', 'Semua', $totalParticipants]])
        ->concat($categories->map(fn ($category) => [(string) $category->id, $category->name, $category->participants_count]))
        ->when($uncategorized, fn ($items) => $items->push(['none', 'Tanpa kategori', $uncategorized]));
@endphp
<nav class="se-category-slider mb-3" aria-label="Filter kategori peserta">
    @foreach($pills as [$id, $label, $count])
        <a href="{{ $categoryUrl($id) }}" class="btn btn-sm {{ $activeCategory === $id ? 'btn-success active' : 'btn-outline-secondary' }}" @if($activeCategory === $id) aria-current="true" @endif>{{ $label }} <span class="badge bg-light text-dark ms-1">{{ number_format($count) }}</span></a>
    @endforeach
</nav>
<div class="se-surface p-3 mb-3"><form class="row g-2 align-items-end" method="get"><div class="col-lg-6"><label class="form-label" for="q">Cari nama, nomor, instansi</label><input id="q" name="q" class="form-control" value="{{ request('q') }}"></div><input type="hidden" name="category_id" value="{{ request('category_id') }}"><div class="col-md-4 col-lg-2"><label class="form-label" for="is_vip">VIP</label><select id="is_vip" name="is_vip" class="form-select"><option value="">Semua</option><option value="1" @selected(request('is_vip')==='1')>VIP</option><option value="0" @selected(request('is_vip')==='0')>Umum</option></select></div><div class="col-md-4 col-lg-2"><label class="form-label" for="card_status">Kartu</label><select id="card_status" name="card_status" class="form-select"><option value="">Semua</option>@foreach(['generated','printed','distributed','revoked'] as $status)<option value="{{ $status }}" @selected(request('card_status')===$status)>{{ ucfirst($status) }}</option>@endforeach</select></div><div class="col-lg-2 d-flex gap-2"><button class="btn btn-outline-success flex-grow-1">Filter</button><a class="btn btn-light" href="{{ route('smart-event.participants.index',$event) }}">Reset</a></div></form></div>
<details class="se-surface se-disclosure" @if(session('import_report_id') || $errors->has('file')) open @endif><summary>Import dari Excel atau CSV</summary><div class="se-panel-body"><div class="d-flex justify-content-between align-items-center flex-wrap gap-2"><div><p class="small text-muted mb-0">Preview dan validasi dilakukan sebelum data disimpan. File maksimal 5 MB.</p>@if(session('import_report_id'))<a class="small" href="{{ route('smart-event.participants.import.report',[$event,session('import_report_id')]) }}" target="_blank">Buka laporan import terakhir</a>@endif</div><form method="post" enctype="multipart/form-data" action="{{ route('smart-event.participants.import.preview',$event) }}" class="d-flex gap-2 align-items-center">@csrf<input class="form-control" type="file" name="file" accept=".csv,.xls,.xlsx" required aria-label="File peserta"><button class="btn btn-outline-primary">Preview import</button></form></div></div></details>
<div class="se-surface p-3"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Nomor</th><th>Peserta</th><th>Instansi / Jabatan</th><th>Kategori</th><th>Status</th><th>Kartu</th><th class="text-end">Aksi</th></tr></thead><tbody>@forelse($participants as $participant)<tr><td class="text-nowrap">{{ $participant->participant_number }}</td><td><div class="fw-semibold">{{ $participant->full_name }}</div>@if($participant->is_vip)<span class="badge bg-warning-subtle text-warning-emphasis">VIP</span>@endif</td><td>{{ $participant->organization ?: '—' }}<div class="small text-muted">{{ $participant->position ?: '—' }}</div></td><td>{{ $participant->category?->name ?: '—' }}</td><td><span class="badge bg-light text-dark">{{ $participant->status }}</span></td><td>@if($participant->card)<a href="{{ route('smart-event.cards.qr',[$event,$participant->card]) }}" class="small" data-bs-toggle="modal" data-bs-target="#seQrModal" data-qr-name="{{ $participant->full_name }}" data-qr-number="{{ $participant->card->card_number }}">{{ $participant->card->status }}</a>@else<span class="text-muted small">Belum dibuat</span>@endif</td><td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="{{ route('smart-event.participants.edit',[$event,$participant]) }}">Edit</a> <form method="post" action="{{ route('smart-event.participants.destroy',[$event,$participant]) }}" class="d-inline" data-se-confirm data-title="Hapus peserta?" data-text='"{{ $participant->full_name }}" akan dihapus permanen beserta kartu QR, data kehadiran, dan presensi sesinya.' data-button="Ya, hapus">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Hapus</button></form></td></tr>@empty<tr><td colspan="7" class="text-center py-5 text-muted">Belum ada peserta. Tambahkan manual atau gunakan import preview.</td></tr>@endforelse</tbody></table></div><div class="mt-3">{{ $participants->links("pagination::bootstrap-5") }}</div></div>
@include('smart-event.partials.qr-modal')
@endsection

{{-- Pakai section, bukan push: layouts.master merender stack "scripts" dua kali. --}}
@section('script')
<link rel="stylesheet" href="{{ asset('build/libs/sweetalert2/sweetalert2.min.css') }}">
<script src="{{ asset('build/libs/sweetalert2/sweetalert2.min.js') }}"></script>
<script>
// Geser slider kategori agar tombol yang aktif terlihat.
(function () {
    const slider = document.querySelector('.se-category-slider'), active = slider && slider.querySelector('.active');
    if (active) slider.scrollLeft = active.offsetLeft - slider.offsetLeft - 16;
})();
document.querySelectorAll('form[data-se-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
        event.preventDefault();
        Swal.fire({
            customClass: { popup: 'se-swal-popup', confirmButton: 'se-swal-confirm', cancelButton: 'se-swal-cancel' },
            buttonsStyling: false,
            icon: 'warning',
            title: form.dataset.title,
            text: form.dataset.text,
            showCancelButton: true,
            confirmButtonText: form.dataset.button,
            cancelButtonText: 'Batal',
            focusCancel: true,
        }).then(function (result) {
            if (result.isConfirmed) form.submit();
        });
    });
});
</script>
<style>
    .se-swal-popup{border:1px solid rgba(255,255,255,.9)!important;border-radius:22px!important;background:rgba(255,255,255,.92)!important;backdrop-filter:blur(18px);box-shadow:0 20px 60px rgba(32,70,78,.22)!important;color:#192d37!important}
    .se-swal-confirm,.se-swal-cancel{border:0;border-radius:10px;padding:10px 18px;margin:0 4px;font-weight:700;transition:transform .18s ease,box-shadow .18s ease}
    .se-swal-confirm{background:linear-gradient(90deg,#b42318,#ef4444);color:#fff;box-shadow:0 7px 16px rgba(180,35,24,.2)}
    .se-swal-cancel{background:#f1f5f6;color:#52656d}
    .se-swal-confirm:hover,.se-swal-cancel:hover{transform:translateY(-2px);box-shadow:0 8px 18px rgba(32,70,78,.14)}
</style>
@endsection
