@php
    $siteName = setting('tenant.name', config('app.name'));
    $brandLogo = (string) setting('tenant.logo');
    $brandLogoUrl = $brandLogo ? img($brandLogo) : asset('assets/images/logo/logo-mark.svg');
    // Ikon tab & pratinjau tautan perlu format raster; SVG tidak didukung WhatsApp.
    $rasterBrand = $brandLogo !== '' && ! str_ends_with(strtolower($brandLogo), '.svg') ? $brandLogo : null;
    $iconUrl = $rasterBrand ? img($rasterBrand) : asset('assets/images/logo/logo-mark.png');
    $title = $seo['title'] ?? $siteName;
    $hoursSummary = (string) setting('tenant.hoursSummary', '');
    $hoursText = $hoursSummary !== '' && $hoursSummary !== 'Tutup' ? 'Buka '.$hoursSummary : 'Tutup sementara';
    $promoBar = trim((string) setting('tenant.promoBar', ''));
    $desc = $seo['description'] ?? setting('tenant.seo.defaultDescription');
    $ogImagePath = (string) ($seo['image'] ?? setting('tenant.seo.ogImage'));
    // Pratinjau tautan membutuhkan gambar raster: pakai logo/ikon bawaan bila kosong atau SVG.
    if ($ogImagePath === '' || str_ends_with(strtolower($ogImagePath), '.svg')) {
        $ogImagePath = $rasterBrand ?: 'assets/images/logo/logo-mark.png';
    }
    $ogImage = img($ogImagePath);
    $cartCount = app(\App\Support\Cart::class)->count();
    $cartTotal = app(\App\Support\Cart::class)->total();
    $theme = array_merge(config('grafika.theme'), (array) setting('tenant.theme', []));
    $themeStyle = collect($theme)->map(fn ($v, $k) => "$k: $v")->implode('; ');
    $navCategories = \App\Models\Category::active()->with('services')->orderBy('sort')->get();
    $tileCols = min(max($navCategories->count(), 1), 6);
@endphp
<!DOCTYPE html>
<html lang="id" data-package="shop" data-template="grafika" data-header="market" data-card="elevated" data-buttons="pill" style="{{ $themeStyle }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    @if($desc)<meta name="description" content="{{ $desc }}">@endif
    <meta name="theme-color" content="{{ $theme['--c-primary'] ?? config('grafika.theme.--c-primary') }}">
    <link rel="canonical" href="{{ $seo['canonical'] ?? url()->current() }}">
    <meta property="og:type" content="{{ $seo['type'] ?? 'website' }}">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:locale" content="id_ID">
    <meta property="og:title" content="{{ $title }}">
    @if($desc)<meta property="og:description" content="{{ $desc }}">@endif
    <meta property="og:url" content="{{ $seo['canonical'] ?? url()->current() }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:alt" content="{{ $seo['image_alt'] ?? $siteName }}">
    @if(($seo['type'] ?? '') === 'product' && isset($seo['price']))
        <meta property="product:price:amount" content="{{ $seo['price'] }}">
        <meta property="product:price:currency" content="IDR">
    @endif
    <meta name="twitter:card" content="{{ $seo['card'] ?? 'summary' }}">
    <meta name="twitter:title" content="{{ $title }}">
    @if($desc)<meta name="twitter:description" content="{{ $desc }}">@endif
    <meta name="twitter:image" content="{{ $ogImage }}">
    <link rel="icon" type="image/png" href="{{ $iconUrl }}">
    <link rel="apple-touch-icon" href="{{ $iconUrl }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/css/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/css/variants.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/css/templates/grafika.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/css/pages.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/css/app.css') }}">
    @stack('head')
</head>
<body>
<a class="skip-link" href="#main">Lewati ke konten</a>

@if($promoBar !== '')
    <div class="promo-bar" role="region" aria-label="Informasi promosi">
        <div class="container">
            <i data-lucide="megaphone" class="i"></i>
            <span>{{ $promoBar }}</span>
        </div>
    </div>
@endif

