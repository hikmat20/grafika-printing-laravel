<!DOCTYPE html>
<html lang="id" style="{{ collect(array_merge(config('grafika.theme'), (array) setting('tenant.theme', [])))->map(fn ($v, $k) => "$k: $v")->implode('; ') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin') | {{ setting('tenant.name', config('app.name')) }}</title>
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/css/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/css/app.css') }}">
    @stack('styles')
</head>
<body class="admin">
@php
    $user = auth()->user();
    $canAccessAdminModule = fn ($module) => method_exists($user, 'canAccessAdminModule')
        ? $user->canAccessAdminModule($module)
        : (bool) $user->is_admin;
    $unreadMessageCount = $canAccessAdminModule('messages')
        ? \App\Models\ContactMessage::where('is_read', false)->count()
        : 0;
    $newOrderCount = $canAccessAdminModule('orders')
        ? \App\Models\Order::where('status', 'diterima')->count()
        : 0;
    $notifLimit = 6;
    $notifTabs = [];
    if ($canAccessAdminModule('orders')) {
        $orderBase = \App\Models\Order::whereNull('read_at');
        $notifTabs['orders'] = [
            'label' => 'Pesanan',
            'icon' => 'receipt-text',
            'count' => (clone $orderBase)->count(),
            'items' => (clone $orderBase)->latest()->limit($notifLimit)->get()->map(fn ($o) => [
                'icon' => 'receipt-text',
                'title' => 'Pesanan baru '.$o->code,
                'text' => $o->customer_name.' · '.rupiah((int) $o->total),
                'time' => $o->created_at,
                'readUrl' => route('admin.notifications.orders.read', $o),
            ])->all(),
            'moreUrl' => route('admin.orders.index'),
        ];
    }
    if ($canAccessAdminModule('messages')) {
        $messageBase = \App\Models\ContactMessage::where('is_read', false);
        $notifTabs['messages'] = [
            'label' => 'Pesan',
            'icon' => 'mail',
            'count' => (clone $messageBase)->count(),
            'items' => (clone $messageBase)->latest()->limit($notifLimit)->get()->map(fn ($m) => [
                'icon' => 'mail',
                'title' => $m->subject ?: 'Pesan kontak baru',
                'text' => $m->name.' · '.\Illuminate\Support\Str::limit((string) $m->message, 60),
                'time' => $m->created_at,
                'readUrl' => route('admin.notifications.messages.read', $m),
            ])->all(),
            'moreUrl' => route('admin.messages.index'),
        ];
    }
    $moduleMap = defined(\App\Models\User::class.'::ADMIN_MODULES')
        ? \App\Models\User::ADMIN_MODULES
        : [
            'dashboard' => ['label' => 'Dasbor', 'route' => 'admin.dashboard', 'icon' => 'layout-dashboard'],
            'orders' => ['label' => 'Pesanan', 'route' => 'admin.orders.index', 'icon' => 'receipt-text'],
            'messages' => ['label' => 'Pesan Kontak', 'route' => 'admin.messages.index', 'icon' => 'mail'],
            'services' => ['label' => 'Layanan', 'route' => 'admin.services.index', 'icon' => 'printer'],
            'categories' => ['label' => 'Kategori', 'route' => 'admin.categories.index', 'icon' => 'layers'],
            'banners' => ['label' => 'Banner', 'route' => 'admin.banners.index', 'icon' => 'megaphone'],
            'promo_videos' => ['label' => 'Video Promosi', 'route' => 'admin.promo-videos.index', 'icon' => 'clapperboard'],
            'articles' => ['label' => 'Artikel', 'route' => 'admin.articles.index', 'icon' => 'book-open-check'],
            'portfolio' => ['label' => 'Portofolio', 'route' => 'admin.portfolio.index', 'icon' => 'palette'],
            'testimonials' => ['label' => 'Testimoni', 'route' => 'admin.testimonials.index', 'icon' => 'star'],
            'faqs' => ['label' => 'FAQ', 'route' => 'admin.faqs.index', 'icon' => 'circle-help'],
            'shipping' => ['label' => 'Ongkir', 'route' => 'admin.shipping.edit', 'icon' => 'truck'],
            'regions' => ['label' => 'Wilayah Kirim', 'route' => 'admin.regions.index', 'icon' => 'map-pin'],
            'settings' => ['label' => 'Pengaturan Situs', 'route' => 'admin.settings.edit', 'icon' => 'settings'],
        ];
    $makeNav = fn ($key) => [
        $moduleMap[$key]['label'],
        $moduleMap[$key]['route'],
        $moduleMap[$key]['icon'],
        $key === 'dashboard' ? 'admin.dashboard' : 'admin.'.$key.'.*',
    ];
    $nav = collect(['dashboard', 'orders', 'messages'])->filter($canAccessAdminModule)->map($makeNav)->all();
    $content = collect(['services', 'categories', 'banners', 'promo_videos', 'articles', 'portfolio', 'testimonials', 'faqs', 'shipping', 'regions', 'settings'])
        ->filter($canAccessAdminModule)->map($makeNav)->all();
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
            <a class="nav-a {{ request()->routeIs($pattern) ? 'is-active' : '' }}" href="{{ route($route) }}">
                <i data-lucide="{{ $icon }}" class="i"></i>{{ $label }}
                @if($route === 'admin.messages.index' && $unreadMessageCount > 0)
                    <span class="side-nav-unread-badge" aria-label="{{ $unreadMessageCount }} pesan belum dibaca">{{ $unreadMessageCount > 99 ? '99+' : $unreadMessageCount }}</span>
                @endif
                @if($route === 'admin.orders.index' && $newOrderCount > 0)
                    <span class="side-nav-unread-badge" aria-label="{{ $newOrderCount }} pesanan baru">{{ $newOrderCount > 99 ? '99+' : $newOrderCount }}</span>
                @endif
            </a>
        @endforeach
        <div class="nav-group">Konten</div>
        @foreach($content as [$label, $route, $icon, $pattern])
            <a class="nav-a {{ request()->routeIs($pattern) ? 'is-active' : '' }}" href="{{ route($route) }}"><i data-lucide="{{ $icon }}" class="i"></i>{{ $label }}</a>
        @endforeach
        @if($user->is_super_admin)
            <div class="nav-group">Administrasi</div>
            <a class="nav-a {{ request()->routeIs('admin.users.*') ? 'is-active' : '' }}" href="{{ route('admin.users.index') }}">
                <i data-lucide="users" class="i"></i>Pengguna
            </a>
        @endif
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
        <div class="admin-mobile-bar">
            <button class="admin-menu-toggle" type="button" aria-controls="admin-sidebar" aria-expanded="false" aria-label="Tampilkan menu">
                <span></span><span></span><span></span>
            </button>
            <strong>{{ setting('tenant.shortName', 'Admin') }} · Admin</strong>
            @include('admin._notifications')
        </div>
        <button class="admin-side-backdrop" type="button" aria-label="Tutup menu" tabindex="-1"></button>
        @if(session('status'))
            <div class="flash flash-save-toast" role="status" aria-live="polite" data-save-toast>
                <span class="flash-save-toast-icon"><i data-lucide="check" class="i"></i></span>
                <span>{{ session('status') }}</span>
            </div>
        @endif
        @if($errors->any())<div class="flash is-error" role="alert"><strong>Periksa isian:</strong><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
        @yield('content')
    </div>
