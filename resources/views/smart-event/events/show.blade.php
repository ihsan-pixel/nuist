@extends('smart-event.layout')
@section('smart-event-content')
<header class="se-head">
    <div>
        @include('smart-event.partials.status', ['status' => $event->status])
        <h1 class="se-title mt-1">{{ $event->name }}</h1>
        <p>{{ $event->organizer ?: 'Penyelenggara belum diisi' }} · {{ $event->location_name ?: 'Lokasi belum diisi' }}</p>
    </div>
    <div class="se-actions">
        @if($event->status === 'draft')<form method="post" action="{{ route('smart-event.events.status', [$event, 'published']) }}">@csrf<button class="btn btn-success">Terbitkan event</button></form>
        @elseif($event->status === 'published')<form method="post" action="{{ route('smart-event.events.status', [$event, 'ongoing']) }}">@csrf<button class="btn btn-success">Mulai acara</button></form>
        @elseif($event->status === 'ongoing')<form method="post" action="{{ route('smart-event.events.status', [$event, 'completed']) }}" onsubmit="return confirm('Selesaikan event ini? Kartu tidak bisa dipindai lagi.')">@csrf<button class="btn btn-success">Selesaikan event</button></form>
        @elseif($event->status === 'completed')<form method="post" action="{{ route('smart-event.events.status', [$event, 'ongoing']) }}">@csrf<button class="btn btn-outline-success">Buka kembali</button></form>@endif
        <form method="post" action="{{ route('smart-event.cards.generate', $event) }}">@csrf<button class="btn btn-outline-secondary">Buat kartu yang belum ada</button></form>
        <a class="btn btn-outline-secondary" href="{{ route('smart-event.events.edit', $event) }}">Edit</a>
        @include('smart-event.events._archive-actions')
    </div>
</header>

<dl class="se-strip mb-4">
    <div><dt>Peserta</dt><dd>{{ number_format($event->participants_count) }}</dd></div>
    <div><dt>Kategori</dt><dd>{{ number_format($event->categories_count) }}</dd></div>
    <div><dt>Kartu dibuat</dt><dd>{{ number_format($event->cards_count) }}</dd></div>
</dl>

<div class="row g-3">
    <div class="col-lg-7"><section class="se-surface h-100">
        <div class="se-panel-head"><h2>Rincian event</h2></div>
        <ul class="se-list">
            <li><span class="text-muted">Mulai</span><span class="text-end">{{ $event->start_at?->format('d M Y, H:i') ?: 'Belum diatur' }}</span></li>
            <li><span class="text-muted">Selesai</span><span class="text-end">{{ $event->end_at?->format('d M Y, H:i') ?: 'Belum diatur' }}</span></li>
            <li><span class="text-muted">Zona waktu</span><span class="text-end">{{ $event->timezone }}</span></li>
            <li><span class="text-muted">Tagline</span><span class="text-end">{{ $event->tagline ?: 'Belum diatur' }}</span></li>
            <li><span class="text-muted">Deskripsi</span><span class="text-end">{{ $event->description ?: 'Belum ada deskripsi' }}</span></li>
        </ul>
    </section></div>
    <div class="col-lg-5"><section class="se-surface h-100">
        <div class="se-panel-head"><h2>Aktivitas terbaru</h2></div>
        <ul class="se-list">
            @forelse($recent as $activity)
                <li><span>{{ str_replace(['event.', 'participant.', 'category.', 'cards.'], '', $activity->action) }}<br><small>{{ $activity->user?->name ?: 'Sistem' }}</small></span><small>{{ $activity->created_at->format('d M, H:i') }}</small></li>
            @empty
                <li class="text-muted">Belum ada aktivitas.</li>
            @endforelse
        </ul>
    </section></div>
</div>
@endsection
