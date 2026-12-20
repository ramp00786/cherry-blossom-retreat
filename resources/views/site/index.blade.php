@php
  $s = $c['settings']; $nav = $c['nav']; $hero = $c['hero']; $mq = $c['marquee']; $about = $c['about'];
  $feat = $c['features']; $rooms = $c['rooms']; $am = $c['amenities']; $gal = $c['gallery']; $day = $c['day'];
  $ex = $c['explore']; $rv = $c['reviews']; $book = $c['book']; $ct = $c['contact']; $ft = $c['footer'];
  $icons = config('cms_icons.amenity');
@endphp
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  @if (!empty($s['ga_id']))
  <script async src="https://www.googletagmanager.com/gtag/js?id={{ $s['ga_id'] }}"></script>
  <script src="{{ asset('js/analytics.js') }}?v=1" data-ga-id="{{ $s['ga_id'] }}"></script>
  @endif
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>{{ $s['meta_title'] }}</title>
  <meta name="description" content="{{ $s['meta_description'] }}" />
  <meta name="theme-color" content="#0c1a17" />
  <meta property="og:title" content="{{ $s['meta_title'] }}" />
  <meta property="og:description" content="{{ $s['share_text'] }}" />
  <meta property="og:image" content="{{ cms_img($s['share_image']) }}" />
  <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml" />
  <link rel="stylesheet" href="{{ asset('css/fonts.css') }}?v=1" />
  <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=6" />
  <link rel="stylesheet" href="{{ route('theme.css', ['v' => $themeVersion]) }}" />
