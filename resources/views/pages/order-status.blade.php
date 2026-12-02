@extends('layouts.app')

@section('content')
@php $pt = setting('pageText.orderStatus', []); @endphp
@include('partials.page-head', ['current' => 'Lacak Pesanan', 'heading' => data_get($pt, 'title', 'Lacak Pesanan'), 'lead' => data_get($pt, 'lead')])
<section class="section pt-4">
    <div class="container" style="max-width: 760px">
        <form class="search-bar-page" method="get" action="{{ route('order.status') }}">
            <label class="visually-hidden" for="kode">Kode pesanan</label>
            <input class="form-control" id="kode" name="kode" value="{{ $code }}" placeholder="Contoh: SC-261201-AB12" maxlength="40" required>
            <button class="btn btn-brand" type="submit">Lacak</button>
        </form>

        @if($code !== '' && ! $order)
            <div class="flash is-error" role="alert">Pesanan dengan kode <strong>{{ $code }}</strong> tidak ditemukan. Periksa kembali kode Anda.</div>
        @endif

        @if($order)
            <div class="summary-card">
                <h2 class="h5">Pesanan {{ $order->code }}</h2>
                <p class="text-muted-x mb-0">Dibuat {{ tanggal_id($order->created_at) }} • a.n. {{ $order->customer_name }}</p>
                <ol class="track">
                    @foreach(\App\Models\Order::STATUSES as $key => $label)
                        @php $i = $loop->index; $cur = $order->stepIndex(); @endphp
                        <li class="{{ $i < $cur ? 'is-done' : ($i === $cur ? 'is-current' : '') }}">
                            <span class="dot">{{ $i < $cur ? '✓' : $i + 1 }}</span>
                            <span><strong>{{ $label }}</strong></span>
                        </li>
                    @endforeach
                </ol>
                <h3 class="h6">Rincian</h3>
                <ul class="list-unstyled">
                    @foreach($order->items as $it)
                        <li class="summary-row"><span>{{ $it->name }} × {{ $it->qty }} {{ $it->unit }}</span><span>{{ rupiah($it->subtotal()) }}</span></li>
                    @endforeach
                </ul>
                <div class="summary-row"><span>Subtotal</span><span>{{ rupiah($order->subtotal) }}</span></div>
                <div class="summary-row"><span>Ongkir{{ $order->courier ? ' ('.$order->courier.')' : '' }}</span><span>{{ $order->isShipped() ? rupiah($order->shipping_cost) : 'Gratis' }}</span></div>
                <div class="summary-row total"><span>Estimasi total</span><span>{{ rupiah($order->total) }}</span></div>
                <h3 class="h6 mt-4">Pengambilan / pengiriman</h3>
                @if($order->isShipped())
                    <p class="mb-1">{{ $order->courier }} • est. {{ $order->eta }}</p>
                    <p class="mb-1 text-muted-x">{{ $order->address }}, {{ $order->region?->label() }}{{ $order->postal ? ' '.$order->postal : '' }}</p>
                    <p class="mb-0">Nomor resi: <strong>{{ $order->resi ?: 'belum ada (diisi saat pesanan dikirim)' }}</strong></p>
                @else
                    <p class="mb-0">Ambil di toko — {{ setting('shipping.pickup.note') }}</p>
                @endif
            </div>
        @endif
    </div>
</section>
@endsection
