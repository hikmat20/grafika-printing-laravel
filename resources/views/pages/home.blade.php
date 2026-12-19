@extends('layouts.app')

@section('content')
@php
    $ht = setting('homeText', []);
    $categoryLayout = setting('tenant.home.categoryLayout', 'mosaic');
    $categoryLayout = in_array($categoryLayout, ['simple', 'round'], true) ? $categoryLayout : 'mosaic';
    $categoryRoundMode = setting('tenant.home.categoryRoundMode', 'slider') === 'wrap' ? 'wrap' : 'slider';
    $categoryShape = setting('tenant.home.categoryShape', 'round') === 'square' ? 'square' : 'round';
    $categoryBackground = setting('tenant.home.categoryBackground', 'solid') === 'transparent' ? 'transparent' : 'solid';
@endphp

{{-- Banner promosi --}}
@if($banners->isNotEmpty())
<section class="hero hero--banner" aria-labelledby="hero-title" data-skeleton>
    <div class="container">
        <h1 id="hero-title" class="visually-hidden">{{ setting('tenant.hero.headline') }}</h1>
        <div class="slider banner" data-slider data-banner>
            <div class="slider-track" tabindex="0" role="region" aria-roledescription="carousel" aria-label="Banner promosi, geser untuk melihat lainnya">
                @foreach($banners as $i => $b)
                    @php
                        // Tampilan efektif per perangkat (desktop = default; lihat Banner::display()).
                        $views = ['desktop' => $b->display('desktop'), 'tablet' => $b->display('tablet'), 'mobile' => $b->display('mobile')];
                        $imageViews = array_filter($views, fn ($v) => $v['media'] === 'image');
                        $baseImage = $views['desktop']['media'] === 'image' ? $views['desktop']['src'] : (reset($imageViews)['src'] ?? null);
                        $videoGroups = collect($views)->filter(fn ($v) => $v['media'] === 'video')
                            ->map(fn ($v, $device) => $v + ['device' => $device])->groupBy('src');
                        $bannerAlt = $b->image_alt ?: $b->title;
                        $bannerImagePosition = $b->image_position === 'left' ? 'left' : 'right';
                        $bannerBackground = preg_match('/^#[0-9a-f]{6}$/i', (string) $b->background_color)
                            ? $b->background_color
                            : null;
                        $bannerStyle = collect([
                            $bannerBackground ? '--banner-background: '.$bannerBackground : null,
                            $b->background_image ? "--banner-background-image: url('".img($b->background_image)."')" : null,
                            ...$b->backgroundStyleVars(),
                        ])->filter()->implode('; ');
                        $bannerClasses = collect([
                            'banner-layout-'.$views['desktop']['layout'],
                            'banner-tablet-layout-'.$views['tablet']['layout'],
                            'banner-mobile-layout-'.$views['mobile']['layout'],
                            'banner-media-desktop-'.$views['desktop']['media'],
                            'banner-media-tablet-'.$views['tablet']['media'],
                            'banner-media-mobile-'.$views['mobile']['media'],
                            'banner-image-'.$bannerImagePosition,
                            'banner-mobile-image-'.$bannerImagePosition,
                            $bannerBackground ? 'banner-has-background' : null,
                            $b->hasLightBackground() ? 'banner-bg-light' : null,
                            $b->background_image ? 'has-banner-background '.$b->backgroundClasses() : null,
                            $views['mobile']['media'] === 'image' && $views['mobile']['own'] ? 'banner-has-mobile-image' : null,
                        ])->filter()->implode(' ');
                        $artTag = $b->image_link ? 'a' : 'div';
                    @endphp
                    <div class="slide banner-slide banner-tone-{{ $i % 3 }} {{ $bannerClasses }}" @if($bannerStyle) style="{{ $bannerStyle }}" @endif data-banner-id="{{ $b->id }}" role="group" aria-roledescription="slide" aria-label="Banner {{ $i + 1 }} dari {{ $banners->count() }}">
                        <div class="banner-copy">
                            @if($b->eyebrow)<span class="banner-eyebrow">{{ $b->eyebrow }}</span>@endif
                            <h2>{{ $b->title }}</h2>
                            <p>{{ $b->text }}</p>
                            @if($b->cta_label && $b->cta_url)<a class="btn btn-brand btn-lg" href="{{ url($b->cta_url) }}">{{ $b->cta_label }} <i data-lucide="arrow-right" class="i"></i></a>@endif
                        </div>
                        <div class="banner-art">
                            <{{ $artTag }} class="banner-art-link" @if($b->image_link) href="{{ url($b->image_link) }}" aria-label="{{ $bannerAlt }}" @endif>
                                @if($imageViews)
                                    <picture>
                                        @if(isset($imageViews['mobile']) && $imageViews['mobile']['src'] !== $baseImage)<source media="(max-width: 767px)" srcset="{{ img($imageViews['mobile']['src']) }}">@endif
                                        @if(isset($imageViews['tablet']) && $imageViews['tablet']['src'] !== $baseImage)<source media="(min-width: 768px) and (max-width: 991px)" srcset="{{ img($imageViews['tablet']['src']) }}">@endif
                                        <img src="{{ img($baseImage) }}" alt="{{ $bannerAlt }}" width="800" height="600" @if($i === 0) fetchpriority="high" @else loading="lazy" @endif>
                                    </picture>
                                @endif
                                {{-- Video per perangkat; dimuat dan diputar oleh app.js hanya saat terlihat. --}}
                                @foreach($videoGroups as $videoSrc => $group)
                                    <video class="banner-video {{ $group->pluck('device')->map(fn ($d) => 'on-'.$d)->implode(' ') }}" data-banner-video="{{ img($videoSrc) }}" muted loop playsinline preload="none" disablepictureinpicture tabindex="-1" aria-label="{{ $bannerAlt }}"></video>
                                @endforeach
                            </{{ $artTag }}>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="slider-nav banner-nav">
                <button type="button" class="slider-btn" data-slider-prev aria-label="Banner sebelumnya"><i data-lucide="chevron-down" class="i" style="transform:rotate(90deg)"></i></button>
                <div class="banner-dots" role="group" aria-label="Pilih banner">
                    @foreach($banners as $i => $b)
                        <button type="button" class="banner-dot" data-banner-go="{{ $i }}" aria-label="Banner {{ $i + 1 }}" @if($i === 0) aria-current="true" @endif></button>
                    @endforeach
                </div>
                <button type="button" class="slider-btn" data-slider-next aria-label="Banner berikutnya"><i data-lucide="chevron-down" class="i" style="transform:rotate(-90deg)"></i></button>
            </div>
        </div>
    </div>
