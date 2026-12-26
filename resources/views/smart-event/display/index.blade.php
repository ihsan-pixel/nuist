@extends('smart-event.layout')
@section('smart-event-content')
<div class="se-head">
    <div><h1 class="se-title">Display</h1><p>Perangkat yang menampilkan sambutan dan status koneksinya.</p></div>
    <a class="btn btn-outline-secondary" href="{{ route('smart-event.welcome.screen', $event) }}" target="_blank">Lihat layar sambutan</a>
</div>

<section class="se-surface se-panel-body mb-3">
    @php($logos = array_values(data_get($event->settings, 'screen_logos', [])))
    <h2 class="h5 mb-1">Logo di layar sambutan</h2>
    <p class="small text-muted">Maksimal 8 logo (PNG, JPG, atau WEBP, 2 MB per file). Tampil berurutan dari kiri. PNG berlatar transparan paling rapi.</p>
    @if($errors->hasAny(['logos', 'logos.*']))<div class="alert alert-danger" role="alert">{{ $errors->first('logos') ?: $errors->first('logos.*') }}</div>@endif
    <form method="post" action="{{ route('smart-event.logos.store', $event) }}" enctype="multipart/form-data" class="d-flex flex-wrap gap-2">@csrf
        <input type="file" class="form-control w-auto flex-grow-1" name="logos[]" accept=".png,.jpg,.jpeg,.webp" multiple required aria-label="Pilih file logo">
        <button class="btn btn-success">Unggah logo</button>
    </form>
    @if($logos)
        <div class="d-flex flex-wrap gap-3 mt-3">
            @foreach($logos as $index => $path)
                <div class="border rounded p-2 text-center" style="width:150px">
                    <img src="/storage/{{ $path }}" alt="Logo {{ $index + 1 }}" class="bg-white rounded" style="width:100%;height:80px;object-fit:contain">
                    <div class="d-flex justify-content-center gap-1 mt-2">
                        @if($index > 0)<form method="post" action="{{ route('smart-event.logos.up', [$event, $index]) }}">@csrf<button class="btn btn-sm btn-outline-secondary" title="Geser ke kiri" aria-label="Geser logo {{ $index + 1 }} ke kiri"><i class="bx bx-left-arrow-alt" aria-hidden="true"></i></button></form>@endif
                        <form method="post" action="{{ route('smart-event.logos.destroy', [$event, $index]) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Hapus</button></form>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <p class="small text-muted mt-2 mb-0">Belum ada. Layar memakai logo event.</p>
    @endif
</section>

<section class="se-surface se-panel-body mb-3">
    <h2 class="h5 mb-3">Hubungkan layar baru</h2>
    <form id="pair-form" class="row g-2 align-items-end" data-url="{{ route('smart-event.displays.register', $event, false) }}">
        @csrf
        <div class="col-md-5"><label class="form-label" for="pair-name">Nama layar</label><input class="form-control" id="pair-name" name="name" maxlength="120" placeholder="Layar pintu masuk" required></div>
        <div class="col-md-5"><label class="form-label" for="pair-location">Lokasi (opsional)</label><input class="form-control" id="pair-location" name="location" maxlength="120"></div>
        <div class="col-md-2"><button class="btn btn-success w-100">Buat link</button></div>
    </form>
    <div class="alert alert-success mt-3 mb-0" id="pair-result" hidden>
        <label class="form-label" for="pair-link">Buka link ini di perangkat layar (perangkat harus sudah login). Link hanya ditampilkan sekali.</label>
        <div class="input-group"><input class="form-control" id="pair-link" readonly><button class="btn btn-outline-secondary" type="button" id="pair-copy">Salin</button><a class="btn btn-success" id="pair-open" target="_blank">Buka di sini</a></div>
        <a class="d-inline-block mt-2" href="{{ route('smart-event.displays.index', $event) }}">Selesai, muat ulang daftar</a>
    </div>
    <div class="alert alert-danger mt-3 mb-0" id="pair-error" role="alert" hidden>Link gagal dibuat. Muat ulang halaman lalu coba lagi.</div>
</section>

