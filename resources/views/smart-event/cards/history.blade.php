@extends('smart-event.layout')
@section('smart-event-content')
<div class="se-head"><div><a href="{{ route('smart-event.cards.index',$event) }}" class="small">← Smart ID Card</a><h1 class="h3 se-title mt-2 mb-1">Riwayat kartu</h1><p class="text-muted mb-0">{{ $card->participant?->full_name }} · {{ $card->card_number }}</p></div></div>
<div class="se-surface p-3"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Waktu</th><th>Aksi</th><th>Petugas</th><th>Detail</th></tr></thead><tbody>@forelse($history as $item)<tr><td>{{ $item->created_at?->format('d M Y H:i:s') }}</td><td class="fw-semibold">{{ $item->action }}</td><td>{{ $item->user?->name ?: 'System' }}</td><td class="small text-muted">{{ collect($item->metadata ?: [])->except(['token','raw_token'])->toJson() }}</td></tr>@empty<tr><td colspan="4" class="text-center py-4 text-muted">Belum ada riwayat kartu.</td></tr>@endforelse</tbody></table></div></div>
@endsection
