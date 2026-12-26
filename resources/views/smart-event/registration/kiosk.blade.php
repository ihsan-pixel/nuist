@extends('smart-event.bare')
@section('title', 'Presensi · '.$event->name)
@section('smart-event-content')
@php($logos = array_values(data_get($event->settings, 'screen_logos', [])))
<style>
html,body{height:100%;margin:0;overflow:hidden;background:#002627;overscroll-behavior:none}
.sk{--gold:#d4b25f;position:fixed;inset:0;display:flex;flex-direction:column;gap:clamp(8px,1.8vh,18px);padding:calc(env(safe-area-inset-top) + clamp(18px,4vh,40px)) 20px max(16px,env(safe-area-inset-bottom));box-sizing:border-box;color:#fff;text-align:center;background:radial-gradient(120% 80% at 50% 30%,#07706a 0,#004a4b 48%,#002627 100%);-webkit-user-select:none;user-select:none;-webkit-tap-highlight-color:transparent}
.sk::before{content:'';position:absolute;inset:7px;border:1px solid rgba(212,178,95,.45);pointer-events:none}
.sk [hidden]{display:none!important}
.sk-head{display:grid;grid-template-columns:minmax(0,1fr);justify-items:center;gap:clamp(8px,1.4vh,14px);min-width:0}
.sk-logos{display:flex;justify-content:space-evenly;align-items:center;gap:10px;width:100%;max-width:520px;margin-bottom:clamp(4px,1.4vh,14px);box-sizing:border-box;padding:clamp(8px,1.4vh,12px) 14px;border-radius:12px;background:rgba(255,255,255,.96);box-shadow:0 8px 24px rgba(0,0,0,.25)}
.sk-logos img{display:block;flex:0 1 auto;min-width:0;max-width:130px;height:clamp(30px,4.8vh,46px);object-fit:contain}
.sk-kicker{margin:0;color:var(--gold);font-size:12px;font-weight:600;letter-spacing:.34em;text-indent:.34em;text-transform:uppercase}
.sk-title{display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;margin:0;color:#fff;padding:0 4px;font-size:clamp(18px,2.8vh,27px);font-weight:700;line-height:1.3;text-wrap:balance}
.sk-session{margin:0;padding:3px 14px;border-radius:999px;background:rgba(212,178,95,.18);color:#f6dc8f;font-size:13px;font-weight:600}
.sk-main{flex:1;min-height:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:clamp(10px,2vh,20px);container-type:size}
.sk-frame{position:relative;flex:none;width:min(100cqw - 12px,100cqh - 78px,520px);aspect-ratio:1}
.sk-frame video{position:absolute;inset:10px;width:calc(100% - 20px);height:calc(100% - 20px);object-fit:cover;border-radius:18px;background:#001a1b}
.sk-frame.is-front video{transform:scaleX(-1)}
.sk-corner{position:absolute;width:54px;height:54px;border:4px solid var(--gold)}
.sk-corner:nth-of-type(1){left:0;top:0;border-width:4px 0 0 4px;border-radius:24px 0 0 0}
.sk-corner:nth-of-type(2){right:0;top:0;border-width:4px 4px 0 0;border-radius:0 24px 0 0}
.sk-corner:nth-of-type(3){left:0;bottom:0;border-width:0 0 4px 4px;border-radius:0 0 0 24px}
.sk-corner:nth-of-type(4){right:0;bottom:0;border-width:0 4px 4px 0;border-radius:0 0 24px 0}
.sk-line{position:absolute;left:22px;right:22px;top:12%;height:3px;border-radius:3px;background:linear-gradient(90deg,transparent,#fff3cc,transparent);box-shadow:0 0 16px 3px rgba(212,178,95,.7);animation:sk-scan 2.6s ease-in-out infinite alternate}
.sk-hint{display:flex;align-items:center;gap:12px;margin:0;padding:8px 18px 8px 8px;border:1px solid rgba(212,178,95,.5);border-radius:999px;background:rgba(0,0,0,.2);font-size:clamp(14px,2vh,18px);line-height:1.3;text-align:left}
.sk-hint i{display:grid;place-items:center;flex:none;width:40px;height:40px;border-radius:50%;background:var(--gold);color:#00302f;font-size:22px}
.sk-foot{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 4px 0;border-top:1px solid rgba(212,178,95,.3);text-align:left}
.sk-state{min-width:0;font-size:12px;color:rgba(255,255,255,.75)}
.sk-state b{display:block;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;color:#fff;font-weight:600}
.sk-state span::before{content:'';display:inline-block;width:8px;height:8px;margin-right:6px;border-radius:50%;background:#7fe0b0}
.sk-state.is-offline span::before{background:#ff9d95}
.sk-tools{display:flex;flex:none;gap:8px}
.sk-tools button{display:grid;justify-items:center;gap:2px;min-width:58px;padding:7px 8px;border:1px solid rgba(255,255,255,.25);border-radius:10px;background:rgba(0,0,0,.2);color:#fff;font-size:10px}
.sk-tools i{font-size:20px}
.sk button:focus-visible{outline:2px solid var(--gold);outline-offset:2px}
.sk-cover{position:absolute;inset:0;z-index:5;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:16px;padding:28px;box-sizing:border-box;background:radial-gradient(120% 90% at 50% 40%,#07706a 0,#003a3b 55%,#001d1e 100%)}
.sk-cover h2{margin:0;color:#fff;font-size:26px;font-weight:700}
.sk-cover p{max-width:34ch;margin:0;color:rgba(255,255,255,.8);font-size:15px}
.sk-start{padding:16px 38px;border:0;border-radius:999px;background:linear-gradient(135deg,#f6dc8f,#d4b25f);color:#00302f;font-size:18px;font-weight:700;box-shadow:0 10px 30px rgba(0,0,0,.35)}
.sk-result{--tone:#7fe0b0;z-index:4;overflow-wrap:anywhere;animation:sk-in .28s ease-out}
.sk-result[data-kind=vip]{--tone:#f1d68c}
.sk-result[data-kind=duplicate]{--tone:#ffc266}
.sk-result[data-kind=error]{--tone:#ff9d95}
.sk-result[data-kind=wait]{--tone:#fff}
.sk-badge{display:grid;place-items:center;width:112px;height:112px;border:3px solid var(--tone);border-radius:50%;background:rgba(0,0,0,.22);color:var(--tone);font-size:62px;box-shadow:0 0 0 10px rgba(255,255,255,.05);animation:sk-pop .45s cubic-bezier(.2,1.6,.4,1)}
.sk-result .sk-status{color:var(--tone);font-size:15px;font-weight:700;letter-spacing:.16em;text-transform:uppercase}
.sk-result h2{font-size:clamp(28px,8.5vw,46px);line-height:1.18;text-wrap:balance}
.sk-result[data-kind=success] .sk-status,.sk-result[data-kind=vip] .sk-status{font-size:20px}
.sk-rule{width:180px;height:2px;background:linear-gradient(90deg,transparent,var(--gold),transparent)}
@keyframes sk-scan{to{top:86%}}
@keyframes sk-in{from{opacity:0;transform:scale(1.04)}}
@keyframes sk-pop{from{transform:scale(.4);opacity:0}}
@media (orientation:landscape) and (max-height:600px){
 .sk{display:grid;grid-template:"head main" 1fr "foot main" auto/minmax(0,1fr) minmax(0,1.2fr);column-gap:18px}
 .sk{padding-top:max(14px,env(safe-area-inset-top))}
 .sk-head{grid-area:head;align-content:center}
 .sk-main{grid-area:main}
 .sk-foot{grid-area:foot}
 .sk-badge{width:68px;height:68px;font-size:38px}
 .sk-cover{gap:10px}
}
@media (prefers-reduced-motion:reduce){.sk *{animation:none!important}}
</style>

<div class="sk">
    <header class="sk-head" id="sk-head">
        <div class="sk-logos">
            @forelse($logos as $path)
                <img src="/storage/{{ $path }}" alt="Logo {{ $loop->iteration }}">
            @empty
                <img src="{{ $event->logo_path ? '/storage/'.$event->logo_path : asset('images/logo-maarif-nu.png') }}" alt="Logo">
            @endforelse
        </div>
        <p class="sk-kicker">Presensi Digital</p>
        <h1 class="sk-title">{{ $event->name }}</h1>
        <p class="sk-session" id="sk-session" @if(! $activeSession) hidden @endif>{{ $activeSession?->name }}</p>
    </header>

    <main class="sk-main">
        <div class="sk-frame" id="sk-frame">
            <video id="sk-video" muted playsinline aria-label="Kamera pemindai QR"></video>
            <span class="sk-corner"></span><span class="sk-corner"></span><span class="sk-corner"></span><span class="sk-corner"></span>
            <span class="sk-line" aria-hidden="true"></span>
        </div>
        <p class="sk-hint" role="status"><i class="bx bx-qr-scan" aria-hidden="true"></i><span id="sk-hint">Arahkan QR pada Smart ID Card ke dalam bingkai</span></p>
    </main>

    <footer class="sk-foot">
        <div class="sk-state" id="sk-state"><b>{{ $event->location_name ?: ($event->organizer ?: 'NUIST Smart Event') }}</b><span id="sk-online">Terhubung</span></div>
        <div class="sk-tools">
            <button type="button" id="sk-camera"><i class="bx bx-refresh" aria-hidden="true"></i><span>Kamera</span></button>
            <button type="button" id="sk-sound"><i class="bx bx-bell" aria-hidden="true"></i><span>Bunyi</span></button>
            <button type="button" id="sk-full"><i class="bx bx-fullscreen" aria-hidden="true"></i><span>Penuh</span></button>
        </div>
    </footer>

    <div class="sk-cover" id="sk-cover">
        <span class="sk-badge" style="--tone:#d4b25f;color:#d4b25f;border-color:#d4b25f"><i class="bx bx-qr-scan" aria-hidden="true"></i></span>
        <h2>Pemindai Kartu</h2>
        <p id="sk-cover-text">Letakkan HP pada dudukan, lalu tekan tombol di bawah untuk menyalakan kamera.</p>
        <button type="button" class="sk-start" id="sk-start">Mulai Pemindaian</button>
        <a class="small text-white-50" href="{{ route('smart-event.registration.desk', $event) }}">Kembali ke Meja Registrasi</a>
    </div>

    <div class="sk-cover sk-result" id="sk-result" role="status" aria-live="assertive" hidden>
        <span class="sk-badge"><i class="bx" id="sk-icon" aria-hidden="true"></i></span>
        <p class="sk-status" id="sk-status"></p>
        <h2 id="sk-name"></h2>
        <p id="sk-meta"></p>
        <span class="sk-rule"></span>
        <p id="sk-note"></p>
    </div>
</div>

@include('smart-event.partials.qr-reader')
<script src="{{ asset('js/smart-event-sound.js') }}?v={{ @filemtime(public_path('js/smart-event-sound.js')) }}"></script>
<script>
(() => {
    const $ = id => document.getElementById(id);
    const registerUrl = {{ \Illuminate\Support\Js::from(route('smart-event.registration.register', $event, false)) }};
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const video = $('sk-video');
    const readQr = window.seQrReader(video);
    const defaultHint = $('sk-hint').textContent;
    // 'user' = kamera depan, agar peserta melihat layar saat menunjukkan kartu.
    let facing = localStorage.getItem('se-kiosk-camera') || 'user';
    let sound = localStorage.getItem('se-kiosk-sound') === 'off' ? 'off' : 'chime';
    let stream = null, timer = null, busy = false, last = '', lastAt = 0, closing = null, wakeLock = null;

    const sounds = { chime: ['bx-bell', 'Bunyi'], off: ['bx-volume-mute', 'Senyap'] };
    const paintSound = () => {
        $('sk-sound').querySelector('i').className = 'bx ' + sounds[sound][0];
        $('sk-sound').querySelector('span').textContent = sounds[sound][1];
    };
    const play = kind => { if (sound === 'chime') SmartEventSound.chime(kind); };

    const icons = { success: 'bx-check', vip: 'bx-star', duplicate: 'bx-time-five', error: 'bx-x', wait: 'bx-loader-alt bx-spin' };
    const show = (kind, status, name, meta, note, duration) => {
        clearTimeout(closing);
        const box = $('sk-result');
        box.dataset.kind = kind;
        $('sk-icon').className = 'bx ' + icons[kind];
        [['sk-status', status], ['sk-name', name], ['sk-meta', meta], ['sk-note', note]].forEach(([id, value]) => {
            $(id).textContent = value || '';
            $(id).hidden = !value;
        });
        box.querySelector('.sk-rule').hidden = !meta && !note;
        box.hidden = false;
        if (duration) closing = setTimeout(() => { box.hidden = true; }, duration);
    };

    // Kartu yang sama boleh dicoba lagi setelah gangguan sementara.
    const retryLater = () => setTimeout(() => { last = ''; }, 2500);

    const register = async code => {
        show('wait', 'Memproses…');
        let payload;
        try { payload = JSON.parse(code); } catch { payload = {}; }
        if (typeof payload?.token !== 'string' || payload.token.length !== 64) payload = { token: '0'.repeat(64) };
        const abort = new AbortController();
        const limit = setTimeout(() => abort.abort(), 12000);
        try {
            const response = await fetch(registerUrl, {
                method: 'POST',
                signal: abort.signal,
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ token: payload.token, idempotency_key: crypto.randomUUID(), device_identifier: ('kiosk ' + navigator.userAgent).slice(0, 100) }),
            });
            if (response.status === 419) return location.reload();
            if (response.status === 401 || response.status === 403) {
                return show('error', 'Sesi berakhir', '', '', 'Panitia perlu masuk kembali di HP ini.');
            }
            if (response.status === 429 || response.status >= 500) {
                retryLater();
                return show('error', 'Server sedang sibuk', '', '', 'Tunggu sebentar, lalu tunjukkan kartu lagi.', 3000);
            }
            const data = await response.json();
            if (!response.ok) {
                play('error');
                return show('error', 'Presensi belum berhasil', '', data.message || 'QR kartu tidak dikenali.', 'Silakan menuju meja registrasi.', 4000);
            }
            const kind = data.duplicate ? 'duplicate' : (data.vip ? 'vip' : 'success');
            const meta = [data.position, data.organization].filter(Boolean).join(' · ');
            $('sk-session').textContent = data.session || '';
            $('sk-session').hidden = !data.session;
            const texts = {
                success: ['Selamat Datang'],
                vip: ['Selamat Datang'],
                duplicate: ['Sudah presensi', 'Anda sudah tercatat hadir.'],
            }[kind];
            // Berhasil cukup "Selamat Datang" dan nama; keterangan hanya untuk scan ganda.
            const duplicate = kind === 'duplicate';
            show(kind, texts[0], data.name, duplicate ? meta : '', duplicate ? texts[1] + (data.session ? ' (' + data.session + ')' : '') : '', kind === 'vip' ? 4500 : 3000);
            play(kind);
            navigator.vibrate?.(data.duplicate ? [80, 50, 80] : 120);
        } catch (error) {
            retryLater();
            play('error');
            show('error', 'Koneksi bermasalah', '', '', 'Presensi belum tercatat. Tunjukkan kartu lagi.', 3500);
        } finally {
            clearTimeout(limit);
        }
    };

    // Pemindaian tetap berjalan saat hasil tampil, agar antrean berikutnya tidak perlu menunggu.
    const scan = async () => {
        if (!stream) return;
        const mine = stream;
        if (!busy && video.readyState >= 2 && video.videoWidth) {
            try {
                const code = await readQr();
                if (mine !== stream) return;
                const held = code && code === last && Date.now() - lastAt < 4000;
                if (code) lastAt = Date.now();
                if (code && !held) {
                    last = code;
                    busy = true;
                    register(code).finally(() => { lastAt = Date.now(); busy = false; });
                }
            } catch (error) { /* bingkai gagal dibaca, coba bingkai berikutnya */ }
        }
        if (mine === stream) timer = setTimeout(scan, 60);
    };

    const stop = () => {
        clearTimeout(timer);
        stream?.getTracks().forEach(track => track.stop());
        stream = null;
        video.srcObject = null;
    };
    const keepAwake = async () => {
        try { wakeLock = await navigator.wakeLock?.request('screen'); } catch (error) { wakeLock = null; }
    };
    const start = async () => {
        stop();
        try {
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: facing }, width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false });
            video.srcObject = stream;
            await video.play();
            stream.getVideoTracks()[0].applyConstraints({ advanced: [{ focusMode: 'continuous' }] }).catch(() => {});
            $('sk-frame').classList.toggle('is-front', facing === 'user');
            $('sk-hint').textContent = defaultHint;
            $('sk-cover').hidden = true;
            keepAwake();
            scan();
        } catch (error) {
            stop();
            $('sk-cover-text').textContent = error.name === 'NotAllowedError'
                ? 'Izin kamera ditolak. Aktifkan izin kamera pada browser, lalu coba lagi.'
                : 'Kamera tidak dapat dibuka. Pastikan alamat memakai https dan kamera tidak dipakai aplikasi lain.';
            $('sk-start').textContent = 'Coba lagi';
            $('sk-cover').hidden = false;
        }
    };

    $('sk-start').onclick = () => {
        SmartEventSound.unlock();
        if (!document.fullscreenElement) document.documentElement.requestFullscreen?.().catch(() => {});
        start();
    };
    $('sk-camera').onclick = () => {
        facing = facing === 'user' ? 'environment' : 'user';
        localStorage.setItem('se-kiosk-camera', facing);
        start();
    };
    $('sk-sound').onclick = () => {
        sound = sound === 'chime' ? 'off' : 'chime';
        localStorage.setItem('se-kiosk-sound', sound);
        paintSound();
        SmartEventSound.unlock();
        play('success');
    };
    $('sk-full').onclick = () => document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen?.();
    $('sk-result').onclick = () => { if (!busy) $('sk-result').hidden = true; };

    // Keluar dari kiosk: tahan bagian judul selama 2 detik, agar peserta tidak keluar tanpa sengaja.
    let hold = null;
    $('sk-head').addEventListener('pointerdown', () => { hold = setTimeout(() => { stop(); $('sk-cover').hidden = false; }, 2000); });
    ['pointerup', 'pointerleave', 'pointercancel'].forEach(name => $('sk-head').addEventListener(name, () => clearTimeout(hold)));

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible' && $('sk-cover').hidden) start();
        else if (document.visibilityState === 'hidden') stop();
    });
    const online = () => {
        $('sk-state').classList.toggle('is-offline', !navigator.onLine);
        $('sk-online').textContent = navigator.onLine ? 'Terhubung' : 'Tidak ada koneksi';
    };
    window.addEventListener('online', online);
    window.addEventListener('offline', online);
    window.addEventListener('pagehide', stop);
    online();
    paintSound();
})();
</script>
@endsection
