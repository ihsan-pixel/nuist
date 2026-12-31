@extends('smart-event.bare')
@section('smart-event-content')
<link rel="stylesheet" href="{{ asset('css/smart-event-screen.css') }}?v={{ @filemtime(public_path('css/smart-event-screen.css')) }}">
<div class="se-screen" id="sc-welcome" data-state="idle">
    @php $logos = array_values(data_get($event->settings, 'screen_logos', [])); @endphp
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
    <aside class="se-panel" id="sc-panel" aria-label="Daftar hadir" hidden>
        <header>
            <h2>Daftar Hadir</h2>
            <p class="se-count"><strong id="sc-panel-count">–</strong><span><span id="sc-panel-info">Memuat…</span><b id="sc-panel-session"></b></span></p>
            <span class="se-progress" aria-hidden="true"><i id="sc-panel-bar"></i></span>
            <button type="button" id="sc-panel-close" aria-label="Tutup daftar hadir"><i class="bx bx-x" aria-hidden="true"></i></button>
        </header>
        <ul id="sc-panel-list"></ul>
    </aside>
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
            @php
                $from = $event->start_at?->copy()->locale('id');
                $until = $event->end_at?->copy()->locale('id');
                $eventDate = match (true) {
                    ! $from => null,
                    ! $until || $from->isSameDay($until) => $from->translatedFormat('l, j F Y'),
                    $from->isSameMonth($until) => $from->day.' – '.$until->translatedFormat('j F Y'),
                    default => $from->translatedFormat($from->isSameYear($until) ? 'j F' : 'j F Y').' – '.$until->translatedFormat('j F Y'),
                };
                $eventPlace = $event->location_name ?: $event->location_address;
            @endphp
            @if($eventDate || $eventPlace)
                <div class="se-info">
                    <p class="se-info-row">
                        @if($eventDate)<span><i class="bx bx-calendar" aria-hidden="true"></i>{{ $eventDate }}</span>@endif
                        @if($eventPlace)<span><i class="bx bx-map" aria-hidden="true"></i>{{ $eventPlace }}</span>@endif
                    </p>
                    @if($event->location_name && $event->location_address)<p class="se-info-address">{{ $event->location_address }}</p>@endif
                </div>
            @endif
            <hr class="se-rule">
            <p class="se-hint"><i class="bx bx-qr-scan" aria-hidden="true"></i><span id="sc-hint">Silakan tunjukkan Smart ID Card Anda</span></p>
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
        <div class="se-cam" id="sc-cam" hidden>
            <video id="sc-video" muted playsinline aria-label="Kamera scan kartu"></video>
            <div>
                <strong><i class="bx bx-qr-scan" aria-hidden="true"></i>Tunjukkan Smart ID Card Anda</strong>
                <p id="sc-cam-text">Arahkan kartu ke kamera</p>
                <button type="button" id="sc-cam-start" hidden>Nyalakan kamera</button>
            </div>
        </div>
    </main>

    <footer class="se-bottom">
        <span class="se-place">
            <strong>{{ $event->organizer ?: 'LP. Ma\'arif NU PWNU DIY' }}</strong>
            <span id="sc-held" role="status">{{ $event->location_name }}</span>
        </span>
        <span class="se-tools">
            <button type="button" id="sc-list" aria-expanded="false" aria-controls="sc-panel" hidden><i class="bx bx-list-ul" aria-hidden="true"></i><span>Daftar Hadir</span></button>
            <button type="button" id="sc-activate"><i class="bx bx-volume-mute" aria-hidden="true"></i><span>Aktifkan bunyi</span></button>
            <button type="button" id="sc-fullscreen"><i class="bx bx-fullscreen" aria-hidden="true"></i><span>Layar penuh</span></button>
        </span>
    </footer>
