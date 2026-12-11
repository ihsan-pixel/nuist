@extends('smart-event.layout')
@section('smart-event-content')
<div class="se-head">
    <div><h1 class="h3 se-title mb-1">Sesi Presensi</h1><p class="text-muted mb-0">Setiap peserta dicatat sekali di tiap sesi. Tanpa sesi, presensi hanya dicatat sekali selama event.</p></div>
    @if($sessions->isNotEmpty())<a class="btn btn-outline-secondary" href="{{ route('smart-event.sessions.export', $event) }}"><i class="bx bx-download" aria-hidden="true"></i> Unduh rekap (CSV)</a>@endif
</div>

@if($sessions->isNotEmpty())
    <div class="alert {{ $active ? 'alert-success' : 'alert-warning' }} d-flex justify-content-between align-items-center flex-wrap gap-2" role="status">
        <span>
            @if($active)Presensi saat ini masuk ke <strong>{{ $active->name }}</strong>{{ $manual ? ' (dipilih manual).' : ' (sesuai jadwal).' }}
            @else<strong>Belum ada sesi yang dibuka.</strong> Kartu tidak bisa dipindai sampai jadwal sesi tiba atau Anda membukanya.@endif
        </span>
        @if($manual)<form method="post" action="{{ route('smart-event.sessions.automatic', $event) }}">@csrf<button class="btn btn-sm btn-outline-secondary">Kembali ke jadwal</button></form>@endif
    </div>
@endif

<section class="se-surface se-panel-body mb-3">
    <h2 class="h5 mb-3">Tambah sesi</h2>
    <form method="post" action="{{ route('smart-event.sessions.store', $event) }}" class="row g-2 align-items-end">@csrf
        <div class="col-lg-4"><label class="form-label" for="session-name">Nama sesi</label><input id="session-name" class="form-control" name="name" maxlength="120" placeholder="Hari 1 - Pembukaan" value="{{ old('name') }}" required></div>
        <div class="col-md-4 col-lg-3"><label class="form-label" for="session-date">Tanggal</label><input id="session-date" type="date" class="form-control" name="date" value="{{ old('date', $event->start_at?->format('Y-m-d')) }}" required></div>
        <div class="col-6 col-md-3 col-lg-2"><label class="form-label" for="session-opens">Presensi dibuka</label><input id="session-opens" type="time" class="form-control" name="opens" value="{{ old('opens') }}" required></div>
        <div class="col-6 col-md-3 col-lg-2"><label class="form-label" for="session-closes">Presensi ditutup</label><input id="session-closes" type="time" class="form-control" name="closes" value="{{ old('closes') }}" required></div>
        <div class="col-md-2 col-lg-1"><button class="btn btn-success w-100">Tambah</button></div>
    </form>
    <p class="small text-muted mt-2 mb-0">Jam memakai zona {{ $timezone }}. Buka presensi lebih awal dari acara, misalnya 07.00 untuk acara pukul 08.00. Untuk acara beberapa hari, tambahkan sesi per tanggal.</p>
</section>

<section class="se-surface">
    <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Sesi</th><th>Jadwal presensi</th><th>Hadir</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
        @forelse($sessions as $session)
            @php($opens = $session->opens_at->copy()->setTimezone($timezone))
            @php($closes = $session->closes_at->copy()->setTimezone($timezone))
            <tr>
                <td class="fw-semibold">{{ $session->name }} @if($active?->id === $session->id)<span class="badge bg-success">Dibuka</span>@endif</td>
                <td class="text-nowrap">{{ $opens->locale('id')->translatedFormat('l, d M Y') }}<div class="small text-muted">{{ $opens->format('H.i') }} – {{ $closes->format('H.i') }}</div></td>
                <td>{{ number_format($session->attendances_count) }} <span class="text-muted">/ {{ number_format($total) }}</span></td>
                <td class="text-end">
                    <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                        @if($active?->id !== $session->id)<form method="post" action="{{ route('smart-event.sessions.activate', [$event, $session]) }}">@csrf<button class="btn btn-sm btn-outline-success">Buka sekarang</button></form>@endif
                        <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#session-{{ $session->id }}">Edit</button>
                        @if(! $session->attendances_count)<form method="post" action="{{ route('smart-event.sessions.destroy', [$event, $session]) }}" onsubmit="return confirm('Hapus sesi ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Hapus</button></form>@endif
                    </div>
                </td>
            </tr>
            <tr class="collapse" id="session-{{ $session->id }}">
                <td colspan="4">
                    <form method="post" action="{{ route('smart-event.sessions.update', [$event, $session]) }}" class="row g-2 align-items-end">@csrf @method('PUT')
                        <div class="col-lg-4"><label class="form-label">Nama sesi</label><input class="form-control" name="name" maxlength="120" value="{{ $session->name }}" required></div>
                        <div class="col-md-4 col-lg-3"><label class="form-label">Tanggal</label><input type="date" class="form-control" name="date" value="{{ $opens->format('Y-m-d') }}" required></div>
                        <div class="col-6 col-md-3 col-lg-2"><label class="form-label">Dibuka</label><input type="time" class="form-control" name="opens" value="{{ $opens->format('H:i') }}" required></div>
                        <div class="col-6 col-md-3 col-lg-2"><label class="form-label">Ditutup</label><input type="time" class="form-control" name="closes" value="{{ $closes->format('H:i') }}" required></div>
                        <div class="col-md-2 col-lg-1"><button class="btn btn-success w-100">Simpan</button></div>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="text-center py-5 text-muted">Belum ada sesi. Tambahkan bila event ini membutuhkan presensi lebih dari satu kali.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</section>
@endsection