@if($errors->has('audience'))<div class="alert alert-danger" role="alert">{{ $errors->first('audience') }}</div>@endif
<section class="se-surface">
    <div class="table-responsive"><table class="table align-middle">
        <thead><tr><th>Display</th><th>Lokasi</th><th>Status</th><th>Menampilkan</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
        @forelse($displays as $display)
            @php($online = $display->is_active && $display->last_seen_at && $display->last_seen_at->gt(now()->subMinutes(2)))
            <tr>
                <td class="fw-semibold">{{ $display->name }}</td>
                <td>{{ $display->location ?: '—' }}</td>
                <td><span class="badge {{ $online ? 'bg-success' : 'bg-secondary' }}">{{ ! $display->is_active ? 'Dicabut' : ($online ? 'Online' : 'Offline') }}</span></td>
                <td>
                    @if($display->is_active && auth()->user()->role === 'super_admin')
                        <form method="post" action="{{ route('smart-event.displays.settings', [$event, $display]) }}" class="d-flex flex-wrap align-items-center gap-3">@csrf
                            @foreach(\App\Models\SmartEventDisplay::AUDIENCES as $value => $label)
                                <label class="form-check mb-0"><input class="form-check-input" type="checkbox" name="audience[]" value="{{ $value }}" @checked(in_array($value, $display->audience(), true))> <span class="form-check-label">{{ $label }}</span></label>
                            @endforeach
                            <select class="form-select form-select-sm w-auto" name="scan" aria-label="Cara scan di layar {{ $display->name }}">@foreach(\App\Models\SmartEventDisplay::SCAN_MODES as $value => $label)<option value="{{ $value }}" @selected($display->scanMode() === $value)>{{ $label }}</option>@endforeach</select>
                            <label class="form-check form-switch mb-0"><input class="form-check-input" type="checkbox" name="list" value="1" @checked($display->showsAttendanceList())> <span class="form-check-label">Daftar Hadir</span></label>
                            <label class="form-check form-switch mb-0"><input class="form-check-input" type="checkbox" name="sound" value="1" @checked(! $display->is_muted)> <span class="form-check-label">Bunyi</span></label>
                            <button class="btn btn-sm btn-success">Simpan</button>
                        </form>
                    @else
                        {{ $display->audienceLabel() }}<div class="small text-muted">{{ $display->is_muted ? 'Senyap' : 'Berbunyi' }} · {{ \App\Models\SmartEventDisplay::SCAN_MODES[$display->scanMode()] }}</div>
                    @endif
                </td>
                <td class="text-end">
                    @if($display->is_active)
                        <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                            <button class="btn btn-sm btn-outline-secondary" type="button" data-rotate="{{ route('smart-event.displays.rotate', [$event, $display], false) }}">Link baru</button>
                            <form method="post" action="{{ route('smart-event.displays.revoke', [$event, $display]) }}">@csrf<button class="btn btn-sm btn-outline-danger">Cabut akses</button></form>
                        </div>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada layar terhubung.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</section>
<script>
(() => {
    const $ = id => document.getElementById(id);
    const form = $('pair-form');
    const screenUrl = {{ \Illuminate\Support\Js::from(route('smart-event.welcome.screen', $event, false)) }};
    const request = async (url, body) => {
        $('pair-error').hidden = true;
        const response = await fetch(url, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': form._token.value }, body });
        if (!response.ok) { $('pair-error').hidden = false; return; }
        const link = location.origin + screenUrl + '#pair=' + (await response.json()).pairing_token;
        $('pair-link').value = link;
        $('pair-open').href = link;
        $('pair-result').hidden = false;
        $('pair-result').scrollIntoView({ block: 'nearest' });
    };
    form.addEventListener('submit', event => {
        event.preventDefault();
        const body = new FormData(form);
        body.set('display_identifier', 'layar-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 8));
        request(form.dataset.url, body);
    });
    document.querySelectorAll('[data-rotate]').forEach(button => button.addEventListener('click', () => request(button.dataset.rotate)));
    $('pair-copy').addEventListener('click', () => { $('pair-link').select(); document.execCommand('copy'); $('pair-copy').textContent = 'Tersalin'; });
})();
</script>
@endsection