</div>
@include('smart-event.partials.qr-reader')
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
    const registerUrl = {{ \Illuminate\Support\Js::from(route('smart-event.registration.register', $event, false)) }};
    const attendeesUrl = {{ \Illuminate\Support\Js::from(route('smart-event.welcome.attendees', $event, false)) }};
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

    // Selama hasil scan di layar ini tampil, antrean dari layar lain menunggu.
    let localUntil = 0, localTimer = null, scanMode = 'off', lastAudio = { enabled: true, volume: 1 };

    const idle = () => {
        if (Date.now() < localUntil) return;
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
        $('sc-message').textContent = message;
        // Sambutan berhasil cukup "Selamat Datang" dan nama; keterangan lain hanya untuk ganda dan gagal.
        const plain = kind === 'success' || kind === 'vip';
        $('sc-status').parentElement.hidden = plain;
        $('sc-active').querySelector('.se-rule').hidden = plain;
        $('sc-meta').hidden = plain || !meta;
        $('sc-message').hidden = plain;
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
            status: 'Presensi berhasil',
            greeting: 'Selamat Datang',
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
    const readQr = window.seQrReader($('sc-video'));
    let stream = null, cameraTimer = null, cameraWanted = false, scanning = false, lastCode = '', lastAt = 0;

    const showLocal = (kind, content, duration) => {
        clearTimeout(localTimer);
        localUntil = Date.now() + duration;
        present(kind, content, lastAudio);
        localTimer = setTimeout(() => { localUntil = 0; idle(); }, duration);
    };
    const reject = message => showLocal('failed', { status: 'Presensi belum berhasil', message }, 4000);

    // Dipakai kamera maupun scanner USB.
    const submitCode = async code => {
        const token = (code.match(/[a-f0-9]{64}/i)?.[0] || '0'.repeat(64)).toLowerCase();
        const held = token === lastCode && Date.now() - lastAt < 4000;
        lastAt = Date.now();
        if (scanning || held || scanMode === 'off') return;
        scanning = true;
        lastCode = token;
        const display = localStorage.getItem(storageKey);
        const abort = new AbortController();
        const limit = setTimeout(() => abort.abort(), 12000);
        try {
            const response = await fetch(registerUrl, {
                method: 'POST',
                signal: abort.signal,
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ token, display_token: display, idempotency_key: Date.now().toString(36) + Math.random().toString(36).slice(2), device_identifier: ('layar ' + navigator.userAgent).slice(0, 100) }),
            });
            if (response.status === 419) return location.reload();
            if (response.status === 401 || response.status === 403) return reject('Perangkat ini belum punya izin presensi. Hubungi panitia.');
            if (response.status === 429 || response.status >= 500) { lastCode = ''; return reject('Server sedang sibuk. Tunggu sebentar lalu scan lagi.'); }
            const data = await response.json();
            if (!response.ok) return reject(data.message || 'QR kartu tidak dikenali.');
            const kind = data.duplicate ? 'duplicate' : (data.vip ? 'vip' : 'success');
            const session = data.session ? data.session + ' · ' : '';
            showLocal(kind, {
                status: data.duplicate ? 'Presensi sudah dilakukan' : 'Presensi berhasil',
                greeting: 'Selamat Datang',
                // Peserta yang menolak tampil: presensi tercatat tanpa menyebut nama.
                name: data.on_screen ? data.name : '',
                meta: data.on_screen ? [data.position, data.organization].filter(Boolean).join(' · ') : '',
                message: data.duplicate ? 'Anda sudah tercatat hadir.' : 'Selamat mengikuti ' + session + eventName + '.',
            }, data.vip && !data.duplicate ? 6000 : 4000);
            if (!$('sc-panel').hidden) loadAttendees();
        } catch (error) {
            lastCode = '';
            reject('Koneksi bermasalah, presensi belum tercatat. Scan lagi.');
        } finally {
            clearTimeout(limit);
            scanning = false;
        }
    };

    // Scanner USB mengetik isi QR seperti papan ketik, biasanya diakhiri Enter.
    let typed = '', typedTimer = null;
    const flushTyped = () => {
        clearTimeout(typedTimer);
        const code = typed;
        typed = '';
        if (code.length >= 20) submitCode(code);
    };
    document.addEventListener('keydown', event => {
        if (scanMode !== 'usb' || event.ctrlKey || event.metaKey || event.altKey) return;
        if (event.key === 'Enter') {
            if (typed) { event.preventDefault(); flushTyped(); }
            return;
        }
        if (event.key.length !== 1) return;
        event.preventDefault();
        typed += event.key;
        clearTimeout(typedTimer);
        typedTimer = setTimeout(flushTyped, 500);
    });

    const scanFrame = async () => {
        if (!stream) return;
        const video = $('sc-video');
        if (!scanning && video.readyState >= 2 && video.videoWidth) {
            try {
                const code = await readQr();
                if (code) submitCode(code);
            } catch (error) { /* bingkai gagal dibaca, coba berikutnya */ }
        }
        if (stream) cameraTimer = setTimeout(scanFrame, 80);
    };
    const stopCamera = () => {
        clearTimeout(cameraTimer);
        stream?.getTracks().forEach(track => track.stop());
        stream = null;
    };
    const startCamera = async () => {
        stopCamera();
        $('sc-cam-start').hidden = true;
        try {
            const opened = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'user' }, width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false });
            if (!cameraWanted) return opened.getTracks().forEach(track => track.stop());
            stream = opened;
            $('sc-video').srcObject = stream;
            await $('sc-video').play();
            $('sc-cam-text').textContent = 'Arahkan kartu ke kamera';
            scanFrame();
        } catch (error) {
            stopCamera();
            $('sc-cam-text').textContent = 'Kamera tidak dapat dibuka. Izinkan kamera dan pastikan alamat memakai https.';
            $('sc-cam-start').hidden = false;
        }
    };

    // Mengikuti pengaturan super admin tanpa perlu memuat ulang layar.
    const applySettings = data => {
        lastAudio = data.audio;
        const mode = data.can_scan ? data.display.scan : 'off';
        scanMode = mode;
        const camera = mode === 'camera';
        $('sc-cam').hidden = !camera;
        $('sc-welcome').classList.toggle('has-cam', camera);
        if (camera !== cameraWanted) {
            cameraWanted = camera;
            camera ? startCamera() : stopCamera();
        }
        $('sc-hint').textContent = data.display.scan !== 'off' && !data.can_scan
            ? 'Akun di perangkat ini belum punya izin presensi'
            : (mode === 'usb' ? 'Tempelkan Smart ID Card Anda pada scanner' : 'Silakan tunjukkan Smart ID Card Anda');
        $('sc-list').hidden = !data.display.list;
        if (!data.display.list) togglePanel(false);
    };

    // Panel daftar hadir menggeser layar utama, tanpa pindah halaman.
    let panelTimer = null, seen = null;
    const loadAttendees = async () => {
        clearTimeout(panelTimer);
        try {
            const response = await fetch(attendeesUrl, { method: 'POST', headers: headers(localStorage.getItem(storageKey)) });
            if (!response.ok) throw new Error();
            const data = await response.json();
            $('sc-panel-count').textContent = data.arrived;
            $('sc-panel-info').textContent = 'dari ' + data.total + ' tamu sudah hadir';
            $('sc-panel-session').textContent = data.session || (data.closed ? 'Semua sesi' : '');
            $('sc-panel-bar').style.width = (data.total ? Math.min(100, data.arrived / data.total * 100) : 0) + '%';
            const rows = data.items.map(item => {
                const row = document.createElement('li');
                const key = [item.name, item.session, item.time].join('|');
                // Hanya nama yang baru datang yang disorot, bukan seluruh daftar tiap kali dimuat ulang.
                row.className = [item.vip ? 'is-vip' : '', seen && !seen.has(key) ? 'is-new' : ''].join(' ').trim();
                const add = (parent, tag, text) => {
                    const part = parent.appendChild(document.createElement(tag));
                    part.textContent = text || '';
                    return part;
                };
                add(row, 'time', item.time);
                const person = add(row, 'div', '');
                add(person, 'strong', item.name);
                add(person, 'span', item.organization);
                if (item.session) add(person, 'small', item.session);
                return row;
            });
            seen = new Set(data.items.map(item => [item.name, item.session, item.time].join('|')));
            if (!rows.length) {
                const empty = document.createElement('li');
                empty.className = 'is-empty';
                empty.textContent = 'Belum ada yang hadir.';
                rows.push(empty);
            }
            $('sc-panel-list').replaceChildren(...rows);
            // Ada yang baru datang: kembali ke atas agar langsung terlihat.
            if (rows.some(row => row.classList.contains('is-new'))) $('sc-panel-list').scrollTop = 0;
        } catch (error) {
            $('sc-panel-info').textContent = 'Daftar belum dapat dimuat';
        }
        if (!$('sc-panel').hidden) panelTimer = setTimeout(loadAttendees, 5000);
    };
    const togglePanel = open => {
        if (open === !$('sc-panel').hidden) return;
        $('sc-panel').hidden = !open;
        $('sc-welcome').classList.toggle('has-panel', open);
        $('sc-list').setAttribute('aria-expanded', String(open));
        open ? loadAttendees() : clearTimeout(panelTimer);
    };
    $('sc-list').onclick = () => { togglePanel($('sc-panel').hidden); $('sc-list').blur(); };
    $('sc-panel-close').onclick = () => togglePanel(false);
    $('sc-cam-start').onclick = () => startCamera();

    const poll = async () => {
        let wait = 700;
        try {
            if (Date.now() < localUntil) { wait = 300; return; }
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
            applySettings(data);
            if (Date.now() < localUntil) await hold(localUntil - Date.now());
            $('sc-welcome').classList.toggle('is-compact', data.state.mode === 'compact');
            $('sc-held').textContent = data.state.paused ? 'Antrean dijeda' : (data.state.mode === 'idle' ? 'Mode diam' : [data.session, location_].filter(Boolean).join(' · '));
            if (data.job) {
                if (!$('sc-panel').hidden) loadAttendees();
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
