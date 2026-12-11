/* Bunyi dan suara Smart Event. Nada dibuat langsung oleh browser, sehingga tetap terdengar
   walaupun perangkat tidak punya suara bahasa Indonesia. */
window.SmartEventSound = (() => {
    const Context = window.AudioContext || window.webkitAudioContext;
    const tones = { success: [660, 880], vip: [660, 880, 1100], duplicate: [520, 520], error: [300, 220] };
    let context = null;
    let current = null; // Disimpan agar Chrome tidak membuang ucapan yang sedang berjalan.

    // Browser hanya mengizinkan suara setelah pengguna mengklik halaman.
    const unlock = () => {
        if (Context && !context) context = new Context();
        context?.resume();
        window.speechSynthesis?.getVoices();
    };

    const chime = (kind = 'success', volume = 1) => {
        if (!context) return;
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

    let playing = [];
    let turn = 0;

    // Selesai saat ucapan berakhir; batas waktu dipakai bila browser tidak memberi tanda selesai.
    const say = (text, { rate = 1, volume = 1 } = {}, delay = 450) => new Promise(resolve => {
        const speech = window.speechSynthesis;
        if (!speech) return resolve();
        const mine = turn;
        if (speech.speaking || speech.pending) speech.cancel();
        current = new SpeechSynthesisUtterance(text);
        current.lang = 'id-ID';
        current.voice = speech.getVoices().find(voice => voice.lang.replace('_', '-') === 'id-ID') || null;
        current.rate = rate;
        current.volume = volume;
        const done = () => { clearTimeout(limit); resolve(); };
        const limit = setTimeout(done, delay + 1500 + text.length * 90 / rate);
        current.onend = current.onerror = done;
        // Jeda singkat: Chrome sering diam bila speak() langsung menyusul cancel().
        setTimeout(() => {
            if (mine !== turn) return resolve();
            speech.resume();
            speech.speak(current);
        }, delay);
    });

    const stop = () => {
        playing.forEach(source => source.stop());
        playing = [];
        window.speechSynthesis?.cancel();
    };

    const load = async url => {
        const response = await fetch(url);
        if (!response.ok) throw new Error('Rekaman tidak ditemukan');
        return context.decodeAudioData(await response.arrayBuffer());
    };

    const playBuffer = (buffer, volume, delay) => new Promise(resolve => {
        const source = context.createBufferSource();
        const gain = context.createGain();
        gain.gain.value = volume;
        source.buffer = buffer;
        source.connect(gain).connect(context.destination);
        source.onended = () => resolve();
        source.start(context.currentTime + delay);
        playing.push(source);
    });

    // Putar potongan berurutan: yang diawali "/" adalah rekaman, selain itu teks yang dibacakan browser.
    const playParts = async (parts, options) => {
        const mine = turn;
        // Muat semua rekaman lebih dulu agar tidak ada jeda panjang di antaranya.
        const loaded = await Promise.all(parts.map(part => part.startsWith('/') ? load(part) : part));
        for (const [index, part] of loaded.entries()) {
            if (mine !== turn) return;
            if (typeof part === 'string') await say(part, options, index ? 0 : 450);
            else await playBuffer(part, options.volume ?? 1, index ? 0.1 : 0.45);
        }
    };

    // Mengembalikan janji yang selesai (bernilai 0) setelah seluruh pengumuman terucap.
    const announce = (kind, text, options = {}) => {
        turn++;
        stop();
        chime(kind, options.volume ?? 1);
        const spoken = context && options.clips?.length
            ? playParts(options.clips, options).catch(() => say(text, options))
            : say(text, options);
        return spoken.then(() => 0);
    };

    return { unlock, chime, say, announce };
})();
