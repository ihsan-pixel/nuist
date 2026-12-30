<script>
@verbatim
const $ = id => document.getElementById(id);
const APP = window.DOORPRIZE;
const KEY = `smart-event-doorprize-${APP.event}`;
let saved = {}; try { saved = JSON.parse(localStorage.getItem(KEY)) || {}; } catch {}
let prizes = [], people = [], winners = [];
let off = saved.off || [];                       // kategori yang TIDAK ikut diundi
let registeredOnly = saved.registeredOnly ?? true;
let logos = saved.logos || [null, APP.logo, null];
let model = saved.model || 'nomor';
let current = null, editing = null, busy = false, pending = null, slot = 0;
let digits = [];
const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;

const rand = n => { const a = new Uint32Array(1); crypto.getRandomValues(a); return a[0] % n; };
const esc = s => String(s).replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const save = () => { try { localStorage.setItem(KEY, JSON.stringify({off, registeredOnly, logos, model, sound: soundOn})); } catch {} };
// "PES-001" → awalan PES dan angka 001
const split = code => { const m = /^(.*?)-?(\d+)$/.exec(code); return m ? {prefix: m[1], num: m[2]} : {prefix: code, num: ''}; };
function apply(state) {
  prizes = state.prizes; winners = state.winners;
  people = state.people.map(p => ({...p, ...split(p.code)}));
}
const pool = () => { const drawn = new Set(winners.map(w => w.person.id));
  return people.filter(p => !drawn.has(p.id) && !off.includes(p.catId) && (!registeredOnly || p.registered)); };
const taken = id => winners.filter(w => w.prize === id && !w.absent).length;
const active = () => prizes.find(p => p.id === current && taken(p.id) < p.q) || prizes.find(p => taken(p.id) < p.q);
const label = p => { $('prizeLabel').textContent = p ? `Hadiah: ${p.n}${p.q > 1 && p.q > taken(p.id) ? ` (sisa ${p.q - taken(p.id)})` : ''}` : (prizes.length ? 'Semua hadiah sudah diundi' : 'Tambahkan hadiah dulu'); };

