@extends('admin.layout')
@section('title', 'Pesan Kontak')

@push('styles')
<link rel="stylesheet" href="{{ asset_v('assets/css/admin-crud.css') }}">
<link rel="stylesheet" href="{{ asset_v('assets/css/admin-ops.css') }}">
@endpush

@section('content')
<div class="crud-page ops-page">
    <header class="crud-hero">
        <div class="crud-hero-text">
            <span class="page-eyebrow"><i data-lucide="mail" class="i"></i> Operasional</span>
            <h1>Pesan Kontak</h1>
            <p>Pesan yang dikirim pelanggan lewat formulir kontak. Balas lewat WhatsApp langsung dari daftar, tanpa membuka tab baru dua kali.</p>
        </div>
        <div class="crud-hero-actions">
            <a class="btn btn-outline-brand" href="{{ route('admin.dashboard') }}">
                <i data-lucide="layout-dashboard" class="i"></i><span>Dasbor</span>
            </a>
            @if($unreadCount)
                <form class="ops-message-form" method="post" action="{{ route('admin.messages.readAll') }}">
                    @csrf @method('PATCH')
                    <button class="btn btn-brand" type="submit">
                        <i data-lucide="mail-open" class="i"></i><span>Tandai semua dibaca</span>
                    </button>
                </form>
            @endif
        </div>
    </header>

    @if($unreadCount)
        <div class="ops-unread-bar" role="status">
            <i data-lucide="bell" class="i"></i>
            <span><strong>{{ number_format($unreadCount) }}</strong> pesan belum dibaca dari {{ number_format($totalCount) }} pesan masuk.</span>
            <a class="btn btn-soft btn-sm" href="{{ route('admin.messages.index', ['read' => '0']) }}">
                <i data-lucide="filter" class="i"></i> Tampilkan yang belum dibaca
            </a>
        </div>
    @endif

    <div class="crud-card">
        <form class="crud-toolbar" method="get" action="{{ route('admin.messages.index') }}" data-crud-filter>
            <div class="crud-search">
                <i data-lucide="search" class="i"></i>
                <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama, subjek, atau isi pesan..." data-crud-search autocomplete="off">
            </div>

            <label class="crud-select">
                <span>Status</span>
                <select name="read" data-auto-submit>
                    <option value="">Semua pesan</option>
                    <option value="0" @selected($read === '0')>Belum dibaca ({{ number_format($unreadCount) }})</option>
                    <option value="1" @selected($read === '1')>Sudah dibaca</option>
                </select>
            </label>

            <label class="crud-select crud-select-sm">
                <span>Baris</span>
                <select name="per_page" data-auto-submit>
                    @foreach([10, 25, 50, 100] as $size)
                        <option value="{{ $size }}" @selected($perPage === $size)>{{ $size }}</option>
                    @endforeach
                </select>
            </label>

            @if($q !== '' || $read !== '')
                <a class="btn btn-ghost" href="{{ route('admin.messages.index') }}">
                    <i data-lucide="rotate-ccw" class="i"></i><span>Reset</span>
                </a>
            @endif

            <span class="ops-kbd-hint" style="margin-left:auto">
                <kbd>/</kbd> untuk mencari cepat
            </span>
        </form>

        <div class="ops-card-body">
            @forelse($messages as $m)
                <article class="ops-message {{ $m->is_read ? '' : 'is-unread' }}">
                    <div>
                        <div class="ops-message-head">
                            <strong>{{ $m->name }}</strong>
                            @if(! $m->is_read)<span class="ops-status is-unread">Baru</span>@endif
                            @if($m->subject)<span class="ops-message-subject">· {{ $m->subject }}</span>@endif
                            <time datetime="{{ $m->created_at->toIso8601String() }}">{{ $m->created_at->format('d M Y, H:i') }}</time>
                        </div>
                        <div class="ops-message-body">
                            <p>{{ $m->message }}</p>
                        </div>
                        <div class="ops-message-contact">
                            @if($m->phone)
                                <span><i data-lucide="phone" class="i"></i> {{ $m->phone }}</span>
                            @endif
                            @if($m->email)
                                <span><i data-lucide="at-sign" class="i"></i> {{ $m->email }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="ops-message-actions">
                        @if($m->phone)
                            <a class="btn btn-wa btn-sm" target="_blank" rel="noopener"
                               href="{{ 'https://wa.me/'.preg_replace('/^0/', '62', preg_replace('/\D+/', '', $m->phone)).'?text='.rawurlencode('Halo '.$m->name.', terima kasih sudah menghubungi '.setting('tenant.name', config('app.name')).'.') }}">
                                <i data-lucide="message-circle" class="i"></i> Balas
                            </a>
                        @endif
                        <form class="ops-message-form" method="post" action="{{ route('admin.messages.update', $m) }}">
                            @csrf @method('PATCH')
                            <button class="btn btn-soft btn-sm" type="submit">
                                <i data-lucide="{{ $m->is_read ? 'mail' : 'mail-open' }}" class="i"></i>
                                {{ $m->is_read ? 'Belum dibaca' : 'Tandai dibaca' }}
                            </button>
                        </form>
                        <form class="ops-message-form" method="post" action="{{ route('admin.messages.destroy', $m) }}"
                              onsubmit="return confirm('Hapus pesan dari {{ $m->name }}?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger-ghost btn-sm" type="submit" title="Hapus pesan">
                                <i data-lucide="trash-2" class="i"></i>
                            </button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="crud-empty">
                    <span class="crud-empty-ico"><i data-lucide="{{ $q !== '' || $read !== '' ? 'search-x' : 'mail' }}" class="i"></i></span>
                    <h3>{{ $q !== '' || $read !== '' ? 'Tidak ada pesan yang cocok' : 'Belum ada pesan' }}</h3>
                    <p>{{ $q !== '' || $read !== '' ? 'Ubah kata kunci atau filter untuk melihat pesan lain.' : 'Pesan dari formulir kontak situs akan muncul di sini.' }}</p>
                    @if($q !== '' || $read !== '')
                        <a class="btn btn-outline-brand" href="{{ route('admin.messages.index') }}"><i data-lucide="rotate-ccw" class="i"></i> Hapus filter</a>
                    @else
                        <a class="btn btn-outline-brand" href="{{ route('admin.dashboard') }}"><i data-lucide="layout-dashboard" class="i"></i> Ke dasbor</a>
                    @endif
                </div>
            @endforelse
        </div>

        <div class="crud-meta is-bottom">
            <span>Menampilkan <strong>{{ $messages->firstItem() ?? 0 }}–{{ $messages->lastItem() ?? 0 }}</strong> dari <strong>{{ number_format($messages->total()) }}</strong> pesan</span>
            <div class="crud-chips">
                @if($q !== '')<span class="crud-chip"><i data-lucide="search" class="i"></i> “{{ $q }}”</span>@endif
                @if($read !== '')<span class="crud-chip"><i data-lucide="circle-dot" class="i"></i> {{ $read === '1' ? 'Sudah dibaca' : 'Belum dibaca' }}</span>@endif
            </div>
        </div>

        @if($messages->hasPages())
            <div class="crud-foot">
                <span>Halaman <strong>{{ $messages->currentPage() }}</strong> dari <strong>{{ $messages->lastPage() }}</strong></span>
                {{ $messages->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset_v('assets/js/admin-crud.js') }}"></script>
<script src="{{ asset_v('assets/js/admin-ops.js') }}"></script>
@endpush
