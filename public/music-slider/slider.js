(() => {
  'use strict';

  const tracks = window.__TRACKS__ || [];
  const n = tracks.length;
  if (!n) return;

  const $ = (id) => document.getElementById(id);
  const app = $('app');
  const stage = $('stage');
  const slides = Array.from(stage.querySelectorAll('.slide'));
  const dotsEl = $('dots');
  const audio = $('audio');
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  const el = {
    counter: $('counter'), cover: $('cover'), title: $('track-title'), artist: $('track-artist'),
    spotify: $('spotify'), headline: $('headline'), desc: $('description'), lyrics: $('lyrics'),
    fill: $('progress-fill'), hit: $('progress-hit'), cur: $('current-time'), total: $('total-time'),
    play: $('play-pause'), playIcon: $('play-icon'), pauseIcon: $('pause-icon'),
    volHit: $('volume-hit'), volFill: $('volume-fill'),
  };

  const SIDE_OPACITY = [1, 0.55, 0.3];
  const clamp = (v, a, b) => Math.min(b, Math.max(a, v));
  const wrap = (i) => ((i % n) + n) % n;

  let active = 0;
  let range = 1;                 // berapa slide yang terlihat di kiri/kanan (1 atau 2)
  let playing = false;           // niat pengguna: sedang memutar atau tidak
  let userVolume = 0.7;
  let lines = [];                // hasil parse LRC lagu aktif
  let lineIdx = -1;
  let swapTimer = 0;
  let loadToken = 0;
  let fadeId = 0;
  let switching = false;         // true selama proses pindah lagu (abaikan event play/pause bawaan)
  let pendingFraction = null;    // seek yang diminta sebelum metadata audio siap
  const prevD = slides.map(() => 0);

  /* ============================== LRC ============================== */
  function parseLRC(text) {
    const out = [];
    if (!text) return out;
    const tag = /\[(\d{1,3}):(\d{2})(?:[.:](\d{1,3}))?\]/g;
    for (const raw of text.split(/\r?\n/)) {
      const times = [];
      let last = 0;
      let m;
      tag.lastIndex = 0;
      while ((m = tag.exec(raw))) {
        const frac = m[3] ? parseInt(m[3], 10) / 10 ** m[3].length : 0;   // .5 / .50 / .500 dihitung benar
        times.push(parseInt(m[1], 10) * 60 + parseInt(m[2], 10) + frac);
        last = tag.lastIndex;
      }
      const textLine = raw.slice(last).trim();
      if (times.length && textLine) times.forEach((time) => out.push({ time, text: textLine }));
    }
    return out.sort((a, b) => a.time - b.time);
  }

  function buildLyrics() {
    lines = parseLRC(tracks[active].lrc);
    lineIdx = -1;
    el.lyrics.scrollTop = 0;
    el.lyrics.replaceChildren();
    if (!lines.length) {
      const p = document.createElement('p');
      p.className = 'no-lyrics';
      p.textContent = 'Lirik belum tersedia.';
      el.lyrics.append(p);
      return;
    }
    const frag = document.createDocumentFragment();
    lines.forEach((l, i) => {
      const d = document.createElement('div');
      d.className = 'line';
      d.dataset.i = i;
      d.textContent = l.text;
      d.title = `Lompat ke ${fmt(l.time)}`;
      frag.append(d);
    });
    el.lyrics.append(frag);
  }

  function syncLyrics(t) {
    if (!lines.length) return;
    let lo = 0, hi = lines.length - 1, idx = -1;          // pencarian biner: baris terakhir dengan time <= t
    while (lo <= hi) {
      const mid = (lo + hi) >> 1;
      if (lines[mid].time <= t) { idx = mid; lo = mid + 1; } else { hi = mid - 1; }
    }
    if (idx === lineIdx) return;
    const nodes = el.lyrics.querySelectorAll('.line');
    nodes[lineIdx]?.classList.remove('active');
    lineIdx = idx;
    const node = nodes[idx];
    if (!node) {                                           // sebelum baris pertama: kembali ke atas
      el.lyrics.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
      return;
    }
    node.classList.add('active');
    // Scroll hanya di dalam kotak lirik (tidak menggeser halaman seperti scrollIntoView)
    el.lyrics.scrollTo({
      top: node.offsetTop - el.lyrics.clientHeight / 2 + node.offsetHeight / 2,
      behavior: reduceMotion ? 'auto' : 'smooth',
    });
  }

  el.lyrics.addEventListener('click', (e) => {
    const node = e.target.closest('.line');
    if (!node) return;
    seekTo(lines[+node.dataset.i].time);
  });

  /* ============================== Slider ============================== */
  function dist(i) {                                       // jarak sirkular terpendek ke slide aktif
    const half = Math.floor(n / 2);
    return ((i - active + half) % n + n) % n - half;
  }

  function layout(prevActive = active) {
    const jumped = [];
    slides.forEach((s, i) => {
      const d = dist(i);
      const abs = Math.abs(d);
      const hidden = abs > range;
      const expected = prevD[i] - (active - prevActive);
      if (d !== expected) { s.classList.add('jump'); jumped.push(s); }   // melompat dari ujung ke ujung

      s.style.setProperty('--d', clamp(d, -(range + 1), range + 1));
      s.style.setProperty('--abs', Math.min(abs, range + 1));
      s.style.setProperty('--o', hidden ? 0 : SIDE_OPACITY[abs]);
      s.classList.toggle('is-active', d === 0);
      s.setAttribute('aria-hidden', hidden ? 'true' : 'false');
      s.inert = hidden;
      prevD[i] = d;
    });
    if (jumped.length) {
      void stage.offsetWidth;                              // terapkan posisi baru tanpa animasi
      requestAnimationFrame(() => jumped.forEach((s) => s.classList.remove('jump')));
    }
    dots.forEach((b, i) => {
      b.classList.toggle('is-active', i === active);
      b.setAttribute('aria-current', i === active ? 'true' : 'false');
    });
  }

  function measure() {
    const size = slides[0].offsetWidth || 1;
    const r = stage.clientWidth >= size * 3.68 ? 2 : 1;
    if (r !== range) { range = r; layout(); }
  }

  const dots = tracks.map((t, i) => {
    const b = document.createElement('button');
    b.type = 'button';
    b.className = 'dot';
    b.setAttribute('aria-label', `Pilih lagu ${t.title}`);
    b.addEventListener('click', () => goTo(i));
    dotsEl.append(b);
    return b;
  });

  function go(step) { goTo(active + step, step > 0 ? 1 : -1); }

  function goTo(i, dir) {
    i = wrap(i);
    if (i === active) return;
    if (dir === undefined) dir = dist(i) > 0 ? 1 : -1;
    const prevActive = active;
    active = i;
    layout(prevActive);
    swapContent(dir);
    loadAudio();
  }

  /* ============== Transisi konten: keluar -> ganti -> masuk dari sisi berlawanan ============== */
  function swapContent(dir) {
    app.style.setProperty('--dir', dir);
    clearTimeout(swapTimer);
    app.classList.add('is-out');
    swapTimer = setTimeout(() => {
      renderContent();
      app.classList.add('is-pre');
      app.classList.remove('is-out');
      void app.offsetWidth;
      app.classList.remove('is-pre');
    }, reduceMotion ? 0 : 230);
  }

  function renderContent() {
    const t = tracks[active];
    el.counter.textContent = `${active + 1} / ${n}`;
    el.cover.src = t.cover || t.image;
    el.cover.alt = t.title;
    el.title.textContent = t.title;
    el.artist.textContent = t.artist;
    el.headline.textContent = t.headline;
    el.desc.textContent = t.description || '';
    el.desc.hidden = !t.description;
    if (t.spotify) { el.spotify.href = t.spotify; el.spotify.hidden = false; } else { el.spotify.hidden = true; }
    document.title = `${t.title} — ${t.artist}`;
    buildLyrics();
    setProgress(audio.currentTime || 0, getDuration());
    syncLyrics(audio.currentTime || 0);
    updatePlayUI();
    setMediaSession(t);
  }

  /* ============================== Audio ============================== */
  function fadeVolume(to, ms) {
    const id = ++fadeId;
    const from = audio.volume;
    const t0 = performance.now();
    if (reduceMotion || ms <= 0) { audio.volume = to; return Promise.resolve(); }
    return new Promise((resolve) => {
      const step = (now) => {
        if (id !== fadeId) return resolve();
        const k = Math.min(1, (now - t0) / ms);
        audio.volume = from + (to - from) * k;
        if (k < 1) requestAnimationFrame(step); else resolve();
      };
      requestAnimationFrame(step);
      setTimeout(() => { if (id === fadeId) { audio.volume = to; } resolve(); }, ms + 60);   // jaga-jaga tab di background
    });
  }

  async function loadAudio() {
    const token = ++loadToken;
    switching = true;
    pendingFraction = null;
    try {
      if (playing && !audio.paused && !audio.ended) await fadeVolume(0, 160);
      if (token !== loadToken) return;
      audio.src = tracks[active].audio;
      if (!playing) { audio.volume = userVolume; return; }
      audio.volume = 0;
      try {
        await audio.play();
      } catch (err) {
        if (token === loadToken) setPlaying(false);
        audio.volume = userVolume;
        return;
      }
      if (token === loadToken) fadeVolume(userVolume, 350);
    } finally {
      if (token === loadToken) { switching = false; updatePlayUI(); }
    }
  }

  // Ikon berganti: segitiga (putar / lanjutkan) <-> dua garis (jeda). Label hanya untuk pembaca layar.
  function updatePlayUI() {
    const label = playing ? 'Jeda' : (audio.currentTime > 0.5 ? 'Lanjutkan' : 'Putar');
    el.play.setAttribute('aria-label', label);
    el.play.title = label;
    el.play.setAttribute('aria-pressed', String(playing));
    // Elemen <svg> tidak punya properti .hidden (hanya HTMLElement), jadi pakai atribut langsung.
    el.playIcon.toggleAttribute('hidden', playing);
    el.pauseIcon.toggleAttribute('hidden', !playing);
  }

  function setPlaying(v) {
    playing = v;
    updatePlayUI();
    if ('mediaSession' in navigator) navigator.mediaSession.playbackState = v ? 'playing' : 'paused';
  }

  async function togglePlay() {
    if (playing) {
      setPlaying(false);
      await fadeVolume(0, 150);
      if (!playing) audio.pause();
      audio.volume = userVolume;
    } else {
      setPlaying(true);
      audio.volume = 0;
      try { await audio.play(); } catch (err) { setPlaying(false); audio.volume = userVolume; return; }
      fadeVolume(userVolume, 300);
    }
  }

  // Durasi yang andal: sebagian server/format memberi audio.duration = Infinity/NaN, jadi pakai rentang seekable.
  function getDuration() {
    const d = audio.duration;
    if (isFinite(d) && d > 0) return d;
    const s = audio.seekable;
    return s && s.length ? s.end(s.length - 1) : NaN;
  }

  const fmt = (s) => {
    if (!isFinite(s)) return '0:00';
    const m = Math.floor(s / 60), r = Math.floor(s % 60);
    return `${m}:${r < 10 ? '0' : ''}${r}`;
  };

  function setProgress(t, dur) {
    const pct = dur > 0 ? clamp((t / dur) * 100, 0, 100) : 0;
    el.fill.style.width = pct + '%';
    el.cur.textContent = fmt(t);
    el.total.textContent = fmt(dur);
    el.hit.setAttribute('aria-valuenow', Math.round(pct));
  }

  audio.addEventListener('timeupdate', () => { setProgress(audio.currentTime, getDuration()); syncLyrics(audio.currentTime); });
  audio.addEventListener('durationchange', () => setProgress(audio.currentTime, getDuration()));
  audio.addEventListener('loadedmetadata', () => {
    if (pendingFraction !== null && getDuration() > 0) { const k = pendingFraction; pendingFraction = null; seekTo(k * getDuration()); }
    else setProgress(audio.currentTime, getDuration());
  });
  audio.addEventListener('ended', () => {
    if (n === 1) { audio.currentTime = 0; audio.play().catch(() => setPlaying(false)); } else { go(1); }
  });
  // Sinkronkan tombol jika audio dijeda/diputar dari luar (tombol media, headset dicabut, dll.)
  audio.addEventListener('pause', () => { if (!switching && playing && !audio.ended) setPlaying(false); });
  audio.addEventListener('play', () => { if (!switching && !playing) setPlaying(true); });

  /* Pindah waktu: dipakai bar timer, tombol keyboard, dan klik baris lirik.
     Progress & lirik langsung ikut berpindah (tidak menunggu event timeupdate). */
  function seekTo(sec) {
    const dur = getDuration();
    sec = clamp(sec, 0, isFinite(dur) ? dur : Infinity);
    audio.currentTime = sec;
    setProgress(sec, dur);
    syncLyrics(sec);
    updatePlayUI();
  }

  function seekFraction(k) {
    const dur = getDuration();
    if (dur > 0) { seekTo(k * dur); return; }
    pendingFraction = k;                                   // metadata belum siap: terapkan nanti
    el.fill.style.width = k * 100 + '%';
  }

  /* ============ Slider bar (progress & volume) lewat pointer: mouse + sentuh ============ */
  function bindBar(hit, onValue, onKey) {
    let down = false;
    const apply = (e) => {
      const r = hit.getBoundingClientRect();
      onValue(clamp((e.clientX - r.left) / r.width, 0, 1));
    };
    hit.addEventListener('pointerdown', (e) => { down = true; hit.setPointerCapture(e.pointerId); apply(e); });
    hit.addEventListener('pointermove', (e) => { if (down) apply(e); });
    ['pointerup', 'pointercancel'].forEach((ev) => hit.addEventListener(ev, () => { down = false; }));
    hit.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowRight' || e.key === 'ArrowUp') { onKey(1); e.preventDefault(); }
      if (e.key === 'ArrowLeft' || e.key === 'ArrowDown') { onKey(-1); e.preventDefault(); }
    });
  }

  bindBar(el.hit, seekFraction, (s) => seekTo(audio.currentTime + s * 5));

  function setVolume(v) {
    userVolume = clamp(v, 0, 1);
    fadeId++;                                              // batalkan fade yang sedang berjalan
    audio.volume = userVolume;
    el.volFill.style.width = userVolume * 100 + '%';
    el.volHit.setAttribute('aria-valuenow', Math.round(userVolume * 100));
    try { localStorage.setItem('ms-volume', String(userVolume)); } catch (e) { /* abaikan */ }
  }
  bindBar(el.volHit, setVolume, (s) => setVolume(userVolume + s * 0.05));

  /* ============================== Kontrol & input ============================== */
  $('slider-prev').addEventListener('click', () => go(-1));
  $('slider-next').addEventListener('click', () => go(1));
  $('prev-track').addEventListener('click', () => go(-1));
  $('next-track').addEventListener('click', () => go(1));
  el.play.addEventListener('click', togglePlay);

  slides.forEach((s, i) => s.addEventListener('click', () => {
    if (!suppressClick) goTo(i);
  }));

  // Geser (drag / swipe) dengan slide mengikuti jari/kursor
  let drag = null;
  let suppressClick = false;
  stage.addEventListener('pointerdown', (e) => {
    if (e.pointerType === 'mouse' && e.button !== 0) return;
    drag = { id: e.pointerId, x: e.clientX, dx: 0, moved: false };
  });
  stage.addEventListener('pointermove', (e) => {
    if (!drag || e.pointerId !== drag.id) return;
    drag.dx = e.clientX - drag.x;
    if (!drag.moved && Math.abs(drag.dx) > 6) {
      drag.moved = true;
      stage.classList.add('dragging');
      stage.setPointerCapture(e.pointerId);
    }
    if (drag.moved) stage.style.setProperty('--drag', drag.dx + 'px');
  });
  const endDrag = (e) => {
    if (!drag || e.pointerId !== drag.id) return;
    const { dx, moved } = drag;
    drag = null;
    stage.classList.remove('dragging');
    stage.style.setProperty('--drag', '0px');
    if (!moved) return;
    suppressClick = true;
    setTimeout(() => { suppressClick = false; }, 0);
    const threshold = Math.min(80, slides[0].offsetWidth * 0.2);
    if (dx <= -threshold) go(1); else if (dx >= threshold) go(-1);
  };
  stage.addEventListener('pointerup', endDrag);
  stage.addEventListener('pointercancel', endDrag);

  // Keyboard & trackpad horizontal
  stage.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowRight') { go(1); e.preventDefault(); }
    else if (e.key === 'ArrowLeft') { go(-1); e.preventDefault(); }
    else if (e.key === 'Home') { goTo(0); e.preventDefault(); }
    else if (e.key === 'End') { goTo(n - 1); e.preventDefault(); }
  });
  let wheelLock = false;
  stage.addEventListener('wheel', (e) => {
    if (Math.abs(e.deltaX) > Math.abs(e.deltaY) && Math.abs(e.deltaX) > 24) {
      e.preventDefault();
      if (wheelLock) return;
      wheelLock = true;
      setTimeout(() => { wheelLock = false; }, 500);
      go(e.deltaX > 0 ? 1 : -1);
    }
  }, { passive: false });

  /* Kontrol dari layar kunci / headset */
  function setMediaSession(t) {
    if (!('mediaSession' in navigator) || !window.MediaMetadata) return;
    navigator.mediaSession.metadata = new MediaMetadata({
      title: t.title, artist: t.artist, artwork: [{ src: t.cover || t.image }],
    });
  }
  if ('mediaSession' in navigator) {
    const set = (a, fn) => { try { navigator.mediaSession.setActionHandler(a, fn); } catch (e) { /* tidak didukung */ } };
    set('previoustrack', () => go(-1));
    set('nexttrack', () => go(1));
    set('play', () => { if (!playing) togglePlay(); });
    set('pause', () => { if (playing) togglePlay(); });
  }

  /* ============================== Init ============================== */
  try {
    const saved = parseFloat(localStorage.getItem('ms-volume'));
    if (isFinite(saved)) userVolume = clamp(saved, 0, 1);
  } catch (e) { /* abaikan */ }
  setVolume(userVolume);

  tracks.forEach((t) => { const im = new Image(); im.src = t.cover || t.image; });   // preload cover agar tidak "pop"

  audio.src = tracks[0].audio;
  setPlaying(false);
  renderContent();
  range = stage.clientWidth >= (slides[0].offsetWidth || 1) * 3.68 ? 2 : 1;
  layout();
  requestAnimationFrame(() => requestAnimationFrame(() => stage.classList.remove('is-booting')));
  if ('ResizeObserver' in window) new ResizeObserver(measure).observe(stage); else window.addEventListener('resize', measure);
})();