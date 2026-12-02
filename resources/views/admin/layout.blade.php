<!DOCTYPE html>
<html lang="id" style="{{ collect(config('grafika.theme'))->map(fn ($v, $k) => "$k: $v")->implode('; ') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin') | {{ setting('tenant.name', config('app.name')) }}</title>
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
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
@endphp
<div class="admin-shell">
    <aside class="admin-side">
        <a class="brand-admin" href="{{ route('admin.dashboard') }}">{{ setting('tenant.shortName', 'Admin') }} · Admin</a>
        <div class="nav-group">Operasional</div>
        @foreach($nav as [$label, $route, $icon, $pattern])
            <a class="nav-a {{ request()->routeIs($pattern) ? 'is-active' : '' }}" href="{{ route($route) }}"><i data-lucide="{{ $icon }}" class="i"></i>{{ $label }}</a>
        @endforeach
        <div class="nav-group">Konten</div>
        @foreach($content as [$label, $route, $icon, $pattern])
            <a class="nav-a {{ request()->routeIs($pattern) ? 'is-active' : '' }}" href="{{ route($route) }}"><i data-lucide="{{ $icon }}" class="i"></i>{{ $label }}</a>
        @endforeach
        <div class="nav-group">Situs</div>
        <a class="nav-a" href="{{ route('home') }}" target="_blank"><i data-lucide="store" class="i"></i>Lihat situs</a>
        <form method="post" action="{{ route('logout') }}">@csrf<button class="nav-a w-100 border-0 bg-transparent text-start" type="submit"><i data-lucide="x" class="i"></i>Keluar</button></form>
    </aside>
    <div class="admin-main">
        @if(session('status'))<div class="flash" role="status">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="flash is-error" role="alert"><strong>Periksa isian:</strong><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
        @yield('content')
    </div>
</div>
<script src="{{ asset('assets/vendor/lucide.min.js') }}"></script>
<script>window.lucide && window.lucide.createIcons();</script>
</body>
</html>
