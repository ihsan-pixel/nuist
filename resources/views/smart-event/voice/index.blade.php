@extends('smart-event.layout')
@section('smart-event-content')
<div class="se-head">
    <div><h1 class="se-title">Suara</h1><p>{{ number_format($withoutAudio) }} peserta belum punya rekaman nama.</p></div>
    <a class="btn btn-outline-secondary" href="{{ route('smart-event.voice.texts', $event) }}"><i class="bx bx-download" aria-hidden="true"></i> Unduh daftar teks</a>
</div>

<section class="se-surface mb-3">
    <div class="se-panel-head"><h2>1. Kalimat pembuka (opsional, cukup sekali)</h2><span class="small text-muted">Bila kosong, suara bawaan mengucapkannya sebelum rekaman nama.</span></div>
    <div class="table-responsive"><table class="table">
        <thead><tr><th>Dipakai saat</th><th>Teks untuk ElevenLabs</th><th>Rekaman</th><th>Unggah MP3</th></tr></thead>
        <tbody>
        @foreach($phrases as $kind => [$label, $text])
            @php($path = data_get($event->settings, 'voice_clips.'.$kind))
            <tr>
                <td class="fw-semibold text-nowrap">{{ $label }}</td>
                <td>{{ $text }}</td>
                <td>@if($path)<audio controls preload="none" src="/storage/{{ $path }}" style="height:32px;max-width:220px"></audio>@else<span class="text-muted">Belum ada</span>@endif</td>
                <td>
                    <form method="post" action="{{ route('smart-event.voice.phrase', [$event, $kind]) }}" enctype="multipart/form-data" class="d-flex gap-1">@csrf
                        <input type="file" class="form-control form-control-sm" name="audio" accept=".mp3,audio/mpeg" aria-label="MP3 {{ $label }}">
                        <button class="btn btn-sm btn-success">Simpan</button>
                        @if($path)<button class="btn btn-sm btn-outline-danger" name="remove" value="1">Hapus</button>@endif
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
</section>

<section class="se-surface se-panel-body mb-3">
    <h2 class="h5 mb-2">2. Unggah nama sekaligus</h2>
    <p class="small text-muted">Beri nama file sesuai nomor peserta, misalnya <strong>{{ $participants->first()?->participant_number ?? 'SE-00001' }}.mp3</strong>, lalu pilih semua file sekaligus.</p>
    <form id="bulk-form" data-url="{{ route('smart-event.voice.bulk', $event, false) }}">@csrf
        <input type="file" class="form-control" id="bulk-files" accept=".mp3,audio/mpeg" multiple aria-label="Pilih banyak file MP3">
    </form>
    <div class="small mt-2" id="bulk-status" role="status"></div>
    <ul class="small text-danger mb-0" id="bulk-errors"></ul>
</section>

<section class="se-surface">
    <div class="se-panel-head">
        <h2>3. Nama per peserta</h2>
        <form method="get" class="d-flex gap-1"><input class="form-control form-control-sm" name="q" value="{{ request('q') }}" placeholder="Cari nama atau nomor" aria-label="Cari peserta"><button class="btn btn-sm btn-outline-secondary">Cari</button></form>
    </div>
    <div class="table-responsive"><table class="table">
        <thead><tr><th>Nomor</th><th>Nama</th><th>Rekaman</th><th>Unggah MP3</th></tr></thead>
        <tbody>
        @forelse($participants as $participant)
            <tr>
                <td class="text-nowrap">{{ $participant->participant_number }}</td>
                <td style="min-width:200px">
                    <span class="fw-semibold">{{ $participant->called_name }}</span>
                    <button type="button" class="btn btn-sm btn-link p-0 ms-1" data-copy="{{ $participant->called_name }}">Salin</button>
                </td>
                <td>@if($participant->name_audio_path)<audio controls preload="none" src="{{ $participant->name_audio_url }}" style="height:32px;max-width:200px"></audio>@else<span class="text-muted">Belum ada</span>@endif</td>
                <td>
                    <form method="post" action="{{ route('smart-event.voice.participant', [$event, $participant]) }}" enctype="multipart/form-data" class="d-flex gap-1">@csrf
                        <input type="file" class="form-control form-control-sm" name="audio" accept=".mp3,audio/mpeg" aria-label="MP3 nama {{ $participant->full_name }}" style="min-width:180px">
                        <button class="btn btn-sm btn-success">Simpan</button>
                        @if($participant->name_audio_path)<button class="btn btn-sm btn-outline-danger" name="remove" value="1">Hapus</button>@endif
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="text-center py-4 text-muted">Peserta tidak ditemukan.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</section>
{{ $participants->links() }}

<script>
(() => {
    document.querySelectorAll('[data-copy]').forEach(button => button.addEventListener('click', async () => {
        await navigator.clipboard.writeText(button.dataset.copy);
        button.textContent = 'Tersalin';
    }));

    const form = document.getElementById('bulk-form');
    const status = document.getElementById('bulk-status');
    const errors = document.getElementById('bulk-errors');
    document.getElementById('bulk-files').addEventListener('change', async event => {
        const files = [...event.target.files];
        let saved = 0;
        errors.replaceChildren();
        for (const [index, file] of files.entries()) {
            status.textContent = 'Mengunggah ' + (index + 1) + ' dari ' + files.length + '…';
            const body = new FormData();
            body.append('_token', form._token.value);
            body.append('audio', file);
            try {
                const response = await fetch(form.dataset.url, { method: 'POST', headers: { Accept: 'application/json' }, body });
                if (!response.ok) throw new Error((await response.json()).message || 'Gagal diunggah.');
                saved++;
            } catch (error) {
                const item = document.createElement('li');
                item.textContent = file.name + ': ' + error.message;
                errors.appendChild(item);
            }
        }
        status.innerHTML = '';
        status.append(saved + ' dari ' + files.length + ' file tersimpan. ');
        const reload = document.createElement('a');
        reload.href = location.href;
        reload.textContent = 'Muat ulang daftar';
        status.append(reload);
    });
})();
</script>
@endsection