async function api(url, method = 'GET', body) {
  const response = await fetch(url, {method, credentials: 'same-origin', body: body ? JSON.stringify(body) : undefined,
    headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': APP.csrf}});
  const data = await response.json().catch(() => ({}));
  if (!response.ok) throw new Error(response.status === 419 || response.status === 401 ? 'Sesi login berakhir. Muat ulang halaman.' : (data.message || 'Gagal menghubungi server.'));
  return data;
}
function ask(text, onlyOk = false) {
  return new Promise(done => {
    $('askText').textContent = text; $('askNo').hidden = onlyOk; $('askYes').textContent = onlyOk ? 'Mengerti' : 'Ya';
    const box = $('mAsk'); let answer = false;
    $('askYes').onclick = () => { answer = true; box.close(); }; $('askNo').onclick = () => box.close();
    box.addEventListener('close', () => done(answer), {once: true});
    box.showModal();
  });
}
const warn = error => ask(error.message, true);

// Jumlah kotak angka mengikuti nomor peserta terpanjang (umumnya 3).
function buildDigits() {
  const count = Math.max(1, ...people.map(p => p.num.length)) > 1 ? Math.max(...people.map(p => p.num.length)) : 3;
  document.querySelectorAll('.dig').forEach(e => e.remove());
  for (let i = 0; i < count; i++) $('code').insertAdjacentHTML('beforeend', '<div class="box dig">0</div>');
  digits = [...document.querySelectorAll('.dig')];
}
function idle() {
  pending = null; $('pre').textContent = '???'; $('pre').className = 'box pre';
  buildDigits();
  $('congrats').textContent = ''; $('name').textContent = ''; $('org').textContent = '';
  if (model === 'roda') refillWheel();
}
function render(keepLabel) {
  const a = active();
  if (!keepLabel) { label(pending ? pending.prize : a); if (a && !pending && !pool().length) $('prizeLabel').textContent = 'Belum ada peserta — cek tombol Peserta'; }
  if (!keepLabel) $('total').textContent = `Diundi dari ${pool().length} peserta${registeredOnly ? ' yang sudah registrasi' : ''}`;
  const locked = busy || !!pending, ready = !!pending || (!!a && pool().length > 0);
  $('all').disabled = $('step').disabled = busy || !ready;
  $('step').textContent = pending && pending.step >= 0 ? `Putar Angka ke-${pending.step + 1}` : 'Putar Kategori';
  $('all').textContent = pending ? 'Buka Semua' : (model === 'roda' ? 'Tahan untuk Memutar' : 'Undi Sekaligus');
  $('reset').disabled = $('back').disabled = busy;
  document.querySelectorAll('.dock [data-open]').forEach(b => b.disabled = locked);
  $('wcount').textContent = `(${winners.filter(w => !w.absent).length})`;
  $('count').textContent = `(${pool().length})`;
  const cats = [...new Map(people.map(p => [p.catId, p.catName]))];
  $('cats').innerHTML = `<label><input type="checkbox" id="regOnly" ${registeredOnly?'checked':''}> <b>Hanya yang sudah registrasi (${people.filter(p => p.registered).length} orang)</b></label><hr>` +
    cats.map(([id,name]) => `<label><input type="checkbox" data-cat value="${id}" ${off.includes(id)?'':'checked'}> ${esc(name)} (${people.filter(p => p.catId === id).length} orang)</label>`).join('');
  $('prizes').innerHTML = prizes.map(p => `<div class="row"><span class="grow"><b>${esc(p.n)}</b><small>${taken(p.id)} dari ${p.q} sudah diundi</small></span>
    <button class="save" data-pick="${p.id}" ${taken(p.id) >= p.q ? 'disabled' : ''}>Undi ini</button><button data-edit="${p.id}">Ubah</button><button class="del" data-del="${p.id}">Hapus</button></div>`).join('') || '<div class="empty-note">Belum ada hadiah.</div>';
  $('history').innerHTML = winners.map(w => { const p = w.person, z = prizes.find(x => x.id === w.prize);
    return `<div class="row"><span class="grow"><b>${esc(p.code)} · ${esc(p.name)}</b><small>${z ? esc(z.n) : 'Hadiah dihapus'} — ${esc(p.org || p.catName)}${w.absent ? ' — tidak hadir' : ''}</small></span>
    ${w.absent || !z ? '' : `<button data-absent="${w.id}">Tidak hadir</button>`}</div>`; }).reverse().join('') || '<div class="empty-note">Belum ada pemenang.</div>';
  $('recap').innerHTML = prizes.map(z => ({z, list: winners.filter(w => w.prize === z.id && !w.absent)})).filter(g => g.list.length)
    .concat([{z: {n: 'Hadiah lainnya'}, list: winners.filter(w => !w.absent && !prizes.some(z => z.id === w.prize))}].filter(g => g.list.length))
    .map(g => `<section><h3>${esc(g.z.n)}</h3>${g.list.map(w => `<div><b>${esc(w.person.code)}</b><span>${esc(w.person.name)}<small>${esc(w.person.org)}</small></span></div>`).join('')}</section>`).join('') || '<p class="empty-note">Belum ada pemenang.</p>';
  $('logos').innerHTML = logos.map((src,i) => `<button class="logo ${src ? '' : 'empty'}" data-logo="${i}" title="Klik untuk ganti logo">${src ? `<img src="${esc(src)}" alt="Logo ${i+1}">` : '+ Logo'}</button>`).join('');
}

// ── Suara ─────────────────────────────────────────
// Ketukan dan lonceng dibuat di browser; tepuk tangan memakai rekaman asli (CC0, freesound.org/s/277021 oleh Sandermotions).
let soundOn = saved.sound ?? true, audio = null, applauseBuffer = null, applause = null, lastTick = 0, locks = 0;
function unlockAudio() {
  if (!audio) {
    const Context = window.AudioContext || window.webkitAudioContext; if (!Context) return;
    audio = new Context();
    fetch(APP.urls.applause, {credentials: 'same-origin'}).then(r => r.ok ? r.arrayBuffer() : Promise.reject()).then(b => audio.decodeAudioData(b)).then(b => { applauseBuffer = b; }).catch(() => {});
  }
  if (audio.state === 'suspended') audio.resume();
}
document.addEventListener('pointerdown', unlockAudio, true);
document.addEventListener('keydown', unlockAudio, true);
function tone(freq, {at = 0, length = .2, volume = .2, to = freq, type = 'sine'} = {}) {
  if (!soundOn || !audio) return;
  const t = audio.currentTime + at, osc = audio.createOscillator(), gain = audio.createGain();
  osc.type = type; osc.frequency.setValueAtTime(freq, t); osc.frequency.exponentialRampToValueAtTime(to, t + length);
  gain.gain.setValueAtTime(.0001, t); gain.gain.exponentialRampToValueAtTime(volume, t + .004); gain.gain.exponentialRampToValueAtTime(.0001, t + length);
  osc.connect(gain).connect(audio.destination); osc.start(t); osc.stop(t + length + .02);
}
// ketukan kayu; dibatasi agar saat putaran kencang tetap terdengar sebagai ketukan, bukan dengung
function soundTick() {
  const now = performance.now(); if (now - lastTick < 45) return; lastTick = now;
  tone(1500 + Math.random() * 120, {to: 620, length: .035, volume: .22, type: 'triangle'});
}
// satu kotak terkunci: ketukan mantap dan nada lonceng yang naik tiap kotak
function soundLock() {
  const note = [523.25, 587.33, 659.25, 783.99, 880][Math.min(locks++, 4)];
  tone(260, {to: 120, length: .12, volume: .35});
  tone(note, {length: .7, volume: .16}); tone(note * 2.76, {length: .25, volume: .04});
}
function soundStop() {
  locks = 0;
  if (!applause) return;
  const {source, gain} = applause; applause = null;
  gain.gain.setTargetAtTime(.0001, audio.currentTime, .08); source.stop(audio.currentTime + .4);
}
function soundWin() {
  if (!soundOn || !audio) return;
  [[523.25, 0], [659.25, .11], [783.99, .22], [1046.5, .36]].forEach(([f, at]) => { tone(f, {at, length: 1.6, volume: .17}); tone(f * 2.76, {at, length: .35, volume: .035}); });
  if (!applauseBuffer) return;
  const source = audio.createBufferSource(), gain = audio.createGain();
  source.buffer = applauseBuffer; gain.gain.value = .8; source.connect(gain).connect(audio.destination); source.start(audio.currentTime + .25);
  applause = {source, gain};
}
const soundLabel = () => { $('sound').textContent = soundOn ? 'Suara: nyala' : 'Suara: mati'; };

// Putar satu kotak lalu berhenti pada nilai akhirnya.
function spin(box, random, final, ms) {
  return new Promise(done => {
    const start = performance.now(); box.classList.add('roll');
    (function tick() {
      const t = (performance.now() - start) / ms;
      if (t < 1 && !reduce) { box.textContent = random(); soundTick(); setTimeout(tick, 55 + t * t * t * 200); return; }
      box.textContent = final; box.classList.remove('roll'); box.classList.add('done'); soundLock(); done();
    })();
  });
}
const anyDigit = () => rand(10);

// Pemenang dipilih server, lalu kategori dan angkanya dibuka bertahap.
// step: -1 = kategori belum dibuka, 0.. = angka berikutnya.
const requestDraw = prize => api(APP.urls.draw, 'POST', {prize_id: prize.id, exclude_categories: off, registered_only: registeredOnly});
async function refresh() { apply(await api(APP.urls.state)); }
async function begin() {
  const prize = active();
  if (!pool().length || !prize) return false;
  soundStop(); idle(); current = prize.id; busy = true; render(true);
  try {
    const result = await requestDraw(prize);
    pending = {winner: {...result.winner, ...split(result.winner.code)}, prize, step: -1, state: result.state};
  } catch (error) {
    busy = false; await refresh().catch(() => {}); idle(); render(); await warn(error); return false;
  }
  busy = false;
  buildDigits();
  return true;
}
const anyCat = () => { const list = [...new Set(pool().map(p => p.prefix))]; return list[rand(list.length)] || pending.winner.prefix; };
const openCat = ms => spin($('pre'), anyCat, pending.winner.prefix, ms);
const openDigit = (k, ms) => spin(digits[k], anyDigit, pending.winner.num.padStart(digits.length, '0')[k], ms);
function show(winner, prize) {
  $('congrats').textContent = 'Selamat kepada'; $('name').textContent = winner.name; $('org').textContent = winner.org;
  confetti(); soundWin(); label(prize);
}
function finish() {
  const {winner, prize, state} = pending; pending = null;
  apply(state); show(winner, prize);
}
let drawing = false;
async function draw(sekaligus) {
  if (model === 'roda') return spinWheel();
  if (busy || drawing) return;
  drawing = true;
  try {
    if (!pending && !(await begin())) return;
    busy = true; label(pending.prize); render(true);
    if (sekaligus) {
      // semua kotak yang belum dibuka berputar bersama, berhenti dari kiri ke kanan
      const jobs = []; let ms = 1400;
      if (pending.step < 0) { jobs.push(openCat(ms)); ms += 900; }
      for (let k = Math.max(pending.step, 0); k < digits.length; k++, ms += 900) jobs.push(openDigit(k, ms));
      await Promise.all(jobs); pending.step = digits.length;
    } else {
      await (pending.step < 0 ? openCat(1800) : openDigit(pending.step, 1600));
      pending.step++;
    }
    busy = false;
    const done = pending.step === digits.length;
    if (done) finish();
    render(done);
  } finally { drawing = false; }
}
function confetti() {
  const colors = ['#0b6b43','#e0a526','#2e9e6b','#f4c95d','#ffffff','#e8590c'];
  for (let i = 0; i < 160; i++) { const e = document.createElement('i'); e.className = 'confetti';
    e.style.cssText = `left:${Math.random()*100}%;background:${colors[i%6]};--x:${Math.random()*160-80}px;animation-duration:${2.5+Math.random()*2.5}s;animation-delay:${Math.random()*1.2}s`;
    $('stage').appendChild(e); setTimeout(() => e.remove(), 6500); }
}
// bendera hias di bagian atas
$('bunting').innerHTML = '<path d="M0 4Q600 16 1200 4" fill="none" stroke="#9aa89f" stroke-width="1.5"/>' +
  Array.from({length:30}, (_,i) => { const x = i * 40 + 4, y = 4 + 6 * (1 - Math.pow((x + 16 - 600) / 600, 2));
    return `<path class="flag" style="animation-delay:-${(i % 8) * .3}s" d="M${x} ${y}h32l-16 36z" fill="${['#0b6b43','#e0a526','#2e9e6b'][i%3]}"/>`; }).join('');

// bintang kecil berkelip di sisi kiri dan kanan
[[6,20,22],[14,44,14],[9,66,18],[19,14,12],[86,18,20],[93,40,13],[82,62,16],[90,74,22],[4,82,12],[77,10,14]].forEach(([x,y,size],i) => {
  const e = document.createElement('i'); e.className = 'star'; e.style.cssText = `left:${x}%;top:${y}%;--s:${size}px;animation-delay:-${i * .7}s`; $('bg').appendChild(e); });
// ── Model roda nama ───────────────────────────────
let SLOT = Math.PI / 18;                 // lebar irisan: satu lingkaran penuh = seluruh peserta yang diundi
let wheelList = [], pos = 0;
const mod = (a, n) => ((a % n) + n) % n;
function shuffle(list) { const a = [...list]; for (let i = a.length - 1; i > 0; i--) { const j = rand(i + 1); [a[i], a[j]] = [a[j], a[i]]; } return a; }
function drawWheel() {
  if (model !== 'roda') return;
  const cv = $('wheel'), R = Math.max(200, innerWidth * .48 - 44);
  const W = R + 44, H = $('stage').clientHeight, dpr = devicePixelRatio || 1;
  cv.style.width = W + 'px'; cv.style.height = H + 'px';
  if (cv.width !== Math.round(W * dpr) || cv.height !== Math.round(H * dpr)) { cv.width = W * dpr; cv.height = H * dpr; }
  $('stage').style.setProperty('--wr', W + 'px');
  const c = cv.getContext('2d'), cx = W, cy = H / 2, n = wheelList.length, L = Math.PI / 2, E = Math.PI * 1.5;
  SLOT = n ? 2 * Math.PI / n : Math.PI / 18;
  c.setTransform(dpr, 0, 0, dpr, 0, 0); c.clearRect(0, 0, W, H);
  const radial = (r0, r1, stops) => { const g = c.createRadialGradient(cx, cy, r0, cx, cy, r1); stops.forEach((s, i) => g.addColorStop(i / (stops.length - 1), s)); return g; };
  const disc = (r, fill) => { c.beginPath(); c.arc(cx, cy, r, 0, Math.PI * 2); c.fillStyle = fill; c.fill(); };
  const ring = (r, width, color) => { c.beginPath(); c.arc(cx, cy, r, L, E); c.lineWidth = width; c.strokeStyle = color; c.stroke(); };
  const rim = Math.max(18, R * .045), inner = R - rim, hub = R * .15;
  const winner = !busy && $('congrats').textContent !== '', atPointer = Math.round(pos);
  // bayangan dan bingkai luar
  c.save(); c.shadowColor = '#04291a66'; c.shadowBlur = 34; c.shadowOffsetX = -6; disc(R, '#084c30'); c.restore();
  // irisan nama
  const styles = [[['#ffffff','#fffaf0','#f1ead2'],'#084c30'], [['#18966a','#0f7a50','#0a5c3b'],'#ffffff'], [['#fff6d6','#ffeeb4','#f6dc8c'],'#4a3200'], [['#0f6a47','#084c30','#05331f'],'#ffe9a8']];
  const size = Math.max(7, Math.min(40, inner * SLOT * .72)), half = Math.ceil(L / SLOT) + 1;
  const fills = styles.map(([colors]) => radial(hub, inner, [...colors].reverse())), goldFill = radial(hub, inner, ['#f0a70f','#ffca3a','#ffe58a']);
  for (let i = Math.floor(pos) - half; i <= Math.floor(pos) + half; i++) {
    const turn = (i - pos) * SLOT, mid = Math.PI + turn, hit = winner && i === atPointer;
    // irisan terakhir tidak boleh sewarna dengan irisan pertama di sambungan
    const k = n ? mod(i, n) : mod(i, 4), tone = n > 1 && k === n - 1 && k % 4 === 0 ? 1 : k % 4;
    const fg = hit ? '#3a1f00' : styles[tone][1];
    c.beginPath(); c.moveTo(cx, cy); c.arc(cx, cy, inner, mid - SLOT / 2, mid + SLOT / 2); c.closePath();
    c.fillStyle = hit ? goldFill : fills[tone]; c.fill(); c.strokeStyle = '#e0a526'; c.lineWidth = SLOT < .06 ? .6 : 1.5; c.stroke();
    if (!n) continue;
    c.save(); c.translate(cx, cy); c.rotate(turn);
    c.fillStyle = fg; c.font = `800 ${hit ? Math.max(size * 1.12, 14) : size}px system-ui,sans-serif`; c.textAlign = 'left'; c.textBaseline = 'middle';
    let t = wheelList[k].name; const room = inner - hub - 50;
    if (c.measureText(t).width > room) { while (t.length > 1 && c.measureText(t + '…').width > room) t = t.slice(0, -1); t += '…'; }
    c.fillText(t, 22 - inner, 0); c.restore();
  }
  // cincin emas dan manik-manik yang ikut berputar
  ring(inner, 5, '#f4bd3a'); ring(R - 2, 4, '#f4bd3a'); ring(R - rim / 2, 1, '#ffd97855');
  const step = Math.PI / 36, shift = mod(-pos * SLOT, step);
  for (let a = L + shift; a <= E; a += step) { const x = cx + Math.cos(a) * (R - rim / 2 - 1), y = cy + Math.sin(a) * (R - rim / 2 - 1);
    c.beginPath(); c.arc(x, y, rim * .2, 0, Math.PI * 2); c.fillStyle = '#ffe9a8'; c.fill(); }
  // bayang dalam agar roda terlihat cembung
  disc(inner, radial(hub, inner, ['#0003', '#0000', '#0000', '#0000', '#04291a2e']));
  // pusat roda berornamen bintang segi delapan
  c.save(); c.shadowColor = '#0006'; c.shadowBlur = 18; disc(hub, '#f4bd3a'); c.restore();
  disc(hub * .86, '#fff6d6'); disc(hub * .74, radial(0, hub * .74, ['#18966a', '#084c30']));
  c.save(); c.translate(cx, cy); c.rotate(-pos * SLOT * .5);
  for (const [r, color] of [[hub * .6, '#f4bd3a'], [hub * .36, '#fff6d6'], [hub * .16, '#084c30']]) {
    c.beginPath(); for (let k = 0; k < 16; k++) { const q = k * Math.PI / 8, d = k % 2 ? r * .66 : r; c.lineTo(Math.cos(q) * d, Math.sin(q) * d); }
    c.closePath(); c.fillStyle = color; c.fill(); }
  c.restore();
  // penunjuk: bergoyang setiap melewati satu nama
  const kick = busy ? -.32 * Math.max(0, 1 - mod(pos + .5, 1) * 3) : 0;
  c.save(); c.translate(cx - R - 16, cy); c.rotate(kick);
  c.shadowColor = '#0007'; c.shadowBlur = 10; c.shadowOffsetY = 4;
  c.beginPath(); c.moveTo(52, 0); c.quadraticCurveTo(14, -10, 0, -27); c.arc(0, 0, 27, -Math.PI / 2, Math.PI / 2, true); c.quadraticCurveTo(14, 10, 52, 0); c.closePath();
  const pg = c.createLinearGradient(0, -27, 0, 27); pg.addColorStop(0, '#ff8a3d'); pg.addColorStop(1, '#c92a0c'); c.fillStyle = pg; c.fill();
  c.shadowColor = 'transparent'; c.lineWidth = 4; c.strokeStyle = '#fff6d6'; c.stroke();
  c.beginPath(); c.arc(0, 0, 9, 0, Math.PI * 2); c.fillStyle = '#fff6d6'; c.fill(); c.restore();
}
function refillWheel() { wheelList = shuffle(pool()); pos = 0; drawWheel(); }
// Server memilih pemenang lebih dulu, lalu roda berputar dan berhenti tepat di namanya.
async function spinWheel(force = .5) {
  const prize = active(); if (busy || !prize || !pool().length) { showPower(0); return; }
  soundStop(); idle(); current = prize.id; busy = true; label(prize); render(true); showPower(force);
  const list = pool();
  let result;
  try { result = await requestDraw(prize); }
  catch (error) { busy = false; await refresh().catch(() => {}); showPower(0); idle(); render(); return warn(error); }
  // jarak dan lama putar mengikuti kekuatan; pemenang ditaruh di titik berhenti
  const winner = result.winner, others = list.filter(p => p.id !== winner.id), n = others.length + 1,
    target = rand(n), travel = Math.round(2 + force * 6) * n + target;    // 2–8 putaran penuh
  wheelList = shuffle(others); wheelList.splice(target, 0, winner); pos = 0;
  const end = travel + (Math.random() - .5) * .6, ms = reduce ? 300 : 6000 + force * 5000, start = performance.now();
  await new Promise(done => {
    (function frame() {
      const t = Math.min(1, (performance.now() - start) / ms);
      const passed = Math.round(pos);
      pos = end * (1 - Math.pow(1 - t, 4)); drawWheel();
      if (Math.round(pos) !== passed) soundTick();
      $('name').textContent = wheelList[mod(Math.round(pos), n)].name;
      if (t < 1) { setTimeout(frame, 16); return; }
      done();
    })();
  });
  busy = false; apply(result.state); show(winner, prize);
  $('org').textContent = [winner.code, winner.org].filter(Boolean).join(' · '); render(true); drawWheel();
}
function applyModel() {
  $('stage').classList.toggle('roda', model === 'roda');
  document.querySelectorAll('[data-model]').forEach(b => b.classList.toggle('on', b.dataset.model === model));
  showPower(0); idle(); render();
}
addEventListener('resize', drawWheel);
document.addEventListener('fullscreenchange', () => setTimeout(drawWheel, 100));

// Tahan tombol: makin lama ditahan, makin kencang putarannya. Lepas untuk memutar.
let power = 0, chargeStart = 0, chargeTimer = 0;
function showPower(p) { power = p; const lv = p ? Math.max(1, Math.round(p * 10)) : 0;
  document.querySelectorAll('.power .bar i').forEach((e, i) => e.classList.toggle('on', i < lv)); $('level').textContent = `Level ${lv}`; }
function startCharge() {
  if (model !== 'roda' || busy || chargeStart || $('all').disabled) return;
  chargeStart = performance.now(); $('all').classList.add('charging'); showPower(.1);
  chargeTimer = setInterval(() => showPower(Math.min(1, .1 + (performance.now() - chargeStart) / 2500)), 40);
}
function endCharge(spinNow) {
  if (!chargeStart) return;
  clearInterval(chargeTimer); chargeStart = 0; $('all').classList.remove('charging');
  if (spinNow) spinWheel(power); else showPower(0);
}
$('all').addEventListener('pointerdown', e => { if (e.button) return; try { $('all').setPointerCapture(e.pointerId); } catch {} startCharge(); });
$('all').addEventListener('pointerup', () => endCharge(true));
$('all').addEventListener('pointercancel', () => endCharge(false));
$('all').addEventListener('contextmenu', e => e.preventDefault());
addEventListener('blur', () => endCharge(false));
document.addEventListener('keyup', e => { if (e.code === 'Space' && chargeStart) { e.preventDefault(); endCharge(true); } });

const resetForm = () => { editing = null; $('form').reset(); $('pSave').textContent = 'Tambah'; };
$('all').onclick = e => { if (model !== 'roda') draw(true); else if (e.detail === 0) spinWheel(.5); };
$('step').onclick = () => draw(false);
$('cats').onchange = () => {
  registeredOnly = $('regOnly').checked;
  off = [...document.querySelectorAll('#cats [data-cat]:not(:checked)')].map(i => +i.value);
  save(); idle(); render(); };
// Semua perubahan data lewat server; balasannya adalah keadaan terbaru.
async function mutate(url, method, body) {
  try { apply(await api(url, method, body)); return true; } catch (error) { await warn(error); return false; }
}
$('form').onsubmit = async e => { e.preventDefault(); const name = $('pName').value.trim(), quantity = Math.max(1, parseInt($('pQty').value) || 1); if (!name) return;
  $('pSave').disabled = true;
  if (await mutate(APP.urls.prizes, 'POST', {id: editing, name, quantity})) { resetForm(); idle(); render(); }
  $('pSave').disabled = false; };
$('reset').onclick = async () => { if (!(await ask('Ulangi undian dari awal? Semua pemenang akan dihapus. Hadiah tetap ada.'))) return;
  if (await mutate(APP.urls.reset, 'POST')) { current = null; idle(); render(); } };
$('showRecap').onclick = () => { $('mWin').close(); $('mRecap').showModal(); };
$('excel').onclick = () => { location.href = APP.urls.export; };
$('sound').onclick = () => { soundOn = !soundOn; if (!soundOn) soundStop(); save(); soundLabel(); };
soundLabel();
$('back').onclick = () => { location.href = APP.urls.back; };
$('full').onclick = () => document.fullscreenElement ? document.exitFullscreen() : $('stage').requestFullscreen();
document.addEventListener('fullscreenchange', () => { $('full').textContent = document.fullscreenElement ? 'Kecilkan layar' : 'Layar penuh'; });
$('file').onchange = () => { const f = $('file').files[0]; if (!f) return; const img = new Image();
  img.onload = () => { const s = Math.min(1, 320 / Math.max(img.width, img.height)), c = document.createElement('canvas');
    c.width = img.width * s; c.height = img.height * s; c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
    logos[slot] = c.toDataURL('image/png'); URL.revokeObjectURL(img.src); $('file').value = ''; save(); render(true); };
  img.src = URL.createObjectURL(f); };
document.addEventListener('click', async e => {
  const b = e.target.closest('button'); if (!b) { if (e.target.tagName === 'DIALOG') e.target.close(); return; }
  const d = b.dataset;
  if (d.open) { resetForm(); if (!pending) { await refresh().catch(warn); idle(); render(); } $(d.open).showModal(); }
  if ('close' in d) b.closest('dialog').close();
  if (d.logo) { slot = +d.logo; $('file').click(); }
  if (d.model) { model = d.model; save(); $('mModel').close(); applyModel(); }
  if (d.pick) { current = +d.pick; idle(); render(); $('mPrize').close(); }
  if (d.edit) { const p = prizes.find(x => x.id === +d.edit); editing = p.id; $('pName').value = p.n; $('pQty').value = p.q; $('pSave').textContent = 'Simpan'; $('pName').focus(); }
  if (d.del && await ask('Hapus hadiah ini?')) { if (await mutate(`${APP.urls.prizes}/${d.del}`, 'DELETE')) { resetForm(); idle(); render(); } }
  if (d.absent && await ask('Tandai pemenang ini tidak hadir? Setelah itu hadiahnya bisa diundi lagi.')) {
    const won = winners.find(w => w.id === +d.absent);
    if (won && await mutate(`${APP.urls.winners}/${d.absent}/absent`, 'POST')) { current = won.prize; $('mWin').close(); idle(); render(); }
  }
});
document.addEventListener('keydown', e => { if (e.code === 'Space' && !e.repeat && !document.querySelector('dialog[open]') && !['BUTTON','INPUT'].includes(e.target.tagName)) { e.preventDefault(); if (model === 'roda') startCharge(); else draw(!pending); } });
apply(APP.state);
applyModel();
@endverbatim
</script>