<header class="site-header">
    <div class="container">
        <div class="header-inner market-inner">
            <a class="brand" href="{{ route('home') }}" aria-label="{{ $siteName }} — Beranda">
                <img src="{{ $brandLogoUrl }}" alt="" width="42" height="42">
                <span class="brand-text"><span>{{ $siteName }}</span><small>{{ setting('tenant.tagline') }}</small></span>
            </a>
            <form class="store-search store-search--market" role="search" action="{{ route('services.index') }}" method="get">
                <label class="visually-hidden" for="hdr-q">Cari layanan</label>
                <i data-lucide="search" class="i"></i>
                <input id="hdr-q" name="q" type="search" class="form-control" placeholder="Cari produk cetak, mis. banner atau jilid" maxlength="80" autocomplete="off" value="{{ request('q') }}">
                <button type="submit" class="btn btn-brand btn-sm" aria-label="Cari"><i data-lucide="search" class="i"></i></button>
            </form>
            @auth
                <a class="btn header-login" href="{{ auth()->user()->is_admin ? route('admin.dashboard') : route('home') }}"><i data-lucide="user" class="i"></i><span>{{ auth()->user()->is_admin ? 'Admin' : 'Akun' }}</span></a>
            @else
                <a class="btn header-login" href="{{ route('login') }}"><i data-lucide="user" class="i"></i><span>Masuk</span></a>
            @endauth
            <a class="header-cart header-cart--market" href="{{ route('cart.index') }}" aria-label="Keranjang">
                <span class="hc-ico"><i data-lucide="shopping-cart" class="i"></i>
                    <span class="inq-count" data-always data-cart-count @if(!$cartCount) hidden @endif>{{ $cartCount }}</span></span>
                <span class="hc-text"><small>Keranjang</small><strong data-cart-total>{{ rupiah($cartTotal) }}</strong></span>
            </a>
            <button type="button" class="menu-btn" id="menu-open" aria-label="Buka menu" aria-expanded="false" aria-controls="mobile-menu"><i data-lucide="ellipsis-vertical" class="i"></i></button>
        </div>
    </div>
    <div class="store-nav market-nav">
        <div class="container">
            <nav class="nav-desktop" aria-label="Navigasi utama">
                <ul>
                    <li class="has-dropdown has-mega has-tiles nav-kategori">
                        <button type="button" class="nav-toggle" aria-expanded="false" aria-controls="dd-kategori">
                            <i data-lucide="layout-grid" class="i"></i>Kategori<i data-lucide="chevron-down" class="i"></i>
                        </button>
                        <div class="dropdown-panel tile-panel" id="dd-kategori" style="--tp-cols: {{ $tileCols }}">
                            <div class="tile-grid">
                                @foreach($navCategories as $c)
                                    <div class="tile-col">
                                        <a class="tile-media" href="{{ route('services.index', ['kategori' => $c->slug]) }}" tabindex="-1" aria-hidden="true">
                                            <img src="{{ img($c->services->first()?->image) }}" alt="{{ $c->name }}" width="400" height="225" loading="lazy">
                                        </a>
                                        <a class="tile-title" href="{{ route('services.index', ['kategori' => $c->slug]) }}">{{ $c->name }}</a>
                                        <ul>
                                            @foreach($c->services->take(4) as $s)
                                                <li><a href="{{ route('services.show', $s) }}">{{ $s->name }}</a></li>
                                            @endforeach
                                        </ul>
                                        <a class="tile-all" href="{{ route('services.index', ['kategori' => $c->slug]) }}">Lihat semua <i data-lucide="arrow-right" class="i"></i></a>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </li>
                    <li><a class="nav-link-item {{ request()->routeIs('home') ? 'is-active' : '' }}" href="{{ route('home') }}">Beranda</a></li>
                    <li><a class="nav-link-item {{ request()->routeIs('services.*') ? 'is-active' : '' }}" href="{{ route('services.index') }}">Layanan</a></li>
                    <li><a class="nav-link-item {{ request()->routeIs('pricing') ? 'is-active' : '' }}" href="{{ route('pricing') }}">Harga</a></li>
                    <li><a class="nav-link-item {{ request()->routeIs('portfolio') ? 'is-active' : '' }}" href="{{ route('portfolio') }}">Portofolio</a></li>
                    <li class="has-dropdown">
                        <button type="button" class="nav-toggle" aria-expanded="false" aria-controls="dd-informasi">Informasi<i data-lucide="chevron-down" class="i"></i></button>
                        <div class="dropdown-panel" id="dd-informasi">
                            <a href="{{ route('about') }}">Tentang Kami</a>
                            <a href="{{ route('blog.index') }}">Artikel</a>
                            <a href="{{ route('faq') }}">FAQ</a>
                            <a href="{{ route('order.status') }}">Lacak Pesanan</a>
                        </div>
                    </li>
                    <li><a class="nav-link-item {{ request()->routeIs('contact') ? 'is-active' : '' }}" href="{{ route('contact') }}">Kontak</a></li>
                </ul>
            </nav>
        </div>
    </div>
</header>

@if(session('cart_added'))
    <div class="cart-toast is-compact" role="status"><span>{{ session('cart_added') }}</span><a href="{{ route('cart.index') }}">Lihat keranjang</a></div>
@endif

<main id="main">
    @yield('content')
</main>

