@extends('smart-event.bare')
@section('smart-event-content')
<link rel="stylesheet" href="{{ asset('css/smart-event-screen.css') }}?v={{ @filemtime(public_path('css/smart-event-screen.css')) }}">
<div class="se-screen" id="sc-welcome" data-state="idle">
    @php($logos = array_values(data_get($event->settings, 'screen_logos', [])))
    <div class="se-bg" aria-hidden="true">
        @if($event->background_path)<div class="se-photo" style="background-image:url('/storage/{{ $event->background_path }}')"></div>@endif
        <div class="se-pattern"></div>
        <span class="se-glow se-glow-a"></span>
        <span class="se-glow se-glow-b"></span>
        @foreach(['se-rosette-a', 'se-rosette-b'] as $position)
            <svg class="se-rosette {{ $position }}" viewBox="-100 -100 200 200">
                @foreach(range(0, 7) as $i)<rect x="-58" y="-58" width="116" height="116" transform="rotate({{ $i * 11.25 }})"/>@endforeach
                <circle r="94"/><circle r="82"/><circle r="40"/>
                @foreach(range(0, 15) as $i)<circle cx="0" cy="-66" r="16" transform="rotate({{ $i * 22.5 }})"/>@endforeach
            </svg>
        @endforeach
        @foreach(range(1, 22) as $i)
            <span class="se-dust" style="--x:{{ ($i * 47) % 100 }}%;--size:{{ 3 + $i % 4 }}px;--time:{{ 16 + ($i * 7) % 17 }}s;--delay:-{{ ($i * 13) % 29 }}s"></span>
        @endforeach
    </div>
    <header class="se-top">
        <div class="se-logos">
            @forelse($logos as $path)
                <img src="/storage/{{ $path }}" alt="Logo {{ $loop->iteration }}" style="--i:{{ $loop->index }}">
            @empty
                <img src="{{ $event->logo_path ? \Illuminate\Support\Facades\Storage::url($event->logo_path) : asset('images/logo-maarif-nu.png') }}" alt="Logo" style="--i:0">
            @endforelse
        </div>
        <div class="se-clock"><strong id="sc-clock">&nbsp;</strong><span id="sc-date"></span></div>
    </header>

    <main class="se-main">
        <section id="sc-idle">
            <p class="se-welcome">Selamat Datang</p>
            <h1>{{ $event->name }}</h1>
            @if($event->tagline)<p class="se-tagline">{{ $event->tagline }}</p>@endif
            <hr class="se-rule">
            <p class="se-hint"><i class="bx bx-qr-scan" aria-hidden="true"></i>Silakan tunjukkan Smart ID Card Anda</p>
            <p class="se-alert" id="sc-unpaired" role="status" hidden>Layar ini belum terhubung, sehingga nama peserta tidak akan muncul. Buat link di menu <strong>Display</strong>, lalu buka link itu di perangkat ini.</p>
        </section>
        <section id="sc-active" role="status" aria-live="polite" hidden>
            <span class="se-burst" aria-hidden="true"></span>
            <p class="se-status"><i class="bx" id="sc-icon" aria-hidden="true"></i><span id="sc-status"></span></p>
            <h2 class="se-name" id="sc-name"></h2>
            <p class="se-meta" id="sc-meta"></p>
            <hr class="se-rule">
            <p class="se-note" id="sc-message"></p>
        </section>
    </main>

    <footer class="se-bottom">
        <span class="se-place">
            <strong>{{ $event->organizer ?: 'LP. Ma\'arif NU PWNU DIY' }}</strong>
            <span id="sc-held" role="status">{{ $event->location_name }}</span>
        </span>
        <span class="se-tools">
            <button type="button" id="sc-activate"><i class="bx bx-volume-mute" aria-hidden="true"></i><span>Aktifkan suara</span></button>
            <button type="button" id="sc-fullscreen"><i class="bx bx-fullscreen" aria-hidden="true"></i><span>Layar penuh</span></button>
        </span>
    </footer>
