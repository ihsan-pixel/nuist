@extends('smart-event.layout')
@section('smart-event-content')
<header class="se-head">
    <div><h1 class="se-title">Dashboard</h1><p>Kondisi persiapan event yang sedang berjalan.</p></div>
    @if(auth()->user()->role === 'super_admin')<a class="btn btn-success" href="{{ route('smart-event.events.create') }}"><i class="mdi mdi-plus" aria-hidden="true"></i>Buat event</a>@endif
</header>

@if($active)
    <section class="se-surface mb-3">
        <div class="se-panel-body d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                @include('smart-event.partials.status', ['status' => $active->status])
                <h2 class="h4 mt-1 mb-1">{{ $active->name }}</h2>
                <div class="small text-muted">{{ $active->organizer ?: 'Penyelenggara belum diisi' }} · {{ $active->start_at?->format('d M Y, H:i') ?: 'Tanggal belum diatur' }}{{ $active->location_name ? ' · '.$active->location_name : '' }}</div>
            </div>
            <div class="se-actions">
                @if($active->allows(auth()->user(), 'participants.manage'))<a class="btn btn-success" href="{{ route('smart-event.registration.desk', $active) }}"><i class="mdi mdi-qrcode-scan" aria-hidden="true"></i>Meja registrasi</a>@endif
                @if($active->allows(auth()->user(), 'event.manage'))<a class="btn btn-outline-secondary" href="{{ route('smart-event.events.show', $active) }}">Detail event</a>@endif
            </div>
        </div>
    </section>
    <dl class="se-strip mb-4">
        <div><dt>Peserta</dt><dd>{{ number_format($active->participants_count) }}</dd></div>
        <div><dt>Sudah datang</dt><dd>{{ number_format($active->registrations()->count()) }} <small>dari {{ number_format($active->participants_count) }}</small></dd></div>
        <div><dt>Kartu dibuat</dt><dd>{{ number_format($active->cards_count) }}</dd></div>
        <div><dt>Kategori</dt><dd>{{ number_format($active->categories_count) }}</dd></div>
    </dl>
@else
    <div class="se-surface se-panel-body mb-4" role="status"><strong>Belum ada event aktif.</strong> <span class="text-muted">Terbitkan sebuah event untuk mulai menyiapkan peserta dan kartu.</span></div>
@endif

<section class="se-surface">
    <div class="se-panel-head"><h2>Event terbaru</h2><a href="{{ route('smart-event.events.index') }}" class="small">Lihat semua ({{ $events->count() }})</a></div>
    @if($events->isEmpty())
        <div class="se-panel-body text-muted">Belum ada data event.</div>
    @else
        <div class="table-responsive"><table class="table">
            <thead><tr><th>Nama event</th><th>Status</th><th>Tanggal</th><th class="text-end">Peserta</th></tr></thead>
            <tbody>
            @foreach($events->take(5) as $item)
                <tr>
                    <td><a class="fw-semibold text-dark" href="{{ route('smart-event.events.show', $item) }}">{{ $item->name }}</a><div class="small text-muted">{{ $item->organizer ?: '—' }}</div></td>
                    <td>@include('smart-event.partials.status', ['status' => $item->status])</td>
                    <td class="text-nowrap">{{ $item->start_at?->format('d M Y') ?: '—' }}</td>
                    <td class="text-end">{{ number_format($item->participants_count) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
</section>
@endsection
