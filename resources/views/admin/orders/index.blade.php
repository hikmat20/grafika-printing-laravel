@extends('admin.layout')
@section('title', 'Pesanan')
@section('content')
<h1>Pesanan</h1>
<div class="chip-row">
    <a href="{{ route('admin.orders.index') }}" class="{{ $status === '' ? 'is-active' : '' }}">Semua</a>
    @foreach(\App\Models\Order::STATUSES as $k => $label)<a href="{{ route('admin.orders.index', ['status' => $k]) }}" class="{{ $status === $k ? 'is-active' : '' }}">{{ $label }}</a>@endforeach
</div>
<div class="admin-card" style="overflow-x:auto">
    <table>
        <thead><tr><th>Kode</th><th>Pelanggan</th><th>WhatsApp</th><th>Total</th><th>Status</th><th>Waktu</th></tr></thead>
        <tbody>
        @forelse($orders as $o)
            <tr><td><a href="{{ route('admin.orders.show', $o) }}">{{ $o->code }}</a></td><td>{{ $o->customer_name }}</td><td>{{ $o->customer_phone }}</td><td>{{ rupiah($o->total) }}</td><td><span class="badge-s">{{ $o->statusLabel() }}</span></td><td>{{ $o->created_at->format('d/m/Y H:i') }}</td></tr>
        @empty
            <tr><td colspan="6">Belum ada pesanan.</td></tr>
        @endforelse
        </tbody>
    </table>
    {{ $orders->links() }}
</div>
@endsection