</section>
@else
<section class="hero" data-skeleton><div class="container"><h1>{{ setting('tenant.hero.headline') }}</h1><p>{{ setting('tenant.hero.subheadline') }}</p></div></section>
@endif

{{-- Keunggulan --}}
<section class="trust trust--bar" aria-labelledby="trust-title" data-skeleton>
    <h2 id="trust-title" class="visually-hidden">{{ data_get($ht, 'trust.title', 'Keunggulan kami') }}</h2>
    <div class="container">
        <div class="trust-grid">
            @foreach(setting('trust', []) as $t)
                <div class="trust-item"><span class="ico"><i data-lucide="{{ $t['icon'] }}" class="i"></i></span>
                    <div><h3>{{ $t['title'] }}</h3><p>{{ $t['text'] }}</p></div></div>
            @endforeach
        </div>
    </div>
</section>

{{-- Video promosi gaya story: satu judul, beberapa segmen video --}}
@php
    $storyCards = $promoVideos->map(function ($video) {
        $items = $video->items->map(fn ($item) => [
            'type' => $item->media_type,
            'image' => $item->image ? img($item->image) : '',
            'desktop' => $item->video_desktop ? img($item->video_desktop) : '',
            'mobile' => $item->video_mobile ? img($item->video_mobile) : '',
            'poster' => $item->poster ? img($item->poster) : '',
            'caption' => (string) ($item->caption ?? ''),
        ])->values();

        // Dukungan data lama: video yang belum punya segmen tetap tampil sebagai satu story.
        if ($items->isEmpty() && ($video->video_desktop || $video->video_mobile)) {
            $items = collect([[
                'type' => 'video',
                'image' => '',
                'desktop' => $video->video_desktop ? img($video->video_desktop) : '',
                'mobile' => $video->video_mobile ? img($video->video_mobile) : '',
                'poster' => $video->poster ? img($video->poster) : '',
                'caption' => '',
            ]]);
        }

        return [
            'title' => $video->title,
            'description' => (string) ($video->description ?? ''),
            'link' => $video->link ? url($video->link) : '',
            'poster' => $video->poster ? img($video->poster) : ($items->first()['poster'] ?? ''),
            'items' => $items->all(),
        ];
    })->filter(fn ($story) => count($story['items']) > 0)->values();
