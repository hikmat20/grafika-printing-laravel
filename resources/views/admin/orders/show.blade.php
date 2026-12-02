@extends('admin.layout')
@section('title', 'Pesanan '.$order->code)
@section('content')
<h1>Pesanan {{ $order->code }}</h1>
<div class="row g-3">
    <div class="col-lg-8">
        <div class="admin-card">
            <table>
                <thead><tr><th>Layanan</th><th>Spesifikasi</th><th>Jumlah</th><th>Harga</th><th>Subtotal</th></tr></thead>
                <tbody>
                @foreach($order->items as $it)
                    <tr><td>{{ $it->name }}</td><td>{{ collect($it->options ?? [])->map(fn ($v, $k) => "$k: $v")->implode(', ') }}</td><td>{{ $it->qty }} {{ $it->unit }}</td><td>{{ rupiah($it->unit_price) }}</td><td>{{ rupiah($it->subtotal()) }}</td></tr>
                @endforeach
                </tbody>
            </table>
            <p class="text-end mt-3 mb-0">Subtotal: {{ rupiah($order->subtotal) }}<br>Ongkir: {{ rupiah($order->shipping_cost) }}<br><strong>Total: {{ rupiah($order->total) }}</strong></p>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="admin-card">
            <p class="mb-1"><strong>{{ $order->customer_name }}</strong></p>
            <p class="mb-1">{{ $order->customer_phone }}</p>
            <a class="btn btn-wa btn-sm mb-3" target="_blank" rel="noopener" href="{{ 'https://wa.me/'.preg_replace('/^0/', '62', preg_replace('/\D+/', '', $order->customer_phone)).'?text='.rawurlencode('Halo '.$order->customer_name.', pesanan '.$order->code.' Anda: '.$order->statusLabel().'.') }}">Hubungi via WhatsApp</a>
            @if($order->note)<p class="help">Catatan: {{ $order->note }}</p>@endif
            <hr>
            @if($order->isShipped())
                <p class="mb-1"><strong>Kirim:</strong> {{ $order->courier }} • est. {{ $order->eta }} • {{ number_format($order->weight_gram / 1000, 2, ',', '.') }} kg</p>
                <p class="mb-2">{{ $order->address }}, {{ $order->region?->label() }} {{ $order->postal }}</p>
            @else
                <p class="mb-2"><strong>Ambil di toko</strong></p>
            @endif
            <form method="post" action="{{ route('admin.orders.update', $order) }}">@csrf @method('PATCH')
                <label class="form-label" for="status">Status</label>
                <select class="form-select mb-2" id="status" name="status">@foreach(\App\Models\Order::STATUSES as $k => $label)<option value="{{ $k }}" @selected($order->status === $k)>{{ $label }}</option>@endforeach</select>
                @if($order->isShipped())
                    <label class="form-label" for="resi">Nomor resi</label>
                    <input class="form-control mb-2" id="resi" name="resi" value="{{ old('resi', $order->resi) }}" maxlength="80">
                @endif
                <button class="btn btn-brand w-100" type="submit">Perbarui</button>
                <div class="help mt-1">Perubahan status/resi dikabarkan ke pelanggan lewat WhatsApp bila notifikasi aktif.</div>
            </form>
            <form class="mt-2" method="post" action="{{ route('admin.orders.destroy', $order) }}" onsubmit="return confirm('Hapus pesanan ini?')">@csrf @method('DELETE')<button class="btn btn-outline-danger w-100 btn-sm" type="submit">Hapus pesanan</button></form>
        </div>
    </div>
</div>
@endsection