<footer class="site-footer">
    <div class="footer-trust">
        <div class="container">
            <ul>
                @foreach(setting('trust', []) as $t)
                    <li><i data-lucide="{{ $t['icon'] }}" class="i"></i><span><strong>{{ $t['title'] }}</strong>{{ $t['text'] }}</span></li>
                @endforeach
            </ul>
        </div>
    </div>
    <div class="container">
        <div class="row g-4 g-lg-5">
            <div class="col-lg-4">
                <a class="brand mb-3" href="{{ route('home') }}">
                    <img src="{{ asset('assets/images/logo/logo-mark-white.svg') }}" alt="" width="42" height="42">
                    <span class="brand-text"><span>{{ $siteName }}</span><small>{{ setting('tenant.tagline') }}</small></span>
                </a>
                <p class="mt-3 mb-0">{{ setting('tenant.seo.defaultDescription') }}</p>
                <div class="social">
                    @foreach(setting('tenant.social', []) as $s)
                        <a href="{{ $s['href'] }}" aria-label="{{ $s['label'] }}" target="_blank" rel="noopener noreferrer"><i data-lucide="{{ $s['icon'] }}" class="i"></i></a>
                    @endforeach
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <h2>Layanan</h2>
                <ul class="footer-links">
                    @foreach(\App\Models\Service::active()->orderBy('sort')->limit(6)->get() as $s)
                        <li><a href="{{ route('services.show', $s) }}">{{ $s->name }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div class="col-6 col-lg-2">
                <h2>Perusahaan</h2>
                <ul class="footer-links">
                    <li><a href="{{ route('about') }}">Tentang Kami</a></li>
                    <li><a href="{{ route('portfolio') }}">Portofolio</a></li>
                    <li><a href="{{ route('blog.index') }}">Artikel</a></li>
                    <li><a href="{{ route('faq') }}">FAQ</a></li>
                    <li><a href="{{ route('order.status') }}">Lacak Pesanan</a></li>
                </ul>
            </div>
            <div class="col-lg-4">
                <h2>Kontak</h2>
                <ul class="footer-links">
                    <li>{{ setting('tenant.address') }}</li>
                    <li><a href="tel:+{{ setting('tenant.phone') }}">{{ setting('tenant.phoneDisplay') }}</a></li>
                    <li><a href="mailto:{{ setting('tenant.email') }}">{{ setting('tenant.email') }}</a></li>
                    <li>{{ $hoursText }}</li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <span>© {{ date('Y') }} {{ $siteName }}. Semua hak dilindungi.</span>
        </div>
    </div>
</footer>

<div class="mobile-overlay" id="mobile-overlay"></div>
<div class="mobile-menu" id="mobile-menu" aria-label="Menu">
    <div class="mobile-menu-head">
        <span class="brand"><img src="{{ $brandLogoUrl }}" alt="" width="42" height="42"><span class="brand-text"><span>{{ setting('tenant.shortName', $siteName) }}</span></span></span>
        <button type="button" class="menu-btn" id="menu-close" aria-label="Tutup menu"><i data-lucide="x" class="i"></i></button>
    </div>
    <div class="mobile-menu-body">
        <ul>
            <li><a class="m-link" href="{{ route('home') }}">Beranda</a></li>
            <li><a class="m-link" href="{{ route('services.index') }}">Layanan</a></li>
            <li><a class="m-link" href="{{ route('pricing') }}">Harga</a></li>
            <li><a class="m-link" href="{{ route('portfolio') }}">Portofolio</a></li>
            <li><a class="m-link" href="{{ route('about') }}">Tentang Kami</a></li>
            <li><a class="m-link" href="{{ route('blog.index') }}">Artikel</a></li>
            <li><a class="m-link" href="{{ route('faq') }}">FAQ</a></li>
            <li><a class="m-link" href="{{ route('order.status') }}">Lacak Pesanan</a></li>
            <li><a class="m-link" href="{{ route('contact') }}">Kontak</a></li>
        </ul>
    </div>
    <div class="mobile-menu-foot">
        <a class="btn btn-outline-brand btn-sm w-100 mb-2" href="{{ route('cart.index') }}"><i data-lucide="shopping-cart" class="i"></i> Keranjang @if($cartCount)({{ $cartCount }})@endif</a>
        <a class="btn header-login btn-outline-brand w-100 mb-2" href="{{ auth()->check() && auth()->user()->is_admin ? route('admin.dashboard') : route('login') }}"><i data-lucide="user" class="i"></i> {{ auth()->check() ? 'Admin' : 'Masuk' }}</a>
        <a class="btn btn-wa w-100" href="{{ wa_url('Halo '.$siteName.', saya ingin bertanya.') }}" target="_blank" rel="noopener noreferrer"><i data-lucide="message-circle" class="i"></i> Chat Admin</a>
        <p class="form-note text-center mt-2 mb-0">{{ $hoursText }} • {{ setting('tenant.city') }}</p>
    </div>
</div>
<a class="wa-float" href="{{ wa_url('Halo '.$siteName.', saya ingin bertanya.') }}" target="_blank" rel="noopener noreferrer" aria-label="Chat WhatsApp"><i data-lucide="message-circle" class="i"></i><span>Chat</span></a>
<button type="button" class="to-top" id="to-top" aria-label="Kembali ke atas"><i data-lucide="chevron-down" class="i" style="transform:rotate(180deg)"></i></button>

<script src="{{ asset('assets/vendor/lucide.min.js') }}"></script>
<script src="{{ asset_v('assets/js/app.js') }}"></script>
<script src="{{ asset_v('assets/js/password-toggle.js') }}"></script>
@stack('scripts')
</body>
</html>