@endphp
@if($storyCards->isNotEmpty())
<section class="section section--promo-video" id="video-promosi" aria-labelledby="promo-video-title" data-skeleton>
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">{{ data_get($ht, 'videoPromo.eyebrow', 'Video Promosi') }}</span>
            <h2 id="promo-video-title">{{ data_get($ht, 'videoPromo.title', 'Lihat Kami Beraksi') }}</h2>
            <p>{{ data_get($ht, 'videoPromo.text', 'Kenali proses dan hasil cetak kami lewat video singkat berikut.') }}</p>
        </div>
        <div class="promo-video-grid">
            @foreach($storyCards as $i => $story)
                @php
                    $first = $story['items'][0];
                    $count = count($story['items']);
                @endphp
                <div class="promo-video-card {{ $first['type'] === 'image' ? 'is-image' : '' }}">
                    <span class="promo-video-thumb">
                        @if($story['poster'])<img src="{{ $story['poster'] }}" alt="Poster video promosi {{ $story['title'] }}" loading="lazy" decoding="async" data-blur-img>@endif
                        @if($first['type'] !== 'image')
                            <video data-video-preview muted loop playsinline preload="metadata"
                                   data-src-desktop="{{ $first['desktop'] }}"
                                   data-src-mobile="{{ $first['mobile'] }}"
                                   @if($story['poster']) poster="{{ $story['poster'] }}" @endif></video>
                        @endif
                        <button type="button" class="promo-video-play" data-story-open data-story-index="{{ $i }}"
                                aria-label="Buka story {{ $story['title'] }}">
                            <i data-lucide="play" class="i"></i>
                        </button>
                        @if($count > 1)
                            <span class="promo-video-count"><i data-lucide="layers" class="i"></i>{{ $count }} story</span>
                        @endif
                        @if($story['link'])
                            <a class="promo-video-caption is-link" href="{{ $story['link'] }}">{{ $story['title'] }}</a>
                        @else
                            <span class="promo-video-caption">{{ $story['title'] }}</span>
                        @endif
                    </span>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- Penampil story layar penuh --}}
<div class="promo-story" id="promo-story" hidden
     data-stories="{{ json_encode($storyCards->all(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_APOS | JSON_HEX_QUOT) }}">
    <div class="promo-story-backdrop" data-story-close></div>
    <div class="promo-story-shell" role="dialog" aria-modal="true" aria-labelledby="promo-story-title">
        <div class="promo-story-frame" data-story-frame>
            <div class="promo-story-blur" data-story-blur aria-hidden="true"></div>
            <img class="promo-story-image" data-story-image alt="" hidden>
            <video class="promo-story-video" data-story-video playsinline preload="metadata"></video>
            <div class="promo-story-buffering" data-story-buffering hidden>
                <span class="promo-story-spinner" aria-hidden="true"></span>
                <small>Memuat…</small>
            </div>
            <div class="promo-story-bars" data-story-bars aria-hidden="true"></div>

            <div class="promo-story-head">
                <div class="promo-story-meta">
                    <h2 id="promo-story-title"></h2>
                    <p data-story-desc hidden></p>
                </div>
                <div class="promo-story-tools">
                    <button type="button" class="promo-story-icon" data-story-mute aria-label="Nyalakan suara">
                        <i data-lucide="volume-x" class="i" data-story-mute-off></i>
                        <i data-lucide="volume-2" class="i" data-story-mute-on hidden></i>
                    </button>
                    <button type="button" class="promo-story-icon" data-story-close aria-label="Tutup story">
                        <i data-lucide="x" class="i"></i>
                    </button>
                </div>
            </div>

            <p class="promo-story-caption" data-story-caption hidden></p>
            <a class="promo-story-link" data-story-link hidden>Selengkapnya <i data-lucide="arrow-right" class="i"></i></a>

            <button type="button" class="promo-story-nav is-prev" data-story-prev aria-label="Video sebelumnya"></button>
            <button type="button" class="promo-story-nav is-next" data-story-next aria-label="Video berikutnya"></button>
        </div>
    </div>
