@extends('admin.layout')
@section('title', 'Dasbor')

@push('styles')
<link rel="stylesheet" href="{{ asset_v('assets/css/admin-crud.css') }}">
<link rel="stylesheet" href="{{ asset_v('assets/css/admin-ops.css') }}">
@endpush

@php
    $statusTotal = $statusSeries->sum('value');
    $pendingOrders = $newOrders + $processingOrders + $readyOrders;
@endphp

@section('content')
<div class="crud-page ops-page">
    <header class="crud-hero">
        <div class="crud-hero-text">
            <span class="page-eyebrow"><i data-lucide="layout-dashboard" class="i"></i> Operasional</span>
            <h1>Dasbor</h1>
            <p>Pantau pesanan, pendapatan, dan pesan masuk {{ setting('tenant.name') }} dalam satu layar. Gunakan pintasan di bawah untuk menuju pekerjaan yang paling sering Anda buka.</p>
        </div>
        <div class="crud-hero-actions">
            @if(auth()->user()->canAccessAdminModule('messages'))
                <a class="btn btn-outline-brand" href="{{ route('admin.messages.index') }}">
                    <i data-lucide="mail" class="i"></i><span>Pesan{{ $unreadMessages ? ' ('.$unreadMessages.')' : '' }}</span>
                </a>
            @endif
            <a class="btn btn-brand" href="{{ route('admin.orders.index') }}">
                <i data-lucide="receipt-text" class="i"></i><span>Kelola pesanan</span>
            </a>
        </div>
    </header>

    {{-- Pintasan cepat --}}
    <section class="ops-shortcuts" aria-label="Pintasan cepat">
        {{-- Urutan mengikuti alur pesanan: baru → menunggu bayar → dikerjakan → siap. --}}
        <a class="ops-shortcut {{ $newOrders ? 'is-new is-pulse' : 'is-plain' }}" href="{{ route('admin.orders.index', ['status' => 'diterima']) }}">
            <span class="ops-shortcut-ico"><i data-lucide="inbox" class="i"></i></span>
            <span class="ops-shortcut-body">
                <strong>Pesanan baru</strong>
                <small>{{ $newOrders ? 'Perlu dicek & dikonfirmasi harganya' : 'Belum ada pesanan baru' }}</small>
            </span>
            @if($newOrders > 0)
                <span class="ops-shortcut-count" aria-label="{{ $newOrders }} pesanan baru">{{ $newOrders }}</span>
            @endif
        </a>

        <a class="ops-shortcut {{ $awaitingPayment ? 'is-warn' : 'is-plain' }}" href="{{ route('admin.orders.index', ['payment' => $pendingPayments ? 'pending' : 'unpaid']) }}">
            <span class="ops-shortcut-ico"><i data-lucide="wallet" class="i"></i></span>
            <span class="ops-shortcut-body">
                <strong>Menunggu pembayaran</strong>
                <small>{{ $pendingPayments ? $pendingPayments.' bukti bayar perlu diverifikasi' : 'Belum dibayar pelanggan' }}</small>
            </span>
            @if($awaitingPayment > 0)
                <span class="ops-shortcut-count" aria-label="{{ $awaitingPayment }} pesanan menunggu pembayaran">{{ $awaitingPayment }}</span>
            @endif
        </a>

        <a class="ops-shortcut is-accent" href="{{ route('admin.orders.index', ['status' => 'diproses']) }}">
            <span class="ops-shortcut-ico"><i data-lucide="loader-circle" class="i"></i></span>
            <span class="ops-shortcut-body">
                <strong>Sedang dikerjakan</strong>
                <small>Dikerjakan tim</small>
            </span>
            @if($processingOrders > 0)
                <span class="ops-shortcut-count" aria-label="{{ $processingOrders }} pesanan">{{ $processingOrders }}</span>
            @endif
        </a>

        <a class="ops-shortcut is-ok" href="{{ route('admin.orders.index', ['status' => 'siap']) }}">
            <span class="ops-shortcut-ico"><i data-lucide="package-check" class="i"></i></span>
            <span class="ops-shortcut-body">
                <strong>Siap dikirim/diambil</strong>
                <small>Menunggu serah terima</small>
            </span>
            @if($readyOrders > 0)
                <span class="ops-shortcut-count" aria-label="{{ $readyOrders }} pesanan">{{ $readyOrders }}</span>
            @endif
        </a>

        @if(auth()->user()->canAccessAdminModule('messages'))
            <a class="ops-shortcut {{ $unreadMessages ? 'is-danger' : 'is-plain' }}" href="{{ route('admin.messages.index', $unreadMessages ? ['read' => '0'] : []) }}">
                <span class="ops-shortcut-ico"><i data-lucide="mail" class="i"></i></span>
                <span class="ops-shortcut-body">
                    <strong>Pesan belum dibaca</strong>
                    <small>{{ $unreadMessages ? 'Segera dibalas' : 'Semua sudah dibaca' }}</small>
                </span>
                @if($unreadMessages > 0)
                    <span class="ops-shortcut-count" aria-label="{{ $unreadMessages }} pesan belum dibaca">{{ $unreadMessages }}</span>
                @endif
            </a>
        @endif

        <a class="ops-shortcut is-plain" href="{{ route('admin.services.create') }}">
            <span class="ops-shortcut-ico"><i data-lucide="plus" class="i"></i></span>
            <span class="ops-shortcut-body">
                <strong>Tambah layanan</strong>
                <small>{{ $serviceCount }} layanan aktif</small>
            </span>
            <span class="ops-shortcut-count"><i data-lucide="arrow-right" class="i" style="width:14px;height:14px"></i></span>
        </a>
    </section>

    {{-- Ringkasan angka --}}
    <section class="ops-stats" aria-label="Ringkasan angka">
        <div class="ops-stat">
            <span class="ops-stat-ico"><i data-lucide="receipt-text" class="i"></i></span>
            <span class="ops-stat-label">Total pesanan</span>
            <strong class="ops-stat-value">{{ number_format($orderCount) }}</strong>
            <span class="ops-stat-meta">{{ $todayOrders }} pesanan hari ini</span>
        </div>
        <div class="ops-stat is-warn">
            <span class="ops-stat-ico"><i data-lucide="clock" class="i"></i></span>
            <span class="ops-stat-label">Belum selesai</span>
            <strong class="ops-stat-value">{{ number_format($pendingOrders) }}</strong>
            <span class="ops-stat-meta">dari {{ number_format($orderCount) }} pesanan</span>
        </div>
        <div class="ops-stat is-ok">
            <span class="ops-stat-ico"><i data-lucide="wallet" class="i"></i></span>
            <span class="ops-stat-label">Omzet lunas</span>
            <strong class="ops-stat-value">{{ rupiah($revenue) }}</strong>
            <span class="ops-stat-meta">dari pesanan yang sudah dibayar</span>
        </div>
        <div class="ops-stat is-accent">
            <span class="ops-stat-ico"><i data-lucide="chart-column" class="i"></i></span>
            <span class="ops-stat-label">Pesanan 14 hari</span>
            <strong class="ops-stat-value">{{ number_format($ordersInPeriod) }}</strong>
            <span class="ops-stat-meta">{{ rupiah($revenueInPeriod) }} masuk</span>
        </div>
        @if(auth()->user()->canAccessAdminModule('messages'))
        <a class="ops-stat ops-stat-message {{ $unreadMessages ? 'is-danger' : 'is-muted' }}" href="{{ route('admin.messages.index', $unreadMessages ? ['read' => '0'] : []) }}">
            <span class="ops-stat-ico"><i data-lucide="mail" class="i"></i></span>
            <span class="ops-stat-label">Pesan masuk</span>
            <strong class="ops-stat-value">{{ number_format($messageCount) }}</strong>
            <span class="ops-stat-meta"><span class="ops-unread-badge">{{ number_format($unreadMessages) }} belum dibaca</span></span>
        </a>
        @endif
        <div class="ops-stat is-muted">
            <span class="ops-stat-ico"><i data-lucide="printer" class="i"></i></span>
            <span class="ops-stat-label">Layanan</span>
            <strong class="ops-stat-value">{{ number_format($serviceCount) }}</strong>
            <span class="ops-stat-meta">terdaftar di katalog</span>
        </div>
    </section>

    {{-- Pesanan baru ( prioritas ) --}}
    <section class="crud-card ops-new-orders" aria-labelledby="new-orders-title">
        <div class="ops-card-head">
            <div>
                <span class="ops-card-eyebrow"><i data-lucide="inbox" class="i"></i> Prioritas hari ini</span>
                <h2 id="new-orders-title">Pesanan baru</h2>
                <p>Pesanan yang baru masuk dan belum diproses. Segera tindaklanjuti agar pelanggan tidak menunggu.</p>
            </div>
            <div class="ops-card-actions">
                <span class="ops-new-count" aria-label="{{ $newOrders }} pesanan baru">
                    <strong>{{ $newOrders }}</strong>
                    <small>pesanan</small>
                </span>
                <a class="btn btn-brand btn-sm" href="{{ route('admin.orders.index', ['status' => 'diterima']) }}">
                    <i data-lucide="arrow-right" class="i"></i> Lihat semua
                </a>
            </div>
        </div>
        <div class="ops-card-body">
            @if($newOrderList->isEmpty())
                <div class="ops-note">
                    <i data-lucide="circle-check" class="i"></i>
                    <span>Belum ada pesanan baru yang menunggu diproses. Pesanan masuk akan muncul di sini.</span>
                </div>
            @else
                <div class="ops-new-list">
                    @foreach($newOrderList as $o)
                        <div class="ops-new-row">
                            <span class="ops-new-ico"><i data-lucide="receipt-text" class="i"></i></span>
                            <div class="ops-new-body">
                                <strong>{{ $o->code }}</strong>
                                <span>{{ $o->customer_name }} · {{ $o->customer_phone }}</span>
                            </div>
                            <strong class="crud-price">{{ rupiah($o->total) }}</strong>
                            <span class="crud-date">{{ $o->created_at->format('d/m/Y H:i') }}</span>
                            <a class="crud-act crud-act-view" href="{{ route('admin.orders.show', $o) }}">
                                <i data-lucide="eye" class="i"></i><span>Buka</span>
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- Grafik utama --}}
    <section class="ops-grid ops-grid-2" aria-label="Grafik pesanan">
        <div class="crud-card">
            <div class="ops-card-head">
                <div>
                    <span class="ops-card-eyebrow"><i data-lucide="chart-column" class="i"></i> Tren pesanan</span>
                    <h2>Pesanan {{ $chartDays }} hari terakhir</h2>
                    <p>Total {{ number_format($ordersInPeriod) }} pesanan masuk pada periode ini.</p>
                </div>
                <div class="ops-card-actions">
                    <a class="btn btn-soft btn-sm" href="{{ route('admin.orders.index') }}">
                        <i data-lucide="arrow-right" class="i"></i> Semua pesanan
                    </a>
                </div>
            </div>
            <div class="ops-card-body">
                <div class="ops-chart" data-chart="bar" data-height="230" data-label="Jumlah pesanan per hari" data-series='@json($orderSeries)'></div>
            </div>
        </div>

        <div class="crud-card">
            <div class="ops-card-head">
                <div>
                    <span class="ops-card-eyebrow"><i data-lucide="chart-pie" class="i"></i> Distribusi</span>
                    <h2>Status pesanan</h2>
                    <p>Posisi semua pesanan saat ini.</p>
                </div>
            </div>
            <div class="ops-card-body">
                <div class="ops-donut-wrap">
                    <div class="ops-chart" data-chart="donut" data-center-label="Pesanan" data-series='@json($statusSeries)'>
                        <div class="ops-donut">
                            <span class="ops-donut-center">
                                <strong data-donut-total>0</strong>
                                <small data-donut-label>Pesanan</small>
                            </span>
                        </div>
                    </div>
                    <ul class="ops-legend">
                        @foreach($statusSeries as $s)
                            <li>
                                <span class="ops-swatch" style="background: {{ $s['color'] }}"></span>
                                <span>{{ $s['label'] }}</span>
                                <strong class="ops-legend-value">{{ $s['value'] }}</strong>
                                <span class="ops-legend-pct">{{ $statusTotal ? round($s['value'] / $statusTotal * 100) : 0 }}%</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </section>

    {{-- Grafik pendapatan & layanan terlaris --}}
    <section class="ops-grid ops-grid-even" aria-label="Grafik pendapatan">
        <div class="crud-card">
            <div class="ops-card-head">
                <div>
                    <span class="ops-card-eyebrow"><i data-lucide="trending-up" class="i"></i> Pendapatan</span>
                    <h2>Transaksi {{ $chartDays }} hari terakhir</h2>
                    <p>{{ rupiah($revenueInPeriod) }} dari pesanan yang sudah lunas pada periode ini.</p>
                </div>
            </div>
            <div class="ops-card-body">
                <div class="ops-chart" data-chart="area" data-height="230" data-label="Pendapatan per hari" data-series='@json($revenueSeries)'></div>
            </div>
        </div>

        <div class="crud-card">
            <div class="ops-card-head">
                <div>
                    <span class="ops-card-eyebrow"><i data-lucide="sparkles" class="i"></i> Favorit pelanggan</span>
                    <h2>Layanan terlaris</h2>
                    <p>Jumlah satuan terjual dari item pesanan.</p>
                </div>
                <div class="ops-card-actions">
                    <a class="btn btn-soft btn-sm" href="{{ route('admin.services.index') }}">
                        <i data-lucide="printer" class="i"></i> Layanan
                    </a>
                </div>
            </div>
            <div class="ops-card-body">
                @if($topServices->isEmpty())
                    <div class="ops-bars">
                        <p class="ops-stat-meta" style="margin:0">Belum ada item pesanan tercatat.</p>
                    </div>
                @else
                    @php $maxQty = max($topServices->max('total'), 1); @endphp
                    <div class="ops-bars">
                        @foreach($topServices as $service)
                            <div class="ops-bar-row">
                                <div class="ops-bar-top">
                                    <span>{{ $service->name }}</span>
                                    <strong>{{ number_format($service->total) }} terjual</strong>
                                </div>
                                <div class="ops-bar-track">
                                    <span class="ops-bar-fill" style="width: {{ round($service->total / $maxQty * 100) }}%"></span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- Pesanan terbaru --}}
    <section class="crud-card" aria-labelledby="latest-orders-title">
        <div class="ops-card-head">
            <div>
                <span class="ops-card-eyebrow"><i data-lucide="history" class="i"></i> Aktivitas</span>
                <h2 id="latest-orders-title">Pesanan terbaru</h2>
                <p>Delapan pesanan yang masuk paling baru.</p>
            </div>
            <div class="ops-card-actions">
                <a class="btn btn-soft btn-sm" href="{{ route('admin.orders.index') }}">
                    <i data-lucide="list" class="i"></i> Semua pesanan
                </a>
            </div>
        </div>
        <div class="crud-table-wrap">
            <table class="crud-table">
                <thead>
                    <tr>
                        <th class="col-no">No.</th>
                        <th>Kode</th>
                        <th>Pelanggan</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Dibuat</th>
                        <th class="col-actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($latestOrders as $o)
                    @php $rowNumber = $loop->iteration; @endphp
                    <tr>
                        <td class="col-no"><span class="crud-no">{{ $rowNumber }}</span></td>
                        <td data-label="Kode">
                            <div class="crud-primary">
                                <strong>{{ $o->code }}</strong>
                                <span class="crud-inline">
                                    <i data-lucide="{{ $o->isShipped() ? 'truck' : 'store' }}" class="i"></i>
                                    {{ $o->isShipped() ? 'Kirim' : 'Ambil di toko' }}
                                </span>
                            </div>
                        </td>
                        <td data-label="Pelanggan">
                            <div class="crud-primary">
                                <strong>{{ $o->customer_name }}</strong>
                                <small>{{ $o->customer_phone }}</small>
                            </div>
                        </td>
                        <td data-label="Total"><strong class="crud-price">{{ rupiah($o->total) }}</strong></td>
                        <td data-label="Status"><span class="ops-status is-{{ $o->status }}">{{ $o->statusLabel() }}</span></td>
                        <td data-label="Dibuat">
                            <span class="crud-date">{{ $o->created_at->format('d/m/Y') }}</span>
                            <small class="crud-time">{{ $o->created_at->format('H:i') }}</small>
                        </td>
                        <td class="col-actions">
                            <div class="crud-actions">
                                <a class="crud-act crud-act-view" href="{{ route('admin.orders.show', $o) }}">
                                    <i data-lucide="eye" class="i"></i><span>Lihat</span>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="crud-empty">
                                <span class="crud-empty-ico"><i data-lucide="receipt-text" class="i"></i></span>
                                <h3>Belum ada pesanan</h3>
                                <p>Pesanan pelanggan akan muncul di sini begitu checkout pertama dilakukan.</p>
                                <a class="btn btn-outline-brand" href="{{ route('home') }}" target="_blank" rel="noopener">
                                    <i data-lucide="external-link" class="i"></i> Lihat situs
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Pesan terbaru --}}
    @if(auth()->user()->canAccessAdminModule('messages'))
    <section class="crud-card" aria-labelledby="latest-messages-title">
        <div class="ops-card-head">
            <div>
                <span class="ops-card-eyebrow"><i data-lucide="mail" class="i"></i> Kotak masuk</span>
                <h2 id="latest-messages-title">Pesan terbaru</h2>
                <p>{{ $unreadMessages }} pesan belum dibaca dari {{ number_format($messageCount) }} pesan masuk.</p>
            </div>
            <div class="ops-card-actions">
                <a class="btn btn-soft btn-sm" href="{{ route('admin.messages.index') }}">
                    <i data-lucide="inbox" class="i"></i> Semua pesan
                </a>
            </div>
        </div>
        <div class="ops-card-body">
            @if($latestMessages->isEmpty())
                <div class="ops-bars">
                    <p class="ops-stat-meta" style="margin:0">Belum ada pesan masuk.</p>
                </div>
            @else
                <div class="ops-messages">
                    @foreach($latestMessages as $m)
                        <article class="ops-message {{ $m->is_read ? '' : 'is-unread' }}">
                            <div>
                                <div class="ops-message-head">
                                    <strong>{{ $m->name }}</strong>
                                    @if(! $m->is_read)<span class="ops-status is-unread">Baru</span>@endif
                                    @if($m->subject)<span class="ops-message-subject">· {{ $m->subject }}</span>@endif
                                    <time datetime="{{ $m->created_at->toIso8601String() }}">{{ $m->created_at->format('d/m/Y H:i') }}</time>
                                </div>
                                <div class="ops-message-body">
                                    <p>{{ $m->message }}</p>
                                </div>
                            </div>
                            <div class="ops-message-actions">
                                <a class="btn btn-soft btn-sm" href="{{ route('admin.messages.index') }}">
                                    <i data-lucide="arrow-right" class="i"></i> Buka
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
    @endif
</div>
@endsection

@push('scripts')
<script src="{{ asset_v('assets/js/admin-ops.js') }}"></script>
@endpush