</div>
<script src="{{ asset('js/smart-event-sound.js') }}?v={{ @filemtime(public_path('js/smart-event-sound.js')) }}"></script>
<script>
(() => {
    const $ = id => document.getElementById(id);
    const storageKey = 'se-display-token-{{ $event->id }}';
    const claimUrl = {{ \Illuminate\Support\Js::from(route('smart-event.welcome.claim', $event, false)) }};
    const ackUrl = {{ \Illuminate\Support\Js::from(route('smart-event.welcome.ack', [$event, 0], false)) }};
    const eventName = {{ \Illuminate\Support\Js::from($event->name) }};
    const location_ = {{ \Illuminate\Support\Js::from($event->location_name) }} || '';
    const timeZone = {{ \Illuminate\Support\Js::from($event->timezone ?: 'Asia/Jakarta') }};
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    // Link pairing membawa kode di bagian "#", yang tidak pernah dikirim ke server.
    const pairing = location.hash.match(/^#pair=([a-f0-9]{64})$/);
    if (pairing) {
        localStorage.setItem(storageKey, pairing[1]);
        history.replaceState(null, '', location.pathname);
    }

    const tick = () => {
        const now = new Date();
        $('sc-clock').textContent = new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit', timeZone }).format(now);
        $('sc-date').textContent = new Intl.DateTimeFormat('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', timeZone }).format(now);
    };
    tick();
    setInterval(tick, 5000);

    let soundReady = false;
    let lastNotice = 0;
    let speaks = false; // Pengaturan layar saat ini membolehkan ucapan presensi.
    if ('BroadcastChannel' in window) {
        const channel = new BroadcastChannel('se-voice-{{ $event->id }}');
        channel.onmessage = event => { if (event.data === 'ask' && soundReady && speaks) channel.postMessage('speaking'); };
    }
    const headers = token => ({ Authorization: 'Bearer ' + token, Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf });
    const icons = { success: 'bx-check', vip: 'bx-star', duplicate: 'bx-time-five', failed: 'bx-x' };
    const sounds = { success: 'success', vip: 'vip', duplicate: 'duplicate', failed: 'error' };

    const idle = () => {
        $('sc-welcome').dataset.state = 'idle';
        $('sc-idle').hidden = false;
        $('sc-active').hidden = true;
    };
    let spokenFor = Promise.resolve(0);
    const present = (kind, { status, name = '', meta = '', message, spoken, clips = [] }, audio) => {
        $('sc-welcome').dataset.state = kind;
        $('sc-icon').className = 'bx ' + icons[kind];
        $('sc-status').textContent = status;
        $('sc-name').textContent = name;
        $('sc-name').hidden = !name;
        $('sc-meta').textContent = meta;
        $('sc-meta').hidden = !meta;
        $('sc-message').textContent = message;
        $('sc-idle').hidden = true;
        $('sc-active').hidden = true;
        void $('sc-active').offsetWidth;
        $('sc-active').hidden = false;
        spokenFor = soundReady && audio.enabled
            ? SmartEventSound.announce(sounds[kind], spoken, { ...audio, clips })
            : Promise.resolve(0);
    };

    const showArrival = data => {
        const person = data.job.participant;
        const name = person.called_name;
        const vip = Boolean(person.is_vip);
        present(vip ? 'vip' : 'success', {
            status: vip ? 'Selamat datang, tamu kehormatan' : 'Presensi berhasil',
            name,
            meta: [person.position, person.organization].filter(Boolean).join(' · '),
            message: 'Selamat mengikuti ' + eventName + '.',
            spoken: (vip ? 'Selamat datang, tamu kehormatan, ' : 'Presensi berhasil, atas nama ') + name,
            clips: data.clips,
        }, data.audio);
        return vip ? 6000 : 4000;
    };

    const showNotice = data => {
        const notice = data.notice;
        lastNotice = notice.id;
        if (notice.kind === 'duplicate') {
            present('duplicate', {
                status: 'Presensi sudah dilakukan',
                name: notice.name,
                message: notice.time ? 'Anda sudah tercatat hadir pukul ' + notice.time + '.' : 'Anda sudah tercatat hadir.',
                spoken: 'Presensi sudah dilakukan, atas nama ' + notice.name,
                clips: notice.clips,
            }, data.audio);
        } else {
            present('failed', {
                status: 'Presensi belum berhasil',
                message: 'Silakan menuju meja registrasi.',
                spoken: 'Presensi belum berhasil. Silakan menuju meja registrasi.',
                clips: notice.clips,
            }, data.audio);
        }
        return 4000;
    };

    const wait_ = duration => new Promise(resolve => setTimeout(resolve, duration));
    // Nama tetap di layar sampai rekaman selesai diputar.
    const hold = minimum => Promise.all([wait_(minimum), spokenFor.then(wait_)]);

    // Satu putaran selesai dulu baru putaran berikutnya, agar nama tidak saling menimpa.
    const poll = async () => {
        let wait = 700;
        try {
            const token = localStorage.getItem(storageKey);
            $('sc-unpaired').hidden = Boolean(token);
            if (!token) { speaks = false; return idle(); }
            const response = await fetch(claimUrl, { method: 'POST', headers: headers(token) });
            if (response.status === 419) return location.reload();
            if (response.status === 403) { localStorage.removeItem(storageKey); return idle(); }
            if (!response.ok) { speaks = false; return; }
            const data = await response.json();
            speaks = data.audio.enabled && !data.state.paused && data.state.mode !== 'idle';
            $('sc-welcome').classList.toggle('is-compact', data.state.mode === 'compact');
            $('sc-held').textContent = data.state.paused ? 'Antrean dijeda' : (data.state.mode === 'idle' ? 'Mode diam' : location_);
            if (data.job) {
                await hold(showArrival(data));
                await fetch(ackUrl.replace('/jobs/0/', '/jobs/' + data.job.id + '/'), { method: 'POST', headers: headers(token), body: JSON.stringify({ status: 'completed', claim_token: data.claim_token }) });
                wait = 300;
            } else if (data.notice && data.notice.id > lastNotice) {
                await hold(showNotice(data));
                wait = 300;
            } else {
                idle();
            }
        } catch (error) {
            speaks = false;
            idle();
        } finally {
            setTimeout(poll, wait);
        }
    };

    $('sc-activate').onclick = () => {
        soundReady = true;
        SmartEventSound.unlock();
        SmartEventSound.announce('success', 'Assalamu\'alaikum. Suara aktif.');
        $('sc-activate').querySelector('i').className = 'bx bx-volume-full';
        $('sc-activate').querySelector('span').textContent = 'Tes suara';
    };
    $('sc-fullscreen').onclick = () => document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen();
    poll();
})();
</script>
@endsection