</div>
@endif

{{-- Kategori --}}
<section class="section section--categories" id="kategori" aria-labelledby="categories-title" data-skeleton>
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">{{ data_get($ht, 'categories.eyebrow') }}</span>
            <h2 id="categories-title">{{ data_get($ht, 'categories.title') }}</h2>
            <p>{{ data_get($ht, 'categories.text') }}</p>
        </div>
        @if($categoryLayout === 'simple')
            <div class="category-simple-grid">
                @foreach($categories as $c)
                    <a class="category-simple-card" href="{{ route('services.index', ['kategori' => $c->slug]) }}">
                        <img src="{{ img($c->image ?: $c->services->first()?->image) }}" alt="{{ $c->name }}" width="72" height="72" loading="lazy">
                        <span class="category-simple-copy">
                            <strong>{{ $c->name }}</strong>
                            <small>{{ $c->services_count }} layanan</small>
                        </span>
                        <i data-lucide="arrow-right" class="i" aria-hidden="true"></i>
                    </a>
                @endforeach
            </div>
        @elseif($categoryLayout === 'round')
            <div class="category-round-wrap" @if($categoryRoundMode === 'slider') data-round-slider @endif>
                <div class="category-round is-{{ $categoryRoundMode }} is-shape-{{ $categoryShape }} is-bg-{{ $categoryBackground }}" @if($categoryRoundMode === 'slider') data-round-track @endif>
                    @foreach($categories as $c)
                        <a class="category-round-item" href="{{ route('services.index', ['kategori' => $c->slug]) }}">
                            <span class="category-round-media">
                                <img src="{{ img($c->image ?: $c->services->first()?->image) }}" alt="{{ $c->name }}" width="100" height="100" loading="lazy">
                            </span>
                            <span class="category-round-name">{{ $c->name }}</span>
                        </a>
                    @endforeach
                </div>
                @if($categoryRoundMode === 'slider')
                    <div class="category-round-nav">
                        <button type="button" class="category-round-btn" data-round-prev aria-label="Kategori sebelumnya"><i data-lucide="chevron-left" class="i"></i></button>
                        <button type="button" class="category-round-btn" data-round-next aria-label="Kategori berikutnya"><i data-lucide="chevron-right" class="i"></i></button>
                    </div>
                @endif
            </div>
        @else
            <div class="mosaic">
                @foreach($categories as $i => $c)
                    <a class="mosaic-tile {{ $i < 2 ? 'is-lg' : '' }}" href="{{ route('services.index', ['kategori' => $c->slug]) }}">
                        <img class="mosaic-img" src="{{ img($c->image ?: $c->services->first()?->image) }}" alt="{{ $c->name }}" width="800" height="600" loading="lazy">
                        <span class="mosaic-ico"><i data-lucide="{{ $c->icon }}" class="i"></i></span>
                        <span class="mosaic-body"><strong>{{ $c->name }}</strong><span>{{ $c->services_count }} layanan</span></span>
                        <i data-lucide="arrow-right" class="i mosaic-go"></i>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</section>

