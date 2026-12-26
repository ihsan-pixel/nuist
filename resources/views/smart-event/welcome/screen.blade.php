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
    <div class="se-pyar" id="sc-pyar" aria-hidden="true"></div>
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
            <p class="se-alert" id="sc-trouble" role="status" hidden></p>
            <p class="se-alert" id="sc-unpaired" role="status" hidden>Layar ini belum terhubung, sehingga nama peserta tidak akan muncul. Buat link di menu <strong>Display</strong>, lalu buka link itu di perangkat ini.</p>
        </section>
        <section id="sc-active" role="status" aria-live="polite" hidden>
            <span class="se-burst" aria-hidden="true"></span>
            <p class="se-status"><i class="bx" id="sc-icon" aria-hidden="true"></i><span id="sc-status"></span></p>
            <div><p class="se-greeting" id="sc-greeting"></p><h2 class="se-name" id="sc-name"></h2></div>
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
            <button type="button" id="sc-activate"><i class="bx bx-volume-mute" aria-hidden="true"></i><span>Aktifkan bunyi</span></button>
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
    let failures = 0;
    // Gangguan sesaat diabaikan; peringatan baru muncul bila berulang.
    const trouble = message => {
        idle();
        $('sc-trouble').textContent = message;
        $('sc-trouble').hidden = !message;
    };
    const failed = () => {
        if (++failures >= 5) trouble('Layar tidak tersambung ke server, sehingga nama peserta tidak muncul. Periksa koneksi internet.');
    };
    const headers = token => ({ Authorization: 'Bearer ' + token, Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf });
    const icons = { success: 'bx-check', vip: 'bx-star', duplicate: 'bx-time-five', failed: 'bx-x' };
    const sounds = { success: 'success', vip: 'vip', duplicate: 'duplicate', failed: 'error' };

    // Efek "pyar": kilatan cahaya dan percikan yang menyebar dari tengah layar.
    const pyar = () => {
        const layer = $('sc-pyar');
        layer.textContent = '';
        if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        const flash = document.createElement('span');
        flash.className = 'se-flash';
        layer.appendChild(flash);
        const tone = getComputedStyle($('sc-welcome')).getPropertyValue('--tone').trim();
        const colors = ['#f6dc8f', '#d4b25f', '#ffffff', tone];
        const reach = Math.hypot(innerWidth, innerHeight) / 2;
        for (let i = 0; i < 110; i++) {
            const piece = document.createElement('i');
            const angle = Math.random() * Math.PI * 2;
            const distance = reach * (0.35 + Math.random() * 0.65);
            const x = Math.cos(angle) * distance;
            const y = Math.sin(angle) * distance;
            const size = Math.max(6, innerHeight * (0.008 + Math.random() * 0.016));
            piece.className = i % 3 === 0 ? 'se-star' : (i % 3 === 1 ? 'se-dot' : 'se-ribbon');
            piece.style.width = size + 'px';
            piece.style.height = (piece.className === 'se-ribbon' ? size * 0.4 : size) + 'px';
            piece.style.background = colors[i % colors.length];
            layer.appendChild(piece);
            piece.animate([
                { transform: 'translate(-50%,-50%) scale(.2) rotate(0deg)', opacity: 1 },
                { transform: `translate(${x}px,${y}px) scale(1.2) rotate(${Math.random() * 540}deg)`, opacity: 1, offset: 0.55 },
                { transform: `translate(${x * 1.1}px,${y * 1.1 + innerHeight * 0.14}px) scale(.5) rotate(${Math.random() * 900}deg)`, opacity: 0 },
            ], { duration: 1500 + Math.random() * 900, easing: 'cubic-bezier(.12,.8,.3,1)', fill: 'forwards' }).onfinish = () => piece.remove();
        }
    };

    const idle = () => {
        $('sc-welcome').dataset.state = 'idle';
        $('sc-idle').hidden = false;
        $('sc-active').hidden = true;
    };
    const present = (kind, { status, greeting = '', name = '', meta = '', message }, audio) => {
        $('sc-welcome').dataset.state = kind;
        $('sc-icon').className = 'bx ' + icons[kind];
        $('sc-status').textContent = status;
        $('sc-greeting').textContent = greeting;
        $('sc-greeting').hidden = !greeting;
        $('sc-name').textContent = name;
        $('sc-name').hidden = !name;
        $('sc-meta').textContent = meta;
        $('sc-meta').hidden = !meta;
        $('sc-message').textContent = message;
        $('sc-idle').hidden = true;
        $('sc-active').hidden = true;
        void $('sc-active').offsetWidth;
        $('sc-active').hidden = false;
        if (soundReady && audio.enabled) SmartEventSound.chime(sounds[kind], audio.volume);
        if (kind === 'failed') $('sc-pyar').textContent = '';
        else pyar();
    };

    const showArrival = data => {
        const person = data.job.participant;
        const vip = Boolean(person.is_vip);
        present(vip ? 'vip' : 'success', {
            status: vip ? 'Selamat datang, tamu kehormatan' : 'Presensi berhasil',
            greeting: vip ? '' : 'Selamat Datang',
            name: person.full_name,
            meta: [person.position, person.organization].filter(Boolean).join(' · '),
            message: 'Selamat mengikuti ' + (data.job_session ? data.job_session + ' · ' : '') + eventName + '.',
        }, data.audio);
        return vip ? 6000 : 4000;
    };

    const showNotice = data => {
        const notice = data.notice;
        lastNotice = notice.id;
        if (notice.kind === 'duplicate') {
            present('duplicate', {
                status: 'Presensi sudah dilakukan',
                greeting: 'Selamat Datang',
                name: notice.name,
                message: notice.time ? 'Anda sudah tercatat hadir pukul ' + notice.time + '.' : 'Anda sudah tercatat hadir.',
            }, data.audio);
        } else {
            present('failed', {
                status: 'Presensi belum berhasil',
                message: 'Silakan menuju meja registrasi.',
            }, data.audio);
        }
        return 4000;
    };

    const hold = duration => new Promise(resolve => setTimeout(resolve, duration));

    // Satu putaran selesai dulu baru putaran berikutnya, agar nama tidak saling menimpa.
    const poll = async () => {
        let wait = 700;
        try {
            const token = localStorage.getItem(storageKey);
            $('sc-unpaired').hidden = Boolean(token);
            if (!token) return idle();
            const response = await fetch(claimUrl, { method: 'POST', headers: headers(token) });
            if (response.status === 419) return location.reload();
            if (response.status === 403) { localStorage.removeItem(storageKey); return idle(); }
            if (response.status === 401) return trouble('Sesi masuk berakhir. Muat ulang halaman ini, lalu masuk kembali.');
            if (!response.ok) return failed();
            failures = 0;
            trouble('');
            const data = await response.json();
            $('sc-welcome').classList.toggle('is-compact', data.state.mode === 'compact');
            $('sc-held').textContent = data.state.paused ? 'Antrean dijeda' : (data.state.mode === 'idle' ? 'Mode diam' : [data.session, location_].filter(Boolean).join(' · '));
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
            failed();
        } finally {
            setTimeout(poll, wait);
        }
    };

    $('sc-activate').onclick = () => {
        soundReady = true;
        SmartEventSound.unlock().then(() => SmartEventSound.chime('success'));
        $('sc-activate').querySelector('i').className = 'bx bx-volume-full';
        $('sc-activate').querySelector('span').textContent = 'Tes bunyi';
    };
    SmartEventSound.use({{ \Illuminate\Support\Js::from(['success' => route('smart-event.sound.success', [], false), 'duplicate' => route('smart-event.sound.duplicate', [], false)]) }});
    $('sc-fullscreen').onclick = () => document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen();
    poll();
})();
</script>
@endsection
