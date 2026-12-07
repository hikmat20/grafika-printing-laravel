<!DOCTYPE html>
<html lang="id" style="{{ collect(array_merge(config('grafika.theme'), (array) setting('tenant.theme', [])))->map(fn ($v, $k) => "$k: $v")->implode('; ') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin') | {{ setting('tenant.name', config('app.name')) }}</title>
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
    @stack('styles')
</head>
<body class="admin">
@php
    $nav = [
        ['Dasbor', 'admin.dashboard', 'layout-dashboard', 'admin.dashboard'],
        ['Pesanan', 'admin.orders.index', 'receipt-text', 'admin.orders.*'],
        ['Pesan Kontak', 'admin.messages.index', 'mail', 'admin.messages.*'],
    ];
    $content = [
        ['Layanan', 'admin.services.index', 'printer', 'admin.services.*'],
        ['Kategori', 'admin.categories.index', 'layers', 'admin.categories.*'],
        ['Banner', 'admin.banners.index', 'megaphone', 'admin.banners.*'],
        ['Artikel', 'admin.articles.index', 'book-open-check', 'admin.articles.*'],
        ['Portofolio', 'admin.portfolio.index', 'palette', 'admin.portfolio.*'],
        ['Testimoni', 'admin.testimonials.index', 'star', 'admin.testimonials.*'],
        ['FAQ', 'admin.faqs.index', 'circle-help', 'admin.faqs.*'],
        ['Ongkir', 'admin.shipping.edit', 'truck', 'admin.shipping.*'],
        ['Wilayah Kirim', 'admin.regions.index', 'map-pin', 'admin.regions.*'],
        ['Pengaturan', 'admin.settings.edit', 'settings', 'admin.settings.*'],
    ];
    $user = auth()->user();
    $newOrderCount = \App\Models\Order::where('status', 'diterima')->count();
@endphp
<div class="admin-shell">
    <aside class="admin-side">
        <a class="brand-admin" href="{{ route('admin.dashboard') }}">
            <img class="brand-admin-logo" src="{{ setting('tenant.logo') ? img(setting('tenant.logo')) : asset('assets/images/logo/logo-mark.svg') }}"
                 alt="" width="32" height="32">
            <span>{{ setting('tenant.shortName', 'Admin') }} · Admin</span>
        </a>
        <a class="nav-a side-home" href="{{ route('home') }}" target="_blank" rel="noopener">
            <i data-lucide="external-link" class="i"></i>Lihat situs
        </a>
        <div class="nav-group">Operasional</div>
        @foreach($nav as [$label, $route, $icon, $pattern])
            <a class="nav-a {{ request()->routeIs($pattern) ? 'is-active' : '' }}" href="{{ route($route) }}"><i data-lucide="{{ $icon }}" class="i"></i>{{ $label }}@if($route === 'admin.orders.index' && $newOrderCount > 0)<span class="side-nav-unread-badge" aria-label="{{ $newOrderCount }} pesanan baru">{{ $newOrderCount > 99 ? '99+' : $newOrderCount }}</span>@endif</a>
        @endforeach
        <div class="nav-group">Konten</div>
        @foreach($content as [$label, $route, $icon, $pattern])
            <a class="nav-a {{ request()->routeIs($pattern) ? 'is-active' : '' }}" href="{{ route($route) }}"><i data-lucide="{{ $icon }}" class="i"></i>{{ $label }}</a>
        @endforeach
        <div class="side-user">
            <a class="side-user-card {{ request()->routeIs('admin.profile.*') ? 'is-active' : '' }}" href="{{ route('admin.profile.edit') }}"
               title="Pengaturan akun">
                <img class="side-user-avatar" src="{{ $user->avatarUrl() }}" alt="Avatar {{ $user->name }}">
                <span class="side-user-text">
                    <strong>{{ $user->name }}</strong>
                    <small>{{ $user->email }}</small>
                    <span class="side-user-setting"><i data-lucide="user-cog" class="i"></i> Pengaturan akun</span>
                </span>
                <i data-lucide="settings-2" class="i side-user-ico"></i>
            </a>
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button class="nav-a side-logout" type="submit"><i data-lucide="log-out" class="i"></i>Keluar</button>
            </form>
        </div>
    </aside>
    <div class="admin-main">
        @if(session('status'))<div class="flash" role="status">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="flash is-error" role="alert"><strong>Periksa isian:</strong><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
        @yield('content')
    </div>
</div>
<script src="{{ asset('assets/vendor/lucide.min.js') }}"></script>
<script>window.lucide && window.lucide.createIcons();</script>
@stack('scripts')
</body>
</html>