{{-- Terlaris / Baru / Semua --}}
<section class="section section-alt section--services" id="layanan" aria-labelledby="services-title" data-skeleton>
    <div class="container">
        <div data-tabs>
            <div class="sec-row">
                <div class="section-head is-left mb-2">
                    <span class="eyebrow">{{ data_get($ht, 'services.eyebrow') }}</span>
                    <h2 id="services-title">{{ data_get($ht, 'services.title') }}</h2>
                    <p>{{ data_get($ht, 'services.text') }}</p>
                </div>
                <div class="tab-list" role="tablist" aria-label="{{ data_get($ht, 'services.title') }}">
                    <button type="button" class="tab-btn" role="tab" aria-selected="true" tabindex="0">{{ data_get($ht, 'services.tabs.featured', 'Terlaris') }}</button>
                    <button type="button" class="tab-btn" role="tab" aria-selected="false" tabindex="-1">{{ data_get($ht, 'services.tabs.new', 'Baru') }}</button>
                </div>
            </div>
            <div class="tab-panel" role="tabpanel">
                <div class="row g-3 g-lg-4 service-grid">
                    @foreach(($featured->isNotEmpty() ? $featured : $latest) as $s)
                        <div class="col-6 col-lg-3">@include('partials.service-card', ['s' => $s])</div>
                    @endforeach
                </div>
            </div>
            <div class="tab-panel" role="tabpanel" hidden>
                <div class="row g-3 g-lg-4 service-grid">
                    @foreach($latest as $s)
                        <div class="col-6 col-lg-3">@include('partials.service-card', ['s' => $s])</div>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="section-foot"><a class="link-arrow" href="{{ route('services.index') }}">Lihat Semua Layanan <i data-lucide="arrow-right" class="i"></i></a></div>
    </div>
</section>

{{-- Jelajahi per kategori --}}
@if($catshow->isNotEmpty())
<section class="section section--catshow" id="jelajah" aria-labelledby="catshow-title" data-skeleton>
    <div class="container">
        <div data-tabs>
            <div class="sec-row">
                <div class="section-head is-left mb-2">
                    <span class="eyebrow">{{ data_get($ht, 'catshow.eyebrow') }}</span>
                    <h2 id="catshow-title">{{ data_get($ht, 'catshow.title') }}</h2>
                    <p>{{ data_get($ht, 'catshow.text') }}</p>
                </div>
            </div>
            <div class="tab-list" role="tablist" aria-label="{{ data_get($ht, 'catshow.title') }}">
                @foreach($catshow as $i => $c)
                    <button type="button" class="tab-btn" role="tab" aria-selected="{{ $i === 0 ? 'true' : 'false' }}" tabindex="{{ $i === 0 ? 0 : -1 }}">{{ $c->name }} <span class="tab-count">{{ $c->services->count() }}</span></button>
                @endforeach
            </div>
            @foreach($catshow as $i => $c)
                <div class="tab-panel" role="tabpanel" @if($i > 0) hidden @endif>
                    <div class="row g-3 g-lg-4">
                        <div class="col-lg-3">
                            <a class="catshow-banner" href="{{ route('services.index', ['kategori' => $c->slug]) }}">
                                <span class="ico"><i data-lucide="{{ $c->icon }}" class="i"></i></span>
                                <strong>{{ $c->name }}</strong>
                                <span class="catshow-desc">{{ $c->description }}</span>
                                <span class="link-arrow">Lihat semua <i data-lucide="arrow-right" class="i"></i></span>
                            </a>
                        </div>
                        <div class="col-lg-9">
                            <div class="row g-3 g-lg-4 service-grid">
                                @foreach($c->services as $s)
                                    <div class="col-6 col-lg-4">@include('partials.service-card', ['s' => $s])</div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- Cara belanja --}}
<section class="section section-alt section--steps" id="cara-pesan" aria-labelledby="steps-title" data-skeleton>
    <div class="container">
        <div class="section-head">
            <span class="eyebrow">{{ data_get($ht, 'steps.eyebrow') }}</span>
            <h2 id="steps-title">{{ data_get($ht, 'steps.title') }}</h2>
            <p>{{ data_get($ht, 'steps.text') }}</p>
        </div>
        <ol class="steps steps--cards pt-2">
            @foreach(setting('steps', []) as $st)
                <li class="step"><span class="ico"><i data-lucide="{{ $st['icon'] }}" class="i"></i></span><h3>{{ $st['title'] }}</h3><p>{{ $st['text'] }}</p></li>
            @endforeach
        </ol>
    </div>
