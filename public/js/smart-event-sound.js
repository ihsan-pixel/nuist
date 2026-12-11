/* Bunyi notifikasi Smart Event. Nada dibuat langsung oleh browser, tanpa file audio. */
window.SmartEventSound = (() => {
    const Context = window.AudioContext || window.webkitAudioContext;
    const tones = { success: [660, 880], vip: [660, 880, 1100], duplicate: [520, 520], error: [300, 220] };
    let context = null;

    // Browser hanya mengizinkan bunyi setelah pengguna mengklik halaman.
    const unlock = () => {
        if (Context && !context) context = new Context();
        context?.resume();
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

    return { unlock, chime };
})();
