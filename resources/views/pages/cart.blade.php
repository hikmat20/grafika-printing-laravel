@extends('layouts.app')

@section('content')
@php $pt = setting('pageText.cart', []); @endphp
@include('partials.page-head', ['current' => 'Keranjang', 'heading' => data_get($pt, 'title', 'Keranjang'), 'lead' => data_get($pt, 'lead')])
<section class="section pt-4">
    <div class="container">
        @if($errors->has('cart'))<div class="flash is-error" role="alert">{{ $errors->first('cart') }}</div>@endif
        @if($lines->isEmpty())
            <div class="text-center py-5">
                <h2 class="h4">{{ data_get($pt, 'emptyTitle') }}</h2>
                <p class="text-muted-x">{{ data_get($pt, 'emptyText') }}</p>
                <a class="btn btn-brand" href="{{ route('services.index') }}">{{ data_get($pt, 'emptyButton', 'Lihat Layanan') }}</a>
            </div>
        @else
            <div class="row g-4">
                <div class="col-lg-8">
                    <table class="cart-table">
                        <thead><tr><th>Layanan</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th><th><span class="visually-hidden">Hapus</span></th></tr></thead>
                        <tbody>
                        @foreach($lines as $l)
                            <tr>
                                <td>
                                    <div class="cart-item">
                                        <img src="{{ img($l->service->image) }}" alt="" width="72" height="54">
                                        <div><a href="{{ route('services.show', $l->service) }}"><strong>{{ $l->service->name }}</strong></a>
                                            @if($l->options)<p class="cart-opts">{{ collect($l->options)->map(fn ($v, $k) => "$k: $v")->implode(' • ') }}</p>@endif</div>
                                    </div>
                                </td>
                                <td>{{ rupiah($l->unit_price) }}<br><small class="text-muted-x">/ {{ $l->service->unit }}</small></td>
                                <td>
                                    <form class="qty-form" method="post" action="{{ route('cart.update', $l->key) }}">@csrf @method('PATCH')
                                        <input class="form-control form-control-sm" type="number" name="qty" min="0" max="{{ \App\Support\Cart::MAX_QTY }}" value="{{ $l->qty }}" aria-label="Jumlah {{ $l->service->name }}">
                                        <button class="btn btn-outline-brand btn-sm" type="submit">Ubah</button>
                                    </form>
                                </td>
                                <td><strong>{{ rupiah($l->subtotal) }}</strong></td>
                                <td><form method="post" action="{{ route('cart.remove', $l->key) }}">@csrf @method('DELETE')<button class="btn btn-sm" type="submit" aria-label="Hapus {{ $l->service->name }}"><i data-lucide="x" class="i"></i></button></form></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="col-lg-4">
                    <form class="summary-card" method="post" action="{{ route('checkout') }}">
                        @csrf
                        <h2 class="h5 mb-3">Data pemesan</h2>
                        <div class="mb-3"><label class="form-label" for="customer_name">Nama</label><input class="form-control" id="customer_name" name="customer_name" value="{{ old('customer_name') }}" required>@error('customer_name')<div class="field-error">{{ $message }}</div>@enderror</div>
                        <div class="mb-3"><label class="form-label" for="customer_phone">Nomor WhatsApp</label><input class="form-control" id="customer_phone" name="customer_phone" inputmode="tel" value="{{ old('customer_phone') }}" placeholder="0812xxxxxxx" required>@error('customer_phone')<div class="field-error">{{ $message }}</div>@enderror</div>
                        <div class="mb-3"><label class="form-label" for="note">Catatan (opsional)</label><textarea class="form-control" id="note" name="note" rows="3">{{ old('note') }}</textarea></div>
                        <div class="summary-row total"><span>Estimasi total</span><span>{{ rupiah($total) }}</span></div>
                        <p class="form-note">Harga final dikonfirmasi admin lewat WhatsApp.</p>
                        <button class="btn btn-wa btn-lg w-100" type="submit"><i data-lucide="message-circle" class="i"></i> Checkout via WhatsApp</button>
                        <p class="form-note mt-2 mb-0">{{ data_get($pt, 'successText') }}</p>
                    </form>
                </div>
            </div>
        @endif
    </div>
</section>
@endsection
