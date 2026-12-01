@extends('admin.layout')
@section('title', 'Dasbor')
@section('content')
<h1>Dasbor</h1>
<div class="stat-grid">
    <div class="stat"><span>Total pesanan</span><b>{{ $orderCount }}</b></div>
    <div class="stat"><span>Pesanan baru</span><b>{{ $newOrders }}</b></div>
    <div class="stat"><span>Omzet selesai</span><b>{{ rupiah($revenue) }}</b></div>
    <div class="stat"><span>Layanan</span><b>{{ $serviceCount }}</b></div>
    <div class="stat"><span>Pesan belum dibaca</span><b>{{ $unreadMessages }}</b></div>
</div>
<div class="admin-card">
    <h2 class="h5">Pesanan terbaru</h2>
    <table>
        <thead><tr><th>Kode</th><th>Pelanggan</th><th>Total</th><th>Status</th><th>Waktu</th></tr></thead>
        <tbody>
        @forelse($latestOrders as $o)
            <tr><td><a href="{{ route('admin.orders.show', $o) }}">{{ $o->code }}</a></td><td>{{ $o->customer_name }}</td><td>{{ rupiah($o->total) }}</td><td><span class="badge-s">{{ $o->statusLabel() }}</span></td><td>{{ $o->created_at->format('d/m/Y H:i') }}</td></tr>
        @empty
            <tr><td colspan="5">Belum ada pesanan.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
