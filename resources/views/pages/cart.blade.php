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
            <div class="row g-4 cart-checkout-grid">
                <div class="col-lg-8">
                    <table class="cart-table">
                        <thead><tr><th>Layanan</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th><th><span class="visually-hidden">Hapus</span></th></tr></thead>
                        <tbody>
                        @foreach($lines as $l)
                            <tr>
                                <td data-label="Layanan">
                                    <div class="cart-item">
                                        <img src="{{ img($l->service->image) }}" alt="{{ $l->service->name }}" width="72" height="54">
                                        <div class="cart-item-info"><a href="{{ route('services.show', $l->service) }}"><strong>{{ $l->service->name }}</strong></a>
                                            @if($l->options)<p class="cart-opts">{{ collect($l->options)->map(fn ($v, $k) => "$k: $v")->implode(' • ') }}</p>@endif</div>
                                            <span class="cart-item-price">{{ rupiah($l->unit_price) }} <small>/ {{ $l->service->unit }}</small></span>
                                    </div>
                                </td>
                                <td data-label="Harga">{{ rupiah($l->unit_price) }}<br><small class="text-muted-x">/ {{ $l->service->unit }}</small></td>
                                <td data-label="Jumlah">
                                    <form class="qty-form" method="post" action="{{ route('cart.update', $l->key) }}">@csrf @method('PATCH')
                                        <button class="cart-qty-step" type="button" data-cart-qty-step="-1" aria-label="Kurangi jumlah {{ $l->service->name }}">−</button>
                                        <input class="form-control form-control-sm" type="number" name="qty" min="0" max="{{ \App\Support\Cart::MAX_QTY }}" value="{{ $l->qty }}" aria-label="Jumlah {{ $l->service->name }}">
                                        <button class="cart-qty-step" type="button" data-cart-qty-step="1" aria-label="Tambah jumlah {{ $l->service->name }}">+</button>
                                        <button class="btn btn-outline-brand btn-sm" type="submit">Ubah</button>
                                    </form>
                                </td>
                                <td data-label="Subtotal"><strong>{{ rupiah($l->subtotal) }}</strong></td>
                                <td data-label=" "><form method="post" action="{{ route('cart.remove', $l->key) }}">@csrf @method('DELETE')<button class="btn btn-sm" type="submit" aria-label="Hapus {{ $l->service->name }}"><i data-lucide="x" class="i"></i></button></form></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="col-lg-4">
                    <form class="summary-card checkout-card" method="post" action="{{ route('checkout') }}" id="checkout-form" enctype="multipart/form-data"
                          data-subtotal="{{ $total }}" data-quotes-url="{{ route('shipping.quotes') }}"
                          data-old-courier="{{ old('courier') }}" data-old-region="{{ old('region') }}">
                        @csrf
                        <h2 class="h5 mb-3">Data pemesan</h2>
                        <div class="mb-3"><label class="form-label" for="customer_name">Nama</label><input class="form-control" id="customer_name" name="customer_name" value="{{ old('customer_name') }}" required>@error('customer_name')<div class="field-error">{{ $message }}</div>@enderror</div>
                        <div class="mb-3"><label class="form-label" for="customer_phone">Nomor WhatsApp</label><input class="form-control" id="customer_phone" name="customer_phone" inputmode="tel" value="{{ old('customer_phone') }}" placeholder="0812xxxxxxx" required>@error('customer_phone')<div class="field-error">{{ $message }}</div>@enderror</div>
                        <div class="mb-3"><label class="form-label" for="customer_email">Email (opsional)</label><input class="form-control" id="customer_email" name="customer_email" type="email" value="{{ old('customer_email') }}" placeholder="nama@email.com">@error('customer_email')<div class="field-error">{{ $message }}</div>@enderror</div>

                        @php $delivery = old('delivery', $pickup ? 'pickup' : 'ship'); @endphp
                        <fieldset class="mb-3">
                            <legend class="form-label">Pengambilan</legend>
                            @if($pickup)
                                <div class="form-check"><input class="form-check-input" type="radio" name="delivery" id="d-pickup" value="pickup" @checked($delivery === 'pickup')><label class="form-check-label" for="d-pickup">{{ setting('shipping.pickup.label', 'Ambil di toko') }} <small class="text-muted-x">— gratis</small></label></div>
                            @endif
                            <div class="form-check"><input class="form-check-input" type="radio" name="delivery" id="d-ship" value="ship" @checked($delivery === 'ship')><label class="form-check-label" for="d-ship">Kirim ke alamat</label></div>
                            @if($pickup)<p class="form-note mt-1 mb-0" id="pickup-note">{{ setting('shipping.pickup.note') }}</p>@endif
                            @error('delivery')<div class="field-error">{{ $message }}</div>@enderror
                        </fieldset>

                        <div id="ship-fields" @if($delivery !== 'ship') hidden @endif>
                            <div class="mb-3"><label class="form-label" for="region">Kota tujuan</label>
                                <select class="form-select" id="region" name="region">
                                    <option value="">— Pilih kota —</option>
                                    @foreach($regions as $province => $items)
                                        <optgroup label="{{ $province }}">@foreach($items as $r)<option value="{{ $r->slug }}" @selected(old('region') === $r->slug)>{{ $r->city }}</option>@endforeach</optgroup>
                                    @endforeach
                                </select>@error('region')<div class="field-error">{{ $message }}</div>@enderror</div>
                            <div class="mb-3"><label class="form-label" for="address">Alamat lengkap</label><textarea class="form-control" id="address" name="address" rows="3" placeholder="Jalan, nomor, RT/RW, kelurahan, kecamatan">{{ old('address') }}</textarea>@error('address')<div class="field-error">{{ $message }}</div>@enderror</div>
                            <div class="mb-3"><label class="form-label" for="postal">Kode pos (opsional)</label><input class="form-control" id="postal" name="postal" inputmode="numeric" maxlength="5" value="{{ old('postal') }}">@error('postal')<div class="field-error">{{ $message }}</div>@enderror</div>
                            <fieldset class="mb-3">
                                <legend class="form-label">Layanan pengiriman</legend>
                                <p class="form-note mt-0" id="weight-note">Berat total ±{{ rtrim(rtrim(number_format($grams / 1000, 2, ',', '.'), '0'), ',') }} kg. Pilih kota untuk melihat ongkir.</p>
                                <div id="courier-list" aria-live="polite"></div>
                                @error('courier')<div class="field-error">{{ $message }}</div>@enderror
                                @if($allCouriers)
                                    <noscript>
                                        <style>#ship-fields { display: block !important; }</style>
                                        <label class="form-label mt-2" for="courier-fallback">Layanan pengiriman</label>
                                        <select class="form-select" id="courier-fallback" name="courier">
                                            <option value="">— Pilih kurir —</option>
                                            @foreach($allCouriers as $c)
                                                <option value="{{ $c['id'] }}">{{ $c['label'] }}{{ $c['eta'] ? ' · '.$c['eta'] : '' }}</option>
                                            @endforeach
                                        </select>
                                        <p class="form-note">JavaScript nonaktif: ongkir dihitung otomatis setelah pesanan dibuat.</p>
                                    </noscript>
                                @endif
                            </fieldset>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="artwork_files">File desain (opsional)</label>
                            <input class="form-control" id="artwork_files" name="artwork_files[]" type="file" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.ai,.cdr,.psd,.zip">
                            <small class="form-note">Maks. 5 file, 5 MB per file (total 20 MB): PDF, JPG, PNG, WEBP, AI, CDR, PSD, ZIP.</small>
                            @error('artwork_files')<div class="field-error">{{ $message }}</div>@enderror
                            @error('artwork_files.*')<div class="field-error">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3"><label class="form-label" for="artwork_note">Catatan file desain (opsional)</label><input class="form-control" id="artwork_note" name="artwork_note" maxlength="500" value="{{ old('artwork_note') }}" placeholder="Contoh: warna biru pakai Pantone 286 C"></div>

                        <fieldset class="mb-3">
                            <legend class="form-label">Metode pembayaran</legend>
                            @foreach(\App\Models\Order::PAYMENT_METHODS as $value => $label)
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" id="pay-{{ $value }}" value="{{ $value }}" @checked(old('payment_method', 'transfer') === $value)>
                                    <label class="form-check-label" for="pay-{{ $value }}">{{ $label }}
                                        @if($value === 'cash')<small class="text-muted-x">— khusus ambil di toko</small>@endif
                                    </label>
                                </div>
                            @endforeach
                            @error('payment_method')<div class="field-error">{{ $message }}</div>@enderror
                        </fieldset>

                        <div class="mb-3"><label class="form-label" for="note">Catatan (opsional)</label><textarea class="form-control" id="note" name="note" rows="2">{{ old('note') }}</textarea></div>
                        <div class="summary-row"><span>Subtotal</span><span>{{ rupiah($total) }}</span></div>
                        <div class="summary-row"><span>Ongkir</span><span id="sum-ship">Gratis</span></div>
                        <div class="summary-row total"><span>Estimasi total</span><span id="sum-total">{{ rupiah($total) }}</span></div>
                        <p class="form-note">Harga masih estimasi. Admin mengonfirmasi harga final setelah memeriksa pesanan Anda; pembayaran dibuka setelahnya.</p>
                        <button class="btn btn-wa btn-lg w-100" type="submit"><i data-lucide="message-circle" class="i"></i> Checkout via WhatsApp</button>
                        <p class="form-note mt-2 mb-0">{{ data_get($pt, 'successText') }}</p>
                    </form>
                </div>
            </div>
        @endif
    </div>
