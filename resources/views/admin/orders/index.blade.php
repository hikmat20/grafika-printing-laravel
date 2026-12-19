@extends('admin.layout')
@section('title', 'Pesanan')

@push('styles')
<link rel="stylesheet" href="{{ asset_v('assets/css/admin-crud.css') }}">
<link rel="stylesheet" href="{{ asset_v('assets/css/admin-ops.css') }}">
@endpush

@php
    $statusLabels = \App\Models\Order::STATUSES;
@endphp

@section('content')
<div class="crud-page ops-page">
    <header class="crud-hero">
        <div class="crud-hero-text">
            <span class="page-eyebrow"><i data-lucide="receipt-text" class="i"></i> Operasional</span>
            <h1>Pesanan</h1>
            <p>Cari pesanan lewat kode, nama, atau nomor WhatsApp. Klik status di bawah untuk menyaring cepat tanpa mengetik.</p>
        </div>
        <div class="crud-hero-actions">
            <a class="btn btn-outline-brand" href="{{ route('admin.dashboard') }}">
                <i data-lucide="layout-dashboard" class="i"></i><span>Dasbor</span>
            </a>
            <a class="btn btn-brand" href="{{ route('admin.messages.index', ['read' => '0']) }}">
                <i data-lucide="mail" class="i"></i><span>Pesan masuk</span>
            </a>
        </div>
    </header>

    {{-- Pintasan status --}}
    <section class="ops-shortcuts" aria-label="Saring cepat status">
        <a class="ops-shortcut {{ $status === '' ? 'is-active' : '' }}" href="{{ route('admin.orders.index') }}">
            <span class="ops-shortcut-ico"><i data-lucide="layers" class="i"></i></span>
            <span class="ops-shortcut-body">
                <strong>Semua pesanan</strong>
                <small>Seluruh riwayat</small>
            </span>
            @if($totalOrders > 0)
                <span class="ops-shortcut-count" aria-label="{{ number_format($totalOrders) }} pesanan">{{ number_format($totalOrders) }}</span>
            @endif
        </a>

        @foreach($statusLabels as $key => $label)
            <a class="ops-shortcut is-st-{{ $key }} {{ $status === $key ? 'is-active' : '' }}" href="{{ route('admin.orders.index', ['status' => $key]) }}">
                <span class="ops-shortcut-ico"><i data-lucide="{{ ['diterima' => 'inbox', 'diproses' => 'loader-circle', 'siap' => 'package-check', 'selesai' => 'circle-check', 'dibatalkan' => 'ban'][$key] ?? 'circle' }}" class="i"></i></span>
                <span class="ops-shortcut-body">
                    <strong>{{ $label }}</strong>
                    <small>{{ ['diterima' => 'Perlu diproses', 'diproses' => 'Sedang dikerjakan', 'siap' => 'Menunggu serah terima', 'selesai' => 'Sudah beres', 'dibatalkan' => 'Tidak dilanjutkan'][$key] ?? '' }}</small>
                </span>
                @if(($statusCounts[$key] ?? 0) > 0)
                    <span class="ops-shortcut-count" aria-label="{{ number_format($statusCounts[$key]) }} pesanan">{{ number_format($statusCounts[$key]) }}</span>
                @endif
            </a>
        @endforeach
    </section>

    <div class="crud-card">
        <form class="crud-toolbar" method="get" action="{{ route('admin.orders.index') }}" data-crud-filter>
            <div class="crud-search">
                <i data-lucide="search" class="i"></i>
                <input type="search" name="q" value="{{ $q }}" placeholder="Cari kode, nama, atau WhatsApp..." data-crud-search autocomplete="off">
            </div>

            <label class="crud-select">
                <span>Status</span>
                <select name="status" data-auto-submit>
                    <option value="">Semua status</option>
                    @foreach($statusLabels as $key => $label)
                        <option value="{{ $key }}" @selected($status === $key)>{{ $label }} ({{ number_format($statusCounts[$key] ?? 0) }})</option>
                    @endforeach
                </select>
            </label>

            <label class="crud-select">
                <span>Pembayaran</span>
                <select name="payment" data-auto-submit>
                    <option value="">Semua pembayaran</option>
                    @foreach($paymentStatuses as $key => $label)
                        <option value="{{ $key }}" @selected($payment === $key)>{{ $label }}</option>
                    @endforeach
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

            @if($q !== '' || $status !== '' || $payment !== '')
                <a class="btn btn-ghost" href="{{ route('admin.orders.index') }}">
                    <i data-lucide="rotate-ccw" class="i"></i><span>Reset</span>
                </a>
            @endif

            <a class="btn btn-outline-brand" href="{{ route('admin.orders.export', array_filter(['q' => $q, 'status' => $status, 'payment' => $payment])) }}">
                <i data-lucide="download" class="i"></i><span>CSV</span>
            </a>

            <span class="ops-kbd-hint" style="margin-left:auto">
                <kbd>/</kbd> untuk mencari cepat
            </span>
        </form>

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
                @forelse($orders as $o)
                    @php $rowNumber = ($orders->currentPage() - 1) * $orders->perPage() + $loop->iteration; @endphp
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
                        <td data-label="Status">
                            <div class="d-flex flex-column gap-1 align-items-start">
                                <span class="ops-status is-{{ $o->status }}">{{ $o->statusLabel() }}</span>
                                <span class="ops-status is-{{ $o->payment_status }}">{{ $o->paymentStatusLabel() }}</span>
                            </div>
                        </td>
                        <td data-label="Dibuat">
                            <span class="crud-date">{{ $o->created_at->format('d/m/Y') }}</span>
                            <small class="crud-time">{{ $o->created_at->format('H:i') }}</small>
                        </td>
                        <td class="col-actions">
                            <div class="crud-actions">
                                <a class="crud-act crud-act-view" href="{{ route('admin.orders.show', $o) }}" title="Lihat pesanan {{ $o->code }}">
                                    <i data-lucide="eye" class="i"></i><span>Lihat</span>
                                </a>
                                <form class="crud-act-form" method="post" action="{{ route('admin.orders.destroy', $o) }}"
                                      onsubmit="return confirm('Hapus pesanan {{ $o->code }}? Tindakan ini tidak bisa dibatalkan.')">
                                    @csrf @method('DELETE')
                                    <button class="crud-act crud-act-delete" type="submit" title="Hapus pesanan {{ $o->code }}">
                                        <i data-lucide="trash-2" class="i"></i><span>Hapus</span>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="crud-empty">
                                <span class="crud-empty-ico"><i data-lucide="search-x" class="i"></i></span>
                                <h3>{{ $q !== '' || $status !== '' ? 'Tidak ada pesanan yang cocok' : 'Belum ada pesanan' }}</h3>
                                <p>{{ $q !== '' || $status !== '' ? 'Ubah kata kunci atau pilih status lain untuk melihat pesanan.' : 'Pesanan pelanggan akan muncul di sini setelah checkout.' }}</p>
                                @if($q !== '' || $status !== '')
                                    <a class="btn btn-outline-brand" href="{{ route('admin.orders.index') }}"><i data-lucide="rotate-ccw" class="i"></i> Hapus filter</a>
                                @else
                                    <a class="btn btn-outline-brand" href="{{ route('home') }}" target="_blank" rel="noopener"><i data-lucide="external-link" class="i"></i> Lihat situs</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="crud-meta is-bottom">
            <span>Menampilkan <strong>{{ $orders->firstItem() ?? 0 }}–{{ $orders->lastItem() ?? 0 }}</strong> dari <strong>{{ number_format($orders->total()) }}</strong> pesanan</span>
            <div class="crud-chips">
                @if($q !== '')<span class="crud-chip"><i data-lucide="search" class="i"></i> “{{ $q }}”</span>@endif
                @if($status !== '')<span class="crud-chip"><i data-lucide="circle-dot" class="i"></i> {{ $statusLabels[$status] ?? $status }}</span>@endif
            </div>
        </div>

        @if($orders->hasPages())
            <div class="crud-foot">
                <span>Halaman <strong>{{ $orders->currentPage() }}</strong> dari <strong>{{ $orders->lastPage() }}</strong></span>
                {{ $orders->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset_v('assets/js/admin-crud.js') }}"></script>
<script src="{{ asset_v('assets/js/admin-ops.js') }}"></script>
@endpush
