{{-- Tombol Hapus (ke arsip) atau Pulihkan, khusus super admin. --}}
@if(auth()->user()->role === 'super_admin')
    @if($event->status === 'archived')
        <form method="post" action="{{ route('smart-event.events.restore', $event) }}" class="d-inline">@csrf<button class="btn btn-outline-success {{ $size ?? '' }}">Pulihkan</button></form>
    @else
        <form method="post" action="{{ route('smart-event.events.destroy', $event) }}" class="d-inline" onsubmit="return confirm({{ \Illuminate\Support\Js::from('Hapus event "'.$event->name.'"? Data peserta, kartu, dan presensi tetap tersimpan di Arsip dan bisa dipulihkan.') }})">@csrf @method('DELETE')<button class="btn btn-outline-danger {{ $size ?? '' }}">Hapus</button></form>
    @endif
@endif
