<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>Music Slider</title>
  <link rel="stylesheet" href="{{ asset('music-slider/style.css') }}">
  @if ($tracks->isNotEmpty())
    <link rel="icon" href="{{ $tracks[0]['image'] }}">
  @endif
</head>
<body>
<main class="app" id="app">
  <h1 class="app-title">Music Slider</h1>

  @if ($tracks->isEmpty())
    <p class="empty">Belum ada musik. Tambahkan lewat panel admin di <code>/admin</code>.</p>
  @else
    {{-- ===== Slider horizontal ===== --}}
    <section class="slider" aria-roledescription="carousel" aria-label="Daftar musik">
      <button class="nav" id="slider-prev" type="button" aria-label="Musik sebelumnya">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
      </button>

      <div class="stage is-booting" id="stage" tabindex="0" aria-live="polite">
        @foreach ($tracks as $i => $t)
          <figure class="slide" data-index="{{ $i }}" role="group" aria-roledescription="slide" aria-label="{{ $i + 1 }} dari {{ $tracks->count() }}">
            <img src="{{ $t['image'] }}" alt="{{ $t['headline'] }}" draggable="false" loading="{{ $i < 3 ? 'eager' : 'lazy' }}">
            <figcaption>{{ $t['title'] }}</figcaption>
          </figure>
        @endforeach
      </div>

      <button class="nav" id="slider-next" type="button" aria-label="Musik berikutnya">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
      </button>
    </section>

    <div class="dots" id="dots"></div>

    <div class="layout">
      {{-- ===== Pemutar ===== --}}
      <section class="card player" aria-label="Pemutar musik">
        <div class="meta" id="counter">1 / {{ $tracks->count() }}</div>

        <div class="now swap">
          <img class="cover" id="cover" src="" alt="">
          <div class="now-text">
            <div class="t-title" id="track-title"></div>
            <div class="t-artist" id="track-artist"></div>
            <a class="spotify" id="spotify" href="#" target="_blank" rel="noopener" hidden>Buka di Spotify ↗</a>
          </div>
        </div>

        <div class="progress">
          <div class="bar-hit" id="progress-hit" role="slider" tabindex="0" aria-label="Posisi lagu" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
            <div class="bar"><div class="bar-fill" id="progress-fill"></div></div>
          </div>
          <div class="times"><span id="current-time">0:00</span><span id="total-time">0:00</span></div>
        </div>

        <div class="controls">
          <button class="ctl" id="prev-track" type="button" aria-label="Lagu sebelumnya">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><polygon points="19 20 9 12 19 4"/><rect x="4" y="4" width="3" height="16"/></svg>
          </button>
          <button class="ctl play" id="play-pause" type="button" aria-label="Putar">
            <svg id="play-icon" width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><polygon points="6 3 20 12 6 21"/></svg>
            <svg id="pause-icon" width="22" height="22" viewBox="0 0 24 24" fill="currentColor" hidden><rect x="5" y="3" width="5" height="18"/><rect x="14" y="3" width="5" height="18"/></svg>
          </button>
          <button class="ctl" id="next-track" type="button" aria-label="Lagu berikutnya">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 4 15 12 5 20"/><rect x="17" y="4" width="3" height="16"/></svg>
          </button>
        </div>

        <div class="volume">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14M15.54 8.46a5 5 0 0 1 0 7.07"/></svg>
          <div class="vol-hit" id="volume-hit" role="slider" tabindex="0" aria-label="Volume" aria-valuemin="0" aria-valuemax="100" aria-valuenow="70">
            <div class="bar thin"><div class="bar-fill" id="volume-fill"></div></div>
          </div>
        </div>
      </section>

      {{-- ===== Info + lirik ===== --}}
      <section class="card details" aria-label="Info dan lirik">
        <h2 class="headline swap" id="headline"></h2>
        <p class="desc swap" id="description"></p>
        <div class="lyrics swap" id="lyrics" aria-label="Lirik lagu"></div>
      </section>
    </div>
  @endif
</main>

<audio id="audio" preload="metadata"></audio>

@if ($tracks->isNotEmpty())
  <script>window.__TRACKS__ = {{ \Illuminate\Support\Js::from($tracks) }};</script>
  <script src="{{ asset('music-slider/slider.js') }}" defer></script>
@endif
</body>
</html>