</div>
<script src="{{ asset('assets/vendor/lucide.min.js') }}"></script>
<script>window.lucide && window.lucide.createIcons();</script>
<script src="{{ asset_v('assets/js/password-toggle.js') }}"></script>
<script>
    (function () {
        var toggle = document.querySelector('.admin-menu-toggle');
        var sidebar = document.querySelector('.admin-side');
        var backdrop = document.querySelector('.admin-side-backdrop');
        if (toggle && sidebar && backdrop) {
            sidebar.id = 'admin-sidebar';
            function setMenu(open) {
                document.body.classList.toggle('admin-menu-open', open);
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                toggle.setAttribute('aria-label', open ? 'Sembunyikan menu' : 'Tampilkan menu');
                backdrop.tabIndex = open ? 0 : -1;
                if (open) {
                    var active = sidebar.querySelector('.nav-a.is-active') || sidebar.querySelector('.nav-a');
                    if (active) active.focus({ preventScroll: true });
                } else {
                    toggle.focus({ preventScroll: true });
                }
            }
            toggle.addEventListener('click', function () {
                setMenu(toggle.getAttribute('aria-expanded') !== 'true');
            });
            backdrop.addEventListener('click', function () { setMenu(false); });
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') setMenu(false);
            });
            sidebar.querySelectorAll('a.nav-a, .side-user-card').forEach(function (link) {
                link.addEventListener('click', function () {
                    if (window.matchMedia('(max-width: 900px)').matches) setMenu(false);
                });
            });
            window.matchMedia('(min-width: 901px)').addEventListener('change', function (event) {
                if (event.matches) {
                    document.body.classList.remove('admin-menu-open');
                    toggle.setAttribute('aria-expanded', 'false');
                    toggle.setAttribute('aria-label', 'Tampilkan menu');
                }
            });
        }
        var notif = document.querySelector('[data-notif]');
        if (notif) {
            var notifToggle = notif.querySelector('[data-notif-toggle]');
            var notifPanel = notif.querySelector('[data-notif-panel]');
            var setNotif = function (open) {
                if (!notifToggle || !notifPanel) return;
                notifPanel.hidden = !open;
                notifToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                notif.classList.toggle('is-open', open);
            };
            if (notifToggle && notifPanel) {
                notifToggle.addEventListener('click', function (event) {
                    event.stopPropagation();
                    setNotif(notifPanel.hidden);
                });
                document.addEventListener('click', function (event) {
                    if (!notif.contains(event.target)) setNotif(false);
                });
                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape') setNotif(false);
                });
                notif.querySelectorAll('[data-notif-tab]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var key = btn.getAttribute('data-notif-tab');
                        notif.querySelectorAll('[data-notif-tab]').forEach(function (other) {
                            var on = other === btn;
                            other.classList.toggle('is-active', on);
                            other.setAttribute('aria-selected', on ? 'true' : 'false');
                        });
                        notif.querySelectorAll('[data-notif-content]').forEach(function (content) {
                            content.hidden = content.getAttribute('data-notif-content') !== key;
                        });
                    });
                });
            }
        }
        // Desktop: lonceng ditaruh di pojok kanan atas header halaman (.crud-hero bila ada).
        var notifHome = document.querySelector('.admin-mobile-bar');
        var desktopHeader = window.matchMedia('(min-width: 901px)');
        var titleRow = null;
        var restoreTitleRow = function () {
            if (!titleRow) return;
            var movedHeading = titleRow.querySelector('h1');
            if (movedHeading && titleRow.parentNode) titleRow.parentNode.insertBefore(movedHeading, titleRow);
            titleRow.remove();
            titleRow = null;
        };
        var placeNotif = function () {
            if (!notif || !notifHome) return;
            var hero = document.querySelector('.admin-main .crud-hero');
            var heading = document.querySelector('.admin-main h1');
            if (desktopHeader.matches && hero) {
                restoreTitleRow();
                if (notif.parentNode !== hero) hero.appendChild(notif);
                notifHome.classList.add('is-notif-moved');
            } else if (desktopHeader.matches && heading) {
                if (!titleRow) {
                    titleRow = document.createElement('div');
                    titleRow.className = 'admin-title-row';
                    heading.parentNode.insertBefore(titleRow, heading);
                    titleRow.appendChild(heading);
                }
                if (notif.parentNode !== titleRow) titleRow.appendChild(notif);
                notifHome.classList.add('is-notif-moved');
            } else {
                restoreTitleRow();
                if (notif.parentNode !== notifHome) notifHome.appendChild(notif);
                notifHome.classList.remove('is-notif-moved');
            }
        };
        placeNotif();
        if (desktopHeader.addEventListener) desktopHeader.addEventListener('change', placeNotif);
        else if (desktopHeader.addListener) desktopHeader.addListener(placeNotif);
        var toast = document.querySelector('[data-save-toast]');
        if (!toast) return;
        window.setTimeout(function () {
            toast.classList.add('is-leaving');
            window.setTimeout(function () { toast.remove(); }, 520);
        }, 3600);
    })();
</script>
@stack('scripts')
</body>
</html>