</section>

{{-- Klien --}}
@php $clients = setting('clients', []); @endphp
@if($clients)
<section class="section section--clients" id="klien" aria-labelledby="clients-title" data-skeleton>
    <div class="container">
        <div class="section-head"><span class="eyebrow">Dipercaya</span><h2 id="clients-title">Dipercaya Sekolah, Kantor, dan Pelaku Usaha</h2>
            <p>Beberapa pelanggan tetap yang rutin memesan cetak kebutuhan mereka.</p></div>
        <div class="marquee">
            @foreach([false, true] as $dup)
                <ul class="marquee-track" @if($dup) aria-hidden="true" @endif>
                    @foreach($clients as $c)
                        <li class="client"><span class="client-mark" aria-hidden="true">{{ collect(preg_split('/\s+/', $c['name']))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') }}</span>
                            <span class="client-name">{{ $c['name'] }}<small>{{ $c['type'] }}</small></span></li>
                    @endforeach
                </ul>
            @endforeach
        </div>
        <button type="button" class="marquee-toggle" data-marquee-toggle aria-pressed="false">Jeda gerakan</button>
        <p class="clients-note">Nama pelanggan di atas adalah contoh untuk keperluan demo.</p>
    </div>
</section>
@endif

{{-- Testimoni --}}
@if($testimonials->isNotEmpty())
<section class="section section-alt section--testimonials" id="testimoni" aria-labelledby="testimonials-title" data-skeleton>
    <div class="container">
        <div class="section-head"><span class="eyebrow">{{ data_get($ht, 'testimonials.eyebrow') }}</span><h2 id="testimonials-title">{{ data_get($ht, 'testimonials.title') }}</h2><p>{{ data_get($ht, 'testimonials.text') }}</p></div>
        <div class="slider" data-slider>
            <div class="slider-track" tabindex="0" role="region" aria-label="Daftar testimoni, geser untuk melihat lainnya">
                @foreach($testimonials as $t)
                    <div class="slide">
                        <figure class="card-x testi-card m-0">
                            <div class="stars" role="img" aria-label="Rating {{ $t->rating }} dari 5">
                                @for($i = 0; $i < $t->rating; $i++)<i data-lucide="star" class="i"></i>@endfor
                            </div>
                            <blockquote>{{ $t->text }}</blockquote>
                            <figcaption class="testi-person"><span class="avatar" aria-hidden="true">{{ $t->initials() }}</span>
                                <span><strong>{{ $t->name }}</strong><span>{{ $t->role }}</span></span></figcaption>
                        </figure>
                    </div>
                @endforeach
            </div>
            <div class="slider-nav">
                <button type="button" class="slider-btn" data-slider-prev aria-label="Sebelumnya"><i data-lucide="chevron-down" class="i" style="transform:rotate(90deg)"></i></button>
                <button type="button" class="slider-btn" data-slider-next aria-label="Berikutnya"><i data-lucide="chevron-down" class="i" style="transform:rotate(-90deg)"></i></button>
            </div>
        </div>
    </div>
</section>
@endif

{{-- Artikel --}}
@if($articles->isNotEmpty())
<section class="section section--articles" id="artikel-terbaru" aria-labelledby="articles-title" data-skeleton>
    <div class="container">
        <div class="section-head"><span class="eyebrow">Artikel</span><h2 id="articles-title">Tips & Panduan Cetak</h2>
            <p>Bacaan singkat agar hasil cetak sesuai harapan dan biaya tetap terkendali.</p></div>
        <div class="row g-3 g-lg-4">
            @foreach($articles as $a)
                <div class="col-12 col-md-6 col-lg-4">@include('partials.article-card', ['a' => $a])</div>
            @endforeach
        </div>
        <div class="section-foot"><a class="link-arrow" href="{{ route('blog.index') }}">Lihat Semua Artikel <i data-lucide="arrow-right" class="i"></i></a></div>
    </div>
</section>
@endif

@include('partials.cta-wa')
@endsection
