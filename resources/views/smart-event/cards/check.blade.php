@extends('smart-event.layout')
@section('smart-event-content')
<div class="se-head"><div><a href="{{ route('smart-event.cards.index',$event) }}" class="small text-decoration-none">← Smart ID Card</a><h1 class="h3 se-title mt-2 mb-1">Tes QR</h1><p class="text-muted mb-0">Cek QR milik siapa. Hanya untuk tes: kehadiran tidak dicatat dan layar sambutan tidak berubah.</p></div></div>
<div class="row g-3">
    <div class="col-lg-6">
        <div class="se-surface p-3">
            <video id="check-video" class="w-100 rounded bg-dark" style="aspect-ratio:4/3;object-fit:cover" playsinline muted></video>
            <div class="d-flex gap-2 flex-wrap mt-2">
                <button type="button" class="btn btn-success" id="check-start">Buka kamera</button>
                <button type="button" class="btn btn-light" id="check-stop">Tutup</button>
                <label class="btn btn-outline-secondary mb-0">Pilih gambar QR<input type="file" id="check-file" accept="image/*" hidden></label>
            </div>
            <p class="small text-muted mt-2 mb-0" id="check-status" role="status">Arahkan kamera ke QR, atau pilih gambar / tangkapan layar QR.</p>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="se-surface p-3 mb-3 text-center" id="check-result" aria-live="assertive"><p class="text-muted my-4">Belum ada QR yang dibaca.</p></div>
        <div class="se-surface p-3"><h2 class="h5 mb-2">Sudah dites <span class="text-muted" id="check-count">(0)</span></h2><ul class="se-list" id="check-history"></ul></div>
    </div>
</div>
@include('smart-event.partials.qr-reader')
<script>
(function () {
    const video = document.getElementById('check-video'), status = document.getElementById('check-status'), result = document.getElementById('check-result');
    const history = document.getElementById('check-history'), seen = new Set(), readQr = window.seQrReader(video);
    const url = @json(route('smart-event.cards.check.lookup', $event, false));
    let stream = null, timer = null, busy = false, last = '';

    const line = (tag, className, text) => Object.assign(document.createElement(tag), { className, textContent: text });
    const show = (className, ...rows) => {
        result.className = 'se-surface p-3 mb-3 text-center ' + className;
        result.replaceChildren(...rows);
    };

    async function check(code) {
        let token = '';
        try { token = JSON.parse(code).token || ''; } catch (e) { token = ''; }
        show('', line('p', 'my-4', 'Memeriksa…'));
        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                body: JSON.stringify({ token }),
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.message || 'QR tidak dikenali.');
            show(data.revoked ? 'border border-danger' : 'border border-success',
                line('div', 'fw-semibold ' + (data.revoked ? 'text-danger' : 'text-success'), data.revoked ? 'Kartu ini sudah dicabut' : 'QR cocok'),
                line('div', 'h3 mt-2 mb-1', data.name),
                line('div', 'h5 text-muted', data.number),
                line('div', '', [data.category, data.organization, data.position].filter(Boolean).join(' · ')));
            if (!seen.has(data.number)) {
                seen.add(data.number);
                const item = document.createElement('li');
                item.append(line('span', '', data.name), line('small', '', data.number));
                history.prepend(item);
                document.getElementById('check-count').textContent = '(' + seen.size + ')';
            }
        } catch (error) {
            show('border border-danger', line('div', 'fw-semibold text-danger my-4', error instanceof TypeError ? 'Koneksi bermasalah.' : error.message));
        }
    }

    function stop() {
        clearTimeout(timer);
        stream?.getTracks().forEach((track) => track.stop());
        stream = null;
        video.srcObject = null;
        last = '';
    }

    async function scan() {
        if (!stream) return;
        if (!busy && video.readyState >= 2 && video.videoWidth) {
            const code = await readQr();
            if (code && code !== last) {
                last = code;
                busy = true;
                await check(code);
                busy = false;
            }
        }
        if (stream) timer = setTimeout(scan, 80);
    }

    document.getElementById('check-start').onclick = async () => {
        stop();
        try {
            stream = await navigator.mediaDevices.getUserMedia({ video: { width: { ideal: 1280 }, height: { ideal: 720 }, facingMode: { ideal: 'environment' } }, audio: false });
            video.srcObject = stream;
            await video.play();
            status.textContent = 'Kamera aktif. Arahkan ke QR.';
            scan();
        } catch (error) {
            status.textContent = 'Kamera tidak tersedia. Gunakan tombol Pilih gambar QR.';
        }
    };
    document.getElementById('check-stop').onclick = () => { stop(); status.textContent = 'Kamera ditutup.'; };
    window.addEventListener('pagehide', stop);

    document.getElementById('check-file').onchange = async (event) => {
        const file = event.target.files[0];
        event.target.value = '';
        if (!file) return;
        try {
            const bitmap = await createImageBitmap(file);
            const scale = Math.min(1, 1200 / Math.max(bitmap.width, bitmap.height));
            const canvas = Object.assign(document.createElement('canvas'), { width: Math.round(bitmap.width * scale), height: Math.round(bitmap.height * scale) });
            const context = canvas.getContext('2d');
            context.fillStyle = '#fff';
            context.fillRect(0, 0, canvas.width, canvas.height);
            context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
            const found = window.jsQR(context.getImageData(0, 0, canvas.width, canvas.height).data, canvas.width, canvas.height);
            if (found) return check(found.data);
        } catch (error) { /* ditangani pesan di bawah */ }
        show('border border-danger', line('div', 'fw-semibold text-danger my-4', 'QR tidak terbaca dari gambar ini.'));
    };
})();
</script>
@endsection