</head>
<body>

  <div class="preloader" id="preloader" aria-hidden="true">
    <div class="preloader__flower">
      <svg viewBox="0 0 100 100"><g class="pl-petals">
        <path d="M50 50 C38 34 40 14 50 8 C60 14 62 34 50 50Z"/>
        <path d="M50 50 C38 34 40 14 50 8 C60 14 62 34 50 50Z" transform="rotate(72 50 50)"/>
        <path d="M50 50 C38 34 40 14 50 8 C60 14 62 34 50 50Z" transform="rotate(144 50 50)"/>
        <path d="M50 50 C38 34 40 14 50 8 C60 14 62 34 50 50Z" transform="rotate(216 50 50)"/>
        <path d="M50 50 C38 34 40 14 50 8 C60 14 62 34 50 50Z" transform="rotate(288 50 50)"/>
      </g><circle cx="50" cy="50" r="5" fill="#d9a441"/></svg>
    </div>
    <p class="preloader__name">{{ $s['site_name'] }}</p>
    <div class="preloader__bar"><span id="preloaderBar"></span></div>
  </div>

  <div class="cursor" id="cursor"></div>
  <div class="cursor-dot" id="cursorDot"></div>

  <header class="nav" id="nav">
    <a href="#top" class="nav__brand" data-scroll>
      <span class="nav__logo">{{ $nav['logo'] }}</span>
      <span>{{ $nav['brand_main'] }}@if (!empty($nav['brand_em'])) <em>{{ $nav['brand_em'] }}</em>@endif</span>
    </a>
    <nav class="nav__links" id="navLinks">
      @foreach (cms_items($nav['links']) as $l)
      <a {!! cms_link($l['link']) !!}>{{ $l['label'] }}</a>
      @endforeach
    </nav>
    @if (!empty($nav['cta_label']))
    <a {!! cms_link($nav['cta_link']) !!} class="btn btn--small magnetic"><span>{{ $nav['cta_label'] }}</span></a>
    @endif
    <button class="nav__burger" id="burger" aria-label="Open menu"><span></span><span></span></button>
  </header>

  <main id="top">

    <section class="hero" id="hero">
      <canvas id="heroCanvas" class="hero__canvas"></canvas>
      <div class="hero__veil"></div>
      <div class="hero__content">
        @if (!empty($hero['eyebrow']))
        <p class="hero__eyebrow"><span class="line"></span> {{ $hero['eyebrow'] }}</p>
        @endif
        <h1 class="hero__title">
          <span class="hero__row"><span class="split">{{ $hero['title_1'] }}</span></span>
          <span class="hero__row"><span class="split italic">{{ $hero['title_2'] }}</span></span>
          <span class="hero__row"><span class="split">{{ $hero['title_3'] }}</span></span>
        </h1>
        @if (!empty($hero['subtitle']))
        <p class="hero__sub">{{ $hero['subtitle'] }}</p>
        @endif
        @if (cms_items($hero['buttons']))
        <div class="hero__cta">
          @foreach (cms_items($hero['buttons']) as $b)
          <a {!! cms_link($b['link']) !!} class="btn {{ $b['style'] === 'ghost' ? 'btn--ghost' : '' }} magnetic"><span>{{ $b['label'] }}</span></a>
          @endforeach
        </div>
        @endif
      </div>
      @if (!empty($hero['scroll_label']))
      <div class="hero__scroll"><span>{{ $hero['scroll_label'] }}</span><i></i></div>
      @endif
      @if (!empty($hero['location']))
      <div class="hero__coords">{{ $hero['location'] }}</div>
      @endif
    </section>

    @if (cms_visible($mq) && cms_items($mq['items']))
    <div class="marquee" aria-hidden="true">
      <div class="marquee__track">
        @for ($i = 0; $i < 2; $i++)
        @foreach (cms_items($mq['items']) as $m)<span>{{ $m['text'] }}</span><b>{{ $mq['symbol'] }}</b>@endforeach

        @endfor
      </div>
    </div>
    @endif

    @if (cms_visible($about))
    <section class="about section" id="about">
      <div class="container about__grid">
        <div class="about__text">
          @if (!empty($about['eyebrow']))<p class="eyebrow">{{ $about['eyebrow'] }}</p>@endif
          <h2 class="reveal-words">@inline($about['heading'])</h2>
          @foreach (cms_items($about['paragraphs']) as $p)
          <p class="fade-up">@inline($p['text'])</p>
          @endforeach
          @if (!empty($about['sign_small']) || !empty($about['sign_text']))
          <div class="about__sign fade-up">
            @if (!empty($about['sign_small']))<span class="sig">{{ $about['sign_small'] }}</span>@endif
            @if (!empty($about['sign_text']))<span>{{ $about['sign_text'] }}</span>@endif
          </div>
          @endif
        </div>
        <div class="about__media">
          <figure class="frame frame--tall parallax-img" data-speed="-12">
            <img src="{{ cms_img($about['image_1']) }}" alt="{{ $about['image_1_alt'] }}" loading="lazy" />
            @if (!empty($about['image_1_caption']))<figcaption class="ph-label">{{ $about['image_1_caption'] }}</figcaption>@endif
          </figure>
          <figure class="frame frame--small parallax-img" data-speed="18">
            <img src="{{ cms_img($about['image_2']) }}" alt="{{ $about['image_2_alt'] }}" loading="lazy" />
            @if (!empty($about['image_2_caption']))<figcaption class="ph-label">{{ $about['image_2_caption'] }}</figcaption>@endif
          </figure>
          @if (!empty($about['badge_text']))
          <div class="about__badge">
            <svg viewBox="0 0 200 200" class="rotating-text">
              <defs><path id="circlePath" d="M100,100 m-75,0 a75,75 0 1,1 150,0 a75,75 0 1,1 -150,0"/></defs>
              <text><textPath href="#circlePath">{{ $about['badge_text'] }}</textPath></text>
            </svg>
            <span>{{ $about['badge_symbol'] }}</span>
          </div>
          @endif
        </div>
      </div>
    </section>
    @endif

    @if (cms_visible($feat) && cms_items($feat['items']))
    <section class="features">
      <div class="container features__grid">
        @foreach (cms_items($feat['items']) as $i => $f)
        <div class="feature fade-up"><span class="feature__num">{{ sprintf('%02d', $i + 1) }}</span><h3>{{ $f['title'] }}</h3><p>{{ $f['text'] }}</p></div>
        @endforeach
      </div>
    </section>
    @endif

    @if (cms_visible($rooms))
    <section class="rooms section" id="rooms">
      <div class="container">
        <div class="section-head">
          @if (!empty($rooms['eyebrow']))<p class="eyebrow">{{ $rooms['eyebrow'] }}</p>@endif
          <h2 class="split-lines">@inline($rooms['heading'])</h2>
          @if (!empty($rooms['subtitle']))<p class="section-head__sub fade-up">{{ $rooms['subtitle'] }}</p>@endif
        </div>
        <div class="rooms__grid">
          @foreach (cms_items($rooms['rooms']) as $r)
          <article class="room tilt">
            <div class="room__img frame"><img src="{{ cms_img($r['image']) }}" alt="{{ $r['alt'] }}" loading="lazy" /><figcaption class="ph-label">{{ $r['name'] }}</figcaption></div>
            <div class="room__body">
              @if ($r['tags'])<div class="room__tags">@foreach ($r['tags'] as $t)<span>{{ $t }}</span>@endforeach</div>@endif
              <h3>{{ $r['name'] }}</h3>
              <p>{{ $r['description'] }}</p>
              <a {!! cms_link($r['link']) !!} class="room__link">{{ $r['button'] }} <span>→</span></a>
            </div>
          </article>
          @endforeach
        </div>
      </div>
    </section>
    @endif

    @if (cms_visible($am))
    <section class="amenities section" id="amenities">
      <div class="container">
        <div class="section-head section-head--light">
          @if (!empty($am['eyebrow']))<p class="eyebrow">{{ $am['eyebrow'] }}</p>@endif
          <h2 class="split-lines">@inline($am['heading'])</h2>
        </div>
        <div class="amenities__grid">
          @foreach (cms_items($am['items']) as $a)
          <div class="amenity"><svg viewBox="0 0 24 24">{!! $icons[$a['icon']][1] ?? '' !!}</svg><h4>{{ $a['label'] }}</h4></div>
          @endforeach
        </div>
        @if (!empty($am['note']))<p class="amenities__note">{{ $am['note'] }}</p>@endif
      </div>
    </section>
    @endif

    @if (cms_visible($gal))
    <section class="gallery" id="gallery">
      <div class="gallery__pin">
        <div class="gallery__intro">
          @if (!empty($gal['eyebrow']))<p class="eyebrow">{{ $gal['eyebrow'] }}</p>@endif
          <h2>{{ $gal['heading_1'] }}@if (!empty($gal['heading_2']))<br/><em>{{ $gal['heading_2'] }}</em>@endif</h2>
          @if (!empty($gal['text']))<p>{{ $gal['text'] }}</p>@endif
          @if (!empty($gal['hint']))<p class="gallery__hint">{{ $gal['hint'] }}</p>@endif
          <div class="gallery__progress"><span id="galleryProgress"></span></div>
        </div>
        <div class="gallery__track" id="galleryTrack">
          @foreach (cms_items($gal['items']) as $i => $g)
          <figure class="g-item {{ $g['tall'] ? 'g-item--tall' : '' }} frame"><img src="{{ cms_img($g['image']) }}" alt="{{ $g['alt'] }}" loading="lazy" /><figcaption class="ph-label">{{ $g['caption'] }}</figcaption><span class="g-num">{{ sprintf('%02d', $i + 1) }}</span></figure>
          @endforeach
        </div>
      </div>
    </section>
    @endif

    @if (cms_visible($day))
    <section class="day section" id="day">
      <div class="container">
        <div class="section-head">
          @if (!empty($day['eyebrow']))<p class="eyebrow">{{ $day['eyebrow'] }}</p>@endif
          <h2 class="split-lines">@inline($day['heading'])</h2>
        </div>
        <div class="timeline">
          <svg class="timeline__line" viewBox="0 0 4 1000" preserveAspectRatio="none"><path id="timelinePath" d="M2 0 V1000"/></svg>
          @foreach (cms_items($day['items']) as $i => $t)
          <div class="t-item {{ $i % 2 ? 't-item--right' : '' }}">
            <div class="t-time">{{ $t['time'] }}</div>
            <div class="t-card"><h3>{{ $t['title'] }}</h3><p>{{ $t['text'] }}</p></div>
          </div>
          @endforeach
        </div>
      </div>
    </section>
    @endif

    @if (cms_visible($ex))
    <section class="explore section" id="explore">
      <div class="container">
        <div class="section-head section-head--light">
          @if (!empty($ex['eyebrow']))<p class="eyebrow">{{ $ex['eyebrow'] }}</p>@endif
          <h2 class="split-lines">@inline($ex['heading'])</h2>
        </div>
        <div class="stack">
          @foreach (cms_items($ex['places']) as $i => $p)
          <article class="stack__card stack__card--{{ $p['theme'] }}">
            <div class="stack__text"><span class="stack__idx">{{ sprintf('%02d', $i + 1) }}</span><h3>{{ $p['title'] }}</h3>@if (!empty($p['time']))<span class="stack__time">{{ $p['time'] }}</span>@endif<p>{{ $p['text'] }}</p></div>
            <div class="stack__img frame"><img src="{{ cms_img($p['image']) }}" alt="{{ $p['alt'] }}" loading="lazy" /><figcaption class="ph-label">{{ $p['caption'] }}</figcaption></div>
          </article>
          @endforeach
        </div>
      </div>
    </section>
    @endif

    @if (cms_visible($rv))
    <section class="reviews section" id="reviews">
      <div class="container reviews__grid">
        <div class="reviews__score">
          @if (!empty($rv['eyebrow']))<p class="eyebrow">{{ $rv['eyebrow'] }}</p>@endif
          <div class="score"><span class="score__num" data-count="{{ number_format($rv['score'], 1, '.', '') }}">0.0</span><span class="score__of">{{ $rv['score_of'] }}</span></div>
          @if (!empty($rv['score_label']))<p class="score__label">{{ $rv['score_label'] }}</p>@endif
          @foreach (cms_items($rv['chips']) as $chip)
          <div class="g-chip g-chip--{{ $chip['platform'] }}"><span class="g-chip__logo">{{ ['google' => 'G', 'mmt' => 'my', 'agoda' => 'a', 'booking' => 'B.'][$chip['platform']] }}</span><strong>{{ $chip['rating'] }}</strong><span class="stars">★★★★★</span><span>{{ $chip['label'] }}</span></div>
          @endforeach
          @if (cms_items($rv['bars']))
          <ul class="bars">
            @foreach (cms_items($rv['bars']) as $bar)
            <li><span>{{ $bar['label'] }}</span><i data-v="{{ round($bar['value'] / 10, 3) }}"></i><b>{{ number_format($bar['value'], 1) }}</b></li>
            @endforeach
          </ul>
          @endif
        </div>
        <div class="reviews__quotes">
          <div class="rv-wall" id="reviewWall" aria-label="Guest reviews, scrolling"></div>
          @if (!empty($rv['wall_text']))
          @php
            $wall = e(str_replace('{count}', (string) count($reviews), $rv['wall_text']));
            foreach (['Google' => 'google_url', 'MakeMyTrip' => 'mmt_url', 'Agoda' => 'agoda_url'] as $word => $key) {
              if (!empty($rv[$key])) $wall = preg_replace('/\b' . $word . '\b/', '<a ' . cms_link($rv[$key]) . '>' . $word . '</a>', $wall, 1);
            }
          @endphp
          <p class="reviews__src">{!! $wall !!}</p>
          @endif
        </div>
      </div>
      <script type="application/json" id="reviews-data">{!! json_encode($reviews, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
    </section>
    @endif

    @if (cms_visible($book))
    <section class="book section" id="book">
      <canvas class="book__petals" id="bookPetals"></canvas>
      <div class="container book__inner">
        @if (!empty($book['eyebrow']))<p class="eyebrow">{{ $book['eyebrow'] }}</p>@endif
        <h2 class="book__title"><span class="split-lines">@inline($book['title_1'])</span>@if (!empty($book['title_2']))<span class="split-lines">@inline($book['title_2'])</span>@endif</h2>
        @if (!empty($book['subtitle']))<p class="book__sub fade-up">{{ $book['subtitle'] }}</p>@endif
        @if (cms_items($book['platforms']))
        <div class="book__platforms">
          @foreach (cms_items($book['platforms']) as $pl)
          <a class="platform magnetic" {!! cms_link($pl['url']) !!}><strong>{{ $pl['name'] }}</strong><span>{{ $pl['sub'] }}</span></a>
          @endforeach
        </div>
        @endif

        @if ($book['form_enabled'])
        <form class="enquiry" id="enquiry">
          <div class="field"><label for="f-name">Name</label><input id="f-name" name="name" required maxlength="60" placeholder="Your name" /></div>
          <div class="field"><label for="f-in">Check-in</label><input id="f-in" name="checkin" type="date" required /></div>
          <div class="field"><label for="f-out">Check-out</label><input id="f-out" name="checkout" type="date" required /></div>
          <div class="field field--sm"><label for="f-guests">Guests</label><select id="f-guests" name="guests"><option>1</option><option selected>2</option><option>3</option><option>4</option><option>5+</option></select></div>
          <button class="btn magnetic" type="submit"><span>{{ $book['form_button'] }}</span></button>
        </form>
        @endif
      </div>
    </section>
    @endif

    @if (cms_visible($ct))
    <section class="contact section" id="contact">
      <div class="container contact__grid">
        <div class="contact__info">
          @if (!empty($ct['eyebrow']))<p class="eyebrow">{{ $ct['eyebrow'] }}</p>@endif
          <h2 class="split-lines">@inline($ct['heading'])</h2>
          <ul class="contact__list">
            <li><span>Address</span><p>{{ $ct['address'] }}</p>
              @if (!empty($ct['plus_code']))<p class="landmarks">{{ $ct['plus_code'] }}</p>@endif</li>
            <li><span>Phone</span><p>@foreach (cms_items($ct['phones']) as $ph)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $ph['display']) }}">{{ $ph['display'] }}</a>@if (!$loop->last)<br />@endif @endforeach</p></li>
            @if (!empty($ct['email']))
            @php [$eu, $ed] = explode('@', $ct['email'], 2); @endphp
            <li><span>Email</span><p><a class="js-mail" href="#contact" data-u="{{ strrev($eu) }}" data-d="{{ strrev($ed) }}">{{ $eu }} [at] {{ str_replace('.', ' [dot] ', $ed) }}</a></p></li>
            @endif
            @if (!empty($ct['timings']))<li><span>Check-in / out</span><p>{{ $ct['timings'] }}</p></li>@endif
            @if (!empty($ct['nearby']))<li><span>Nearby</span><p class="landmarks">{{ $ct['nearby'] }}</p></li>@endif
          </ul>
          @if (!empty($ct['directions_label']))
          <a class="btn btn--ghost-dark magnetic" {!! cms_link($ct['directions_url']) !!}><span>{{ $ct['directions_label'] }}</span></a>
          @endif
        </div>
        <div class="contact__map frame">
          <iframe title="Map — {{ $s['site_name'] }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
            src="https://www.google.com/maps?q={{ urlencode($ct['map_query']) }}&amp;output=embed"></iframe>
        </div>
      </div>
    </section>
    @endif
  </main>

  <footer class="footer">
    <div class="container">
      <h2 class="footer__big">{{ $ft['big_main'] }}@if (!empty($ft['big_em'])) <em>{{ $ft['big_em'] }}</em>@endif</h2>
      <div class="footer__row">
        <p>{{ $ft['tagline'] }}</p>
        <nav>
          @foreach (cms_items($ft['links']) as $l)
          <a {!! cms_link($l['link']) !!}>{{ $l['label'] }}</a>
          @endforeach
        </nav>
        <p>© <span id="year">{{ date('Y') }}</span> {{ $ft['copyright'] }}</p>
      </div>
      @if (cms_items($ft['credits']))
      <p class="footer__credits">{{ $ft['credits_intro'] }}
        @foreach (cms_items($ft['credits']) as $cr)
        <a {!! cms_link($cr['url']) !!}>{{ $cr['label'] }}</a>@if (!empty($cr['after'])) {{ $cr['after'] }}@endif{{ $loop->last ? '' : ' ·' }}
        @endforeach
      </p>
      @endif
    </div>
  </footer>

  @if ($ct['whatsapp_button'])
  <a class="whatsapp-fab" id="whatsappFab" href="https://wa.me/{{ $ct['whatsapp'] }}?text={{ rawurlencode($ct['whatsapp_message']) }}" target="_blank" rel="noopener noreferrer" aria-label="Chat on WhatsApp">
    <svg viewBox="0 0 32 32"><path fill="currentColor" d="M16 3a13 13 0 0 0-11.2 19.6L3 29l6.6-1.7A13 13 0 1 0 16 3Zm0 23.7a10.7 10.7 0 0 1-5.5-1.5l-.4-.2-3.9 1 1-3.8-.2-.4A10.7 10.7 0 1 1 16 26.7Zm5.9-8c-.3-.2-1.9-.9-2.2-1s-.5-.2-.7.2-.8 1-1 1.2-.4.2-.7 0a8.8 8.8 0 0 1-4.4-3.8c-.3-.6.3-.5.9-1.7.1-.2 0-.4 0-.5l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6a1.2 1.2 0 0 0-.9.4 3.7 3.7 0 0 0-1.1 2.7 6.5 6.5 0 0 0 1.3 3.4 14.8 14.8 0 0 0 5.7 5c2.1.9 2.9 1 4 .8a3.4 3.4 0 0 0 2.2-1.6 2.8 2.8 0 0 0 .2-1.6c-.1-.2-.3-.3-.7-.4Z"/></svg>
  </a>
  @endif

  <script type="application/json" id="site-config">{!! json_encode(['name' => $s['site_name'], 'whatsapp' => $ct['whatsapp']], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
  <script src="{{ asset('vendor/three.min.js') }}?v=2"></script>
  <script src="{{ asset('vendor/gsap.min.js') }}"></script>
  <script src="{{ asset('vendor/ScrollTrigger.min.js') }}"></script>
  <script src="{{ asset('vendor/ScrollToPlugin.min.js') }}"></script>
  <script src="{{ asset('vendor/lenis.min.js') }}"></script>
  <script src="{{ asset('js/hero.js') }}"></script>
  <script src="{{ asset('js/reviews.js') }}?v=2"></script>
  <script src="{{ asset('js/main.js') }}?v=7"></script>
</body>
</html>
