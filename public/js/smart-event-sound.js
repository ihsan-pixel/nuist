/* Bunyi notifikasi Smart Event. Nada dibuat oleh browser; presensi berhasil bisa memakai file rekaman bunyi. */
window.SmartEventSound = (() => {
    const Context = window.AudioContext || window.webkitAudioContext;
    const tones = { success: [660, 880], vip: [660, 880, 1100], duplicate: [520, 520], error: [300, 220] };
    let context = null;

    let sampleUrl = null;
    let sample = null; // Rekaman bunyi berhasil yang sudah siap diputar.
    let loading = null;

    const use = url => { sampleUrl = url; };

    // Browser hanya mengizinkan bunyi setelah pengguna mengklik halaman.
    // Mengembalikan janji yang selesai saat rekaman bunyi siap (atau gagal dimuat).
    const unlock = () => {
        if (Context && !context) context = new Context();
        context?.resume();
        if (context && sampleUrl && !loading) {
            loading = fetch(sampleUrl)
                .then(response => response.ok ? response.arrayBuffer() : Promise.reject(new Error('Bunyi tidak ditemukan')))
                .then(data => context.decodeAudioData(data))
                .then(buffer => { sample = buffer; })
                .catch(() => { loading = null; });
        }
        return loading || Promise.resolve();
    };

    const chime = (kind = 'success', volume = 1) => {
        if (!context) return;
        if (sample && (kind === 'success' || kind === 'vip')) {
            const source = context.createBufferSource();
            const gain = context.createGain();
            gain.gain.value = volume;
            source.buffer = sample;
            source.connect(gain).connect(context.destination);
            source.start();
            return;
        }
        (tones[kind] || tones.success).forEach((frequency, index) => {
            const oscillator = context.createOscillator();
            const gain = context.createGain();
            const start = context.currentTime + index * 0.16;
            oscillator.frequency.value = frequency;
            gain.gain.setValueAtTime(0.0001, start);
            gain.gain.exponentialRampToValueAtTime(Math.max(0.0002, 0.4 * volume), start + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.0001, start + 0.15);
            oscillator.connect(gain).connect(context.destination);
            oscillator.start(start);
            oscillator.stop(start + 0.16);
        });
    };

    return { use, unlock, chime };
})();
