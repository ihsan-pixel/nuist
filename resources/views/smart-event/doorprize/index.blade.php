<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Undian Doorprize — {{ $event->name }}</title>
    @include('smart-event.doorprize._styles')
</head>
<body>
<main class="stage" id="stage">
  <div class="bg" id="bg" aria-hidden="true"><div class="pattern"></div><svg class="wave w1" viewBox="0 0 2400 200" preserveAspectRatio="none"><path d="M0 80q150 -70 300 0t300 0q150 -70 300 0t300 0q150 -70 300 0t300 0q150 -70 300 0t300 0V200H0Z" fill="#2e9e6b" opacity="0.22"/></svg><svg class="wave w2" viewBox="0 0 2400 200" preserveAspectRatio="none"><path d="M0 110q150 -55 300 0t300 0q150 -55 300 0t300 0q150 -55 300 0t300 0q150 -55 300 0t300 0V200H0Z" fill="#e0a526" opacity="0.28"/></svg><svg class="wave w3" viewBox="0 0 2400 200" preserveAspectRatio="none"><path d="M0 150q150 -40 300 0t300 0q150 -40 300 0t300 0q150 -40 300 0t300 0q150 -40 300 0t300 0V200H0Z" fill="#0b6b43" opacity="0.9"/></svg></div>
  <svg class="bunting" id="bunting" preserveAspectRatio="none" viewBox="0 0 1200 58" aria-hidden="true"></svg>
  <header class="head">
    <div class="titles">
  <div class="event">{{ $event->name }}</div>
  <div class="title">Undian Doorprize</div>
  <div class="total" id="total"></div>
      </div>
    <div class="logos" id="logos"></div>
  </header>
  <canvas class="wheel" id="wheel" role="img" aria-label="Roda nama peserta"></canvas>
  <input type="file" id="file" accept="image/*" hidden>
  <section class="card">
    <div class="prize" id="prizeLabel"></div>
    <div class="congrats" id="congrats"></div>
    <div class="code" id="code">
      <div class="box pre" id="pre">???</div><div class="dash">-</div>
    </div>
    <div class="name" id="name"></div>
    <div class="org" id="org"></div>
  </section>
  <div class="actions">
    <button class="draw" id="all">Undi Sekaligus</button>
    <button class="draw step" id="step">Putar Kategori</button>
  </div>
  <div class="power"><span>Kecepatan</span><span class="bar"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></span><output id="level">Level 0</output></div>
  <nav class="dock">
    <button data-open="mModel">Model Undian</button>
    <button data-open="mPrize">Hadiah</button>
    <button data-open="mCat">Peserta <span id="count"></span></button>
    <button data-open="mWin">Pemenang <span id="wcount"></span></button>
    <button id="full">Layar penuh</button>
    <button id="sound">Suara: nyala</button>
    <button id="reset">Ulangi Undian</button>
    <button id="back">Kembali</button>
  </nav>

  <dialog id="mPrize">
    <div class="mh">Daftar Hadiah <button data-close>✕</button></div>
    <div class="mb">
      <form class="add" id="form">
        <input id="pName" placeholder="Nama hadiah" maxlength="60" required>
        <input id="pQty" type="number" min="1" max="500" value="1" title="Jumlah" required>
        <button class="save" id="pSave">Tambah</button>
      </form>
      <div id="prizes"></div>
    </div>
  </dialog>
  <dialog id="mModel">
    <div class="mh">Pilih Model Undian <button data-close>✕</button></div>
    <div class="mb">
      <button class="choice" data-model="nomor">Nomor Peserta<small>Kategori dan angka diputar, sekaligus atau bertahap.</small></button>
      <button class="choice" data-model="roda">Roda Nama<small>Setengah roda berisi nama peserta secara acak.</small></button>
    </div>
  </dialog>
  <dialog id="mCat">
    <div class="mh">Peserta yang Ikut Diundi <button data-close>✕</button></div>
    <div class="mb" id="cats"></div>
  </dialog>
  <dialog id="mRecap">
    <div class="mh">Daftar Pemenang Doorprize — {{ $event->name }} <button data-close>✕</button></div>
    <div class="mb" id="recap"></div>
  </dialog>
  <dialog id="mAsk">
    <div class="mh">Konfirmasi</div>
    <div class="mb"><p id="askText"></p><div class="ask"><button id="askNo">Batal</button><button class="save" id="askYes">Ya</button></div></div>
  </dialog>
  <dialog id="mWin">
    <div class="mh">Daftar Pemenang <button data-close>✕</button></div>
    <div class="mb">
      <div class="recap-actions"><button class="save" id="showRecap">Tayangkan rekap</button><button id="excel">Unduh Excel</button></div>
      <div id="history"></div>
    </div>
  </dialog>
</main>
@php
    // Logo disisipkan langsung agar tidak bergantung pada salinan berkas di folder publik server.
    $logo = public_path('images/logo-maarif-nu-qr.png');
    $config = [
        'event' => $event->id,
        'csrf' => csrf_token(),
        'logo' => is_file($logo) ? 'data:image/png;base64,'.base64_encode(file_get_contents($logo)) : null,
        'state' => $state,
        'urls' => [
            'state' => route('smart-event.doorprize.state', $event, false),
            'draw' => route('smart-event.doorprize.draw', $event, false),
            'prizes' => route('smart-event.doorprize.prizes.store', $event, false),
            'winners' => route('smart-event.doorprize.index', $event, false).'/winners',
            'reset' => route('smart-event.doorprize.reset', $event, false),
            'applause' => route('smart-event.sound.applause', [], false),
            'export' => route('smart-event.doorprize.export', $event, false),
            'back' => route('smart-event.events.show', $event, false),
        ],
    ];
@endphp
<script>window.DOORPRIZE = {{ \Illuminate\Support\Js::from($config) }};</script>
@include('smart-event.doorprize._script')
</body>
</html>