</section>
@push('scripts')
<script>
(function () {
  var f = document.getElementById('checkout-form'); if (!f) return;
  var $ = function (s) { return f.querySelector(s); };
  var subtotal = +f.dataset.subtotal, shipBox = $('#ship-fields'), list = $('#courier-list');
  var rp = function (n) { return 'Rp ' + Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.'); };
  var cost = 0, wantCourier = f.dataset.oldCourier || '';

  function totals() {
    var ship = f.querySelector('input[name=delivery]:checked');
    var isShip = ship && ship.value === 'ship';
    $('#sum-ship').textContent = isShip ? (cost ? rp(cost) : 'Pilih layanan') : 'Gratis';
    $('#sum-total').textContent = rp(subtotal + (isShip ? cost : 0));
  }
  function mode() {
    var isShip = f.querySelector('input[name=delivery]:checked').value === 'ship';
    shipBox.hidden = !isShip; if (!isShip) cost = 0;
    var pn = $('#pickup-note'); if (pn) pn.hidden = isShip;
    totals();
  }
  function render(data) {
    var note = $('#weight-note');
    note.textContent = 'Berat total ±' + data.weight_kg.toString().replace('.', ',') + ' kg (ditagih ' + data.bill_kg + ' kg)' + (data.region ? ' ke ' + data.region + '.' : '.');
    list.innerHTML = '';
    if (!data.quotes.length) { cost = 0; list.innerHTML = '<p class="form-note">' + (data.region ? 'Belum ada layanan pengiriman ke kota ini. Pilih kota lain atau ambil di toko.' : '') + '</p>'; totals(); return; }
    var chosen = data.quotes.some(function (q) { return q.id === wantCourier; }) ? wantCourier : data.quotes[0].id;
    data.quotes.forEach(function (q) {
      var l = document.createElement('label'); l.className = 'form-check d-block mb-2';
      l.innerHTML = '<input class="form-check-input" type="radio" name="courier"> <span class="form-check-label"><strong></strong> <small class="text-muted-x"></small></span>';
      var i = l.querySelector('input'); i.value = q.id; i.dataset.cost = q.cost; i.checked = q.id === chosen;
      l.querySelector('strong').textContent = q.label + ' — ' + rp(q.cost);
      l.querySelector('small').textContent = (q.note ? q.note + ' • ' : '') + 'est. ' + q.eta;
      list.appendChild(l);
    });
    pick();
  }
  function pick() { var c = list.querySelector('input:checked'); cost = c ? +c.dataset.cost : 0; wantCourier = c ? c.value : ''; totals(); }
  function load() {
    var r = $('#region').value; if (!r) { list.innerHTML = ''; cost = 0; totals(); return; }
    fetch(f.dataset.quotesUrl + '?region=' + encodeURIComponent(r), { headers: { Accept: 'application/json' } })
      .then(function (x) { return x.json(); }).then(render).catch(function () { list.innerHTML = '<p class="field-error">Gagal memuat ongkir. Coba lagi.</p>'; });
  }
  f.addEventListener('change', function (e) {
    if (e.target.name === 'delivery') mode();
    else if (e.target.id === 'region') { wantCourier = ''; load(); }
    else if (e.target.name === 'courier') pick();
  });
  mode(); if ($('#region').value) load();
})();
</script>
@endpush
@endsection
