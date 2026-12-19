@extends('layouts.app')

@section('content')
@php
    $pt = setting('pageText.cart', []);
    // Barang terpilih: dari isian sebelumnya (validasi gagal) atau semua barang.
    $selectedKeys = old('items', $lines->pluck('key')->all());
    // Bila checkout gagal divalidasi, buka langkah yang berisi kesalahan (pembayaran = 3, lainnya = 2).
    $errorKeys = array_keys($errors->getMessages());
    $artworkError = collect($errorKeys)->contains(fn ($k) => str_starts_with($k, 'artwork'));
    $startStep = ! $errors->any() || $errors->has('cart') || $artworkError ? 1
        : (array_diff($errorKeys, ['payment_method', 'note']) ? 2 : 3);
    $artworkLabels = ['optional' => 'File desain opsional', 'required' => 'File desain wajib'];
@endphp
@include('partials.page-head', ['current' => 'Keranjang', 'heading' => data_get($pt, 'title', 'Keranjang'), 'lead' => data_get($pt, 'lead')])
<section class="section pt-4">
    <div class="container">
        @if($errors->has('cart'))<div class="flash is-error" role="alert">{{ $errors->first('cart') }}</div>@endif
        @if($created = session('order_created'))
            {{-- Muncul sekali setelah checkout: tab dimuat ulang agar form lama tidak bisa dikirim lagi. --}}
            <div class="order-created" role="status">
                <span class="order-created-ico" aria-hidden="true"><i data-lucide="check" class="i"></i></span>
                <div class="order-created-body">
                    <strong>Pesanan {{ $created['code'] }} berhasil dibuat</strong>
                    <p>Chat WhatsApp dibuka di tab baru. Simpan kode pesanan ini untuk melacak pesanan Anda.</p>
                </div>
                <div class="order-created-actions">
                    <a class="btn btn-wa" href="{{ $created['whatsapp_url'] }}" target="_blank" rel="noopener"><i data-lucide="message-circle" class="i"></i> Buka WhatsApp lagi</a>
                    <a class="btn btn-outline-brand" href="{{ $created['status_url'] }}"><i data-lucide="search" class="i"></i> Lihat status pesanan</a>
                </div>
            </div>
        @endif
        @if($lines->isEmpty())
            <div class="text-center py-5">
                <h2 class="h4">{{ data_get($pt, 'emptyTitle') }}</h2>
                <p class="text-muted-x">{{ data_get($pt, 'emptyText') }}</p>
                <a class="btn btn-brand" href="{{ route('services.index') }}">{{ data_get($pt, 'emptyButton', 'Lihat Layanan') }}</a>
            </div>
        @else
            <div class="cart-flow" data-cart-flow data-start-step="{{ $startStep }}">
                <ol class="checkout-steps" aria-label="Langkah checkout">
                    @foreach([1 => ['Pilih barang', 'Barang & file desain'], 2 => ['Data pemesan', 'Kontak & pengambilan'], 3 => ['Pembayaran', 'Metode & kirim pesanan']] as $n => [$stepTitle, $stepNote])
                        <li class="checkout-step" data-step-indicator="{{ $n }}">
                            <button type="button" class="checkout-step-btn" data-step-jump="{{ $n }}" @if($n > 1) disabled @endif>
                                <span class="checkout-step-dot" aria-hidden="true"><span class="checkout-step-num">{{ $n }}</span><i data-lucide="check" class="i"></i></span>
                                <span class="checkout-step-text"><strong>{{ $stepTitle }}</strong><small>{{ $stepNote }}</small></span>
                            </button>
                        </li>
                    @endforeach
                </ol>

                {{-- Langkah 1: pilih barang dan atur jumlah --}}
                <div class="row g-4 cart-checkout-grid" data-step="1">
                    <div class="col-lg-8">
                        {{-- Ketentuan file desain di atas daftar barang agar langsung terbaca sebelum mengunggah. --}}
                        @if($lines->contains(fn ($l) => isset($artworkLabels[$l->service->artworkMode()])))
                            <div class="cart-info is-files" role="note">
                                <i data-lucide="info" class="i"></i>
                                <div>
                                    <strong>Ketentuan file desain</strong>
                                    <div class="cart-info-formats">@foreach(['PDF', 'JPG', 'PNG', 'WEBP', 'AI', 'CDR', 'PSD', 'ZIP'] as $format)<span>{{ $format }}</span>@endforeach</div>
                                    <p>Maks. 5 file per layanan, 5 MB per file, total 20 MB.</p>
                                </div>
                            </div>
                        @endif
                        <div class="cart-select-all">
                            <label class="cart-check"><input type="checkbox" data-cart-select-all checked> <span>Pilih semua (<span data-cart-line-count>{{ $lines->count() }}</span> barang)</span></label>
                        </div>
                        <table class="cart-table">
                            <thead><tr><th class="cart-col-check"><span class="visually-hidden">Pilih</span></th><th>Layanan</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th><th><span class="visually-hidden">Hapus</span></th></tr></thead>
                            <tbody>
                            @foreach($lines as $l)
                                <tr data-cart-line="{{ $l->key }}" data-subtotal="{{ $l->subtotal }}" data-qty="{{ $l->qty }}" data-name="{{ $l->service->name }}">
                                    <td class="cart-col-check" data-label="Pilih">
                                        <label class="cart-check">
                                            <input type="checkbox" name="items[]" value="{{ $l->key }}" form="checkout-form" data-cart-select
                                                   @checked(in_array($l->key, $selectedKeys, true)) aria-label="Pilih {{ $l->service->name }}">
                                        </label>
                                    </td>
                                    <td data-label="Layanan">
                                        <div class="cart-item">
                                            <img src="{{ img($l->service->image) }}" alt="{{ $l->service->name }}" width="72" height="54">
                                            <div class="cart-item-info"><a href="{{ route('services.show', $l->service) }}"><strong>{{ $l->service->name }}</strong></a>
                                                @if($l->options)<p class="cart-opts">{{ collect($l->options)->map(fn ($v, $k) => "$k: $v")->implode(' • ') }}</p>@endif
                                            </div>
                                            <span class="cart-item-price">{{ rupiah($l->unit_price) }} <small>/ {{ $l->service->unit }}</small></span>
                                        </div>
                                    </td>
                                    <td data-label="Harga">{{ rupiah($l->unit_price) }}<br><small class="text-muted-x">/ {{ $l->service->unit }}</small></td>
                                    <td data-label="Jumlah">
                                        <form class="qty-form" method="post" action="{{ route('cart.update', $l->key) }}" data-qty-ajax>@csrf @method('PATCH')
                                            <div class="qty-group">
                                                <button class="qty-btn" type="button" data-cart-qty-step="-1" aria-label="Kurangi jumlah {{ $l->service->name }}"><i data-lucide="minus" class="i"></i></button>
                                                <input class="qty-input" type="number" name="qty" min="1" max="{{ \App\Support\Cart::MAX_QTY }}" value="{{ $l->qty }}" inputmode="numeric" aria-label="Jumlah {{ $l->service->name }}">
                                                <button class="qty-btn" type="button" data-cart-qty-step="1" aria-label="Tambah jumlah {{ $l->service->name }}"><i data-lucide="plus" class="i"></i></button>
                                            </div>
                                            <noscript><button class="btn btn-outline-brand btn-sm" type="submit">Ubah</button></noscript>
                                        </form>
                                    </td>
                                    <td data-label="Subtotal"><strong data-line-subtotal>{{ rupiah($l->subtotal) }}</strong></td>
                                    <td data-label=" "><form method="post" action="{{ route('cart.remove', $l->key) }}">@csrf @method('DELETE')<button class="btn btn-sm cart-remove" type="submit" aria-label="Hapus {{ $l->service->name }}"><i data-lucide="trash-2" class="i"></i></button></form></td>
                                </tr>
                                @isset($artworkLabels[$l->service->artworkMode()])
                                    <tr class="cart-artwork-tr" data-artwork-row="{{ $l->key }}">
                                        <td class="cart-col-check" aria-hidden="true"></td>
                                        <td colspan="5" data-label="File desain">
                                            @php $required = $l->service->artworkMode() === 'required'; @endphp
                                            {{-- File desain per barang; terhubung ke form checkout lewat atribut form. --}}
                                            <div class="cart-artwork" data-artwork-for="{{ $l->key }}" data-artwork-required="{{ $required ? '1' : '0' }}">
                                                <div class="cart-artwork-row">
                                                    <label class="cart-artwork-btn" for="artwork-{{ $l->key }}"><i data-lucide="upload" class="i"></i><span>{{ $required ? 'Unggah file desain' : 'Unggah file desain (opsional)' }}</span></label>
                                                    <input class="cart-artwork-input" type="file" multiple id="artwork-{{ $l->key }}" name="artwork[{{ $l->key }}][]" form="checkout-form"
                                                           accept=".pdf,.jpg,.jpeg,.png,.webp,.ai,.cdr,.psd,.zip" aria-label="File desain {{ $l->service->name }}">
                                                    @if($required)<span class="cart-artwork-tag is-required">Wajib</span>@endif
                                                </div>
                                                <ul class="cart-artwork-files" data-artwork-files hidden></ul>
                                                <input class="form-control form-control-sm cart-artwork-note" name="artwork_note[{{ $l->key }}]" form="checkout-form" maxlength="500"
                                                       value="{{ old('artwork_note.'.$l->key) }}" placeholder="Catatan file (opsional), mis. Pantone 286 C" aria-label="Catatan file desain {{ $l->service->name }}">
                                                <p class="field-error mb-0" data-artwork-error @unless($errors->has('artwork.'.$l->key) || $errors->has('artwork.'.$l->key.'.*')) hidden @endunless>{{ $errors->first('artwork.'.$l->key) ?: $errors->first('artwork.'.$l->key.'.*') }}</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endisset
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="col-lg-4">
                        <div class="summary-card cart-summary">
                            <h2 class="h5 mb-3">Ringkasan belanja</h2>
                            <div class="summary-row"><span>Barang dipilih</span><span data-sum-count>{{ $lines->count() }} barang</span></div>
                            <div class="summary-row total"><span>Subtotal</span><span data-sum-subtotal>{{ rupiah($total) }}</span></div>
                            <p class="form-note">Harga masih estimasi. Ongkir dihitung di langkah berikutnya.</p>
                            <button class="btn btn-brand btn-lg w-100" type="button" data-step-go="2">Lanjut isi data pemesan <i data-lucide="arrow-right" class="i"></i></button>
                            <p class="field-error mb-0 mt-2" data-select-error hidden>Pilih minimal satu barang.</p>
                            <p class="field-error mb-0 mt-2" data-artwork-summary-error hidden></p>
                            @error('artwork')<p class="field-error mb-0 mt-2">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>

                @php
                    // Ringkasan pesanan (dipakai di langkah 2 dan 3; diisi JavaScript dari barang terpilih).
                    $summary = '<h2 class="h5 mb-3">Pesanan Anda</h2><ul class="checkout-items" data-sum-items></ul>'
                        .'<div class="summary-row"><span>Subtotal</span><span data-sum-subtotal>'.e(rupiah($total)).'</span></div>'
                        .'<div class="summary-row"><span>Ongkir</span><span data-sum-ship>Gratis</span></div>'
                        .'<div class="summary-row total"><span>Estimasi total</span><span data-sum-total>'.e(rupiah($total)).'</span></div>';
                @endphp
                <form class="checkout-form" method="post" action="{{ route('checkout') }}" id="checkout-form" enctype="multipart/form-data" data-cart-url="{{ route('cart.index') }}"
                      data-quotes-url="{{ route('shipping.quotes') }}" data-old-courier="{{ old('courier') }}">
                    @csrf
                {{-- Langkah 2: data pemesan, pengambilan, dan file desain --}}
                <div class="row g-4 cart-checkout-grid" data-step="2" hidden>
                    <div class="col-lg-8">
                        <div class="summary-card checkout-card">
                            <h2 class="h5 mb-3">Data pemesan</h2>
                            <div class="row g-3">
                                <div class="col-md-6"><label class="form-label" for="customer_name">Nama</label><input class="form-control" id="customer_name" name="customer_name" value="{{ old('customer_name') }}" autocomplete="name" required>@error('customer_name')<div class="field-error">{{ $message }}</div>@enderror</div>
                                <div class="col-md-6"><label class="form-label" for="customer_phone">Nomor WhatsApp</label><input class="form-control" id="customer_phone" name="customer_phone" inputmode="tel" autocomplete="tel" value="{{ old('customer_phone') }}" placeholder="0812xxxxxxx" required>@error('customer_phone')<div class="field-error">{{ $message }}</div>@enderror</div>
                                <div class="col-12"><label class="form-label" for="customer_email">Email (opsional)</label><input class="form-control" id="customer_email" name="customer_email" type="email" autocomplete="email" value="{{ old('customer_email') }}" placeholder="nama@email.com">@error('customer_email')<div class="field-error">{{ $message }}</div>@enderror</div>
                            </div>
                        </div>

                        <div class="summary-card checkout-card mt-3">
                            @php $delivery = old('delivery', $pickup ? 'pickup' : 'ship'); @endphp
                            <fieldset>
                                <legend class="h5 mb-3">Pengambilan</legend>
                                @if($pickup)
                                    <div class="form-check"><input class="form-check-input" type="radio" name="delivery" id="d-pickup" value="pickup" @checked($delivery === 'pickup')><label class="form-check-label" for="d-pickup">{{ setting('shipping.pickup.label', 'Ambil di toko') }} <small class="text-muted-x">— gratis</small></label></div>
                                @endif
                                <div class="form-check"><input class="form-check-input" type="radio" name="delivery" id="d-ship" value="ship" @checked($delivery === 'ship')><label class="form-check-label" for="d-ship">Kirim ke alamat</label></div>
                                @if($pickup)<p class="form-note mt-1 mb-0" id="pickup-note">{{ setting('shipping.pickup.note') }}</p>@endif
                                @error('delivery')<div class="field-error">{{ $message }}</div>@enderror
                            </fieldset>

                            <div id="ship-fields" class="mt-3" @if($delivery !== 'ship') hidden @endif>
                                <div class="mb-3"><label class="form-label" for="region">Kota tujuan</label>
                                    <select class="form-select" id="region" name="region">
                                        <option value="">— Pilih kota —</option>
                                        @foreach($regions as $province => $items)
                                            <optgroup label="{{ $province }}">@foreach($items as $r)<option value="{{ $r->slug }}" @selected(old('region') === $r->slug)>{{ $r->city }}</option>@endforeach</optgroup>
                                        @endforeach
                                    </select>@error('region')<div class="field-error">{{ $message }}</div>@enderror</div>
                                <div class="mb-3"><label class="form-label" for="address">Alamat lengkap</label><textarea class="form-control" id="address" name="address" rows="3" placeholder="Jalan, nomor, RT/RW, kelurahan, kecamatan">{{ old('address') }}</textarea>@error('address')<div class="field-error">{{ $message }}</div>@enderror</div>
                                <div class="mb-3"><label class="form-label" for="postal">Kode pos (opsional)</label><input class="form-control" id="postal" name="postal" inputmode="numeric" maxlength="5" value="{{ old('postal') }}">@error('postal')<div class="field-error">{{ $message }}</div>@enderror</div>
                                <fieldset class="mb-0">
                                    <legend class="form-label">Layanan pengiriman</legend>
                                    <p class="form-note mt-0" id="weight-note">Pilih kota untuk melihat ongkir.</p>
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
                        </div>


                    </div>

                    <div class="col-lg-4">
                        <div class="summary-card checkout-card checkout-summary">
                            {!! $summary !!}
                            <button class="btn btn-brand btn-lg w-100" type="button" data-step-go="3">Lanjut ke pembayaran <i data-lucide="arrow-right" class="i"></i></button>
                            <button class="btn btn-outline-brand w-100 mt-2" type="button" data-step-go="1"><i data-lucide="arrow-left" class="i"></i> Kembali ke keranjang</button>
                        </div>
                    </div>
                </div>

                {{-- Langkah 3: metode pembayaran, catatan, dan kirim pesanan --}}
                <div class="row g-4 cart-checkout-grid" data-step="3" hidden>
                    <div class="col-lg-8">
                        <div class="summary-card checkout-card checkout-recap">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <h2 class="h5 mb-2">Data pemesan</h2>
                                <button class="btn btn-link btn-sm p-0" type="button" data-step-go="2">Ubah</button>
                            </div>
                            <dl class="checkout-recap-list" data-recap></dl>
                        </div>
                        <div class="summary-card checkout-card mt-3">
                            <fieldset class="mb-3">
                                <legend class="h5 mb-3">Metode pembayaran</legend>
                                @foreach(\App\Models\Order::PAYMENT_METHODS as $value => $label)
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="payment_method" id="pay-{{ $value }}" value="{{ $value }}" @checked(old('payment_method', 'transfer') === $value)>
                                        <label class="form-check-label" for="pay-{{ $value }}">{{ $label }}
                                            @if($value === 'cash')<small class="text-muted-x" data-cash-note>— hanya untuk ambil di toko</small>@endif
                                        </label>
                                    </div>
                                @endforeach
                                @error('payment_method')<div class="field-error">{{ $message }}</div>@enderror
                            </fieldset>
                            <label class="form-label" for="note">Catatan (opsional)</label><textarea class="form-control" id="note" name="note" rows="2">{{ old('note') }}</textarea>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="summary-card checkout-card checkout-summary">
                            {!! $summary !!}
                            <div class="summary-row"><span>Pembayaran</span><span data-sum-payment>—</span></div>
                            <div class="cart-info is-warning" role="note">
                                <i data-lucide="alert-triangle" class="i"></i>
                                <div>
                                    <strong>Harga masih estimasi</strong>
                                    <p>Admin mengonfirmasi harga final setelah memeriksa pesanan Anda; pembayaran dibuka setelahnya.</p>
                                </div>
                            </div>
                            <button class="btn btn-wa btn-lg w-100" type="submit"><i data-lucide="message-circle" class="i"></i> Checkout via WhatsApp</button>
                            <button class="btn btn-outline-brand w-100 mt-2" type="button" data-step-go="2"><i data-lucide="arrow-left" class="i"></i> Kembali ke data pemesan</button>
                            <p class="form-note mt-2 mb-0">{{ data_get($pt, 'successText') }}</p>
                        </div>
                    </div>
                </div>
                </form>
                {{-- Proses checkout: memproses pesanan, lalu notifikasi berhasil sebelum membuka WhatsApp. --}}
                <dialog class="checkout-dialog" data-checkout-dialog aria-live="polite">
                    <div class="checkout-dialog-state" data-checkout-state="loading">
                        <span class="checkout-spinner" aria-hidden="true"></span>
                        <h2 class="h5">Memproses pesanan…</h2>
                        <p>Mohon tunggu, jangan tutup atau muat ulang halaman ini.</p>
                    </div>
                    <div class="checkout-dialog-state" data-checkout-state="success" hidden>
                        <span class="checkout-success-ico" aria-hidden="true"><i data-lucide="check" class="i"></i></span>
                        <h2 class="h5">Pesanan berhasil dibuat</h2>
                        <p>Kode pesanan Anda:</p>
                        <p class="checkout-order-code" data-checkout-code></p>
                        <p class="form-note">Simpan kode ini untuk melacak pesanan.</p>
                        <p class="checkout-redirect" data-checkout-redirect>Membuka WhatsApp di tab baru dalam <strong data-checkout-countdown>3</strong> detik…</p>
                        <p class="checkout-redirect is-blocked" data-checkout-blocked hidden>Browser menahan tab baru. Klik tombol di bawah untuk membuka WhatsApp.</p>
                        <a class="btn btn-wa btn-lg w-100" href="#" target="_blank" rel="noopener" data-checkout-wa><i data-lucide="message-circle" class="i"></i> Lanjut ke WhatsApp sekarang</a>
                        <a class="btn btn-outline-brand w-100 mt-2" href="#" data-checkout-status><i data-lucide="search" class="i"></i> Lihat status pesanan</a>
                    </div>
                </dialog>
                <dialog class="file-preview" data-file-preview aria-labelledby="file-preview-name">
                    <div class="file-preview-head">
                        <strong id="file-preview-name" data-file-preview-name></strong>
                        <button type="button" class="file-preview-close" data-file-preview-close aria-label="Tutup pratinjau"><i data-lucide="x" class="i"></i></button>
                    </div>
                    <div class="file-preview-body" data-file-preview-body></div>
                </dialog>
                <noscript><style>[data-step="2"], [data-step="3"] { display: flex !important; } .checkout-steps, [data-step-go] { display: none !important; }</style></noscript>
            </div>
        @endif
    </div>
</section>
@push('scripts')
<script>
(function () {
  var flow = document.querySelector('[data-cart-flow]'); if (!flow) return;
  var form = document.getElementById('checkout-form');
  var $ = function (s, r) { return (r || flow).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || flow).querySelectorAll(s)); };
  var rp = function (n) { return 'Rp ' + Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.'); };
  var STORE = 'cart-unselected';
  var cost = 0, wantCourier = form.dataset.oldCourier || '', quoteTimer = null, current = 1;

  /* ---------- Pilihan barang ---------- */
  function rows() { return $$('[data-cart-line]'); }
  function boxOf(row) { return $('[data-cart-select]', row); }
  function selectedRows() { return rows().filter(function (r) { return boxOf(r).checked; }); }
  function subtotal() { return selectedRows().reduce(function (sum, r) { return sum + (+r.dataset.subtotal); }, 0); }

  // Ingat barang yang tidak dicentang selama sesi browser (mis. setelah menghapus barang lain).
  try {
    if (!{{ old('items') ? 'true' : 'false' }}) {
      var unselected = JSON.parse(sessionStorage.getItem(STORE) || '[]');
      rows().forEach(function (r) { if (unselected.indexOf(r.dataset.cartLine) !== -1) boxOf(r).checked = false; });
    }
  } catch (e) { /* abaikan */ }

  function syncSelection() {
    var chosen = selectedRows(), all = rows();
    $('[data-cart-select-all]').checked = chosen.length === all.length && all.length > 0;
    $('[data-cart-select-all]').indeterminate = chosen.length > 0 && chosen.length < all.length;
    $('[data-cart-line-count]').textContent = all.length;
    $('[data-sum-count]').textContent = chosen.length + ' barang';
    $$('[data-sum-subtotal]').forEach(function (el) { el.textContent = rp(subtotal()); });
    all.forEach(function (r) { r.classList.toggle('is-unselected', !boxOf(r).checked); });
    $('[data-select-error]').hidden = chosen.length > 0;
    $('[data-step-go="2"]').disabled = chosen.length === 0;
    try { sessionStorage.setItem(STORE, JSON.stringify(all.filter(function (r) { return !boxOf(r).checked; }).map(function (r) { return r.dataset.cartLine; }))); } catch (e) { /* abaikan */ }

    // Ringkasan langkah 2 dan kolom file desain hanya untuk barang terpilih.
    $$('[data-sum-items]').forEach(function (list) {
      list.innerHTML = '';
      chosen.forEach(function (r) {
        var li = document.createElement('li');
        var name = document.createElement('span'); name.textContent = r.dataset.name + ' × ' + r.dataset.qty;
        var price = document.createElement('span'); price.textContent = rp(+r.dataset.subtotal);
        li.append(name, price); list.appendChild(li);
      });
    });
    var keys = chosen.map(function (r) { return r.dataset.cartLine; });
    $$('[data-artwork-for]').forEach(function (block) {
      var on = keys.indexOf(block.dataset.artworkFor) !== -1;
      block.hidden = !on;
      var artworkRow = block.closest('[data-artwork-row]'); if (artworkRow) artworkRow.hidden = !on;
      $$('input', block).forEach(function (input) { input.disabled = !on; }); // tidak terkirim bila barangnya tidak dipilih
    });
    totals();
    if ($('#region').value) { clearTimeout(quoteTimer); quoteTimer = setTimeout(loadQuotes, 250); }
  }

  flow.addEventListener('change', function (e) {
    if (e.target.matches('[data-cart-select-all]')) {
      rows().forEach(function (r) { boxOf(r).checked = e.target.checked; });
      syncSelection();
    } else if (e.target.matches('[data-cart-select]')) {
      syncSelection();
    }
  });

  /* ---------- Jumlah: tombol plus/minus tanpa memuat ulang ---------- */
  function saveQty(qtyForm, value) {
    var row = qtyForm.closest('[data-cart-line]'), input = $('input[name="qty"]', qtyForm);
    row.classList.add('is-busy');
    fetch(qtyForm.action, {
      method: 'POST',
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: (function () { var d = new FormData(qtyForm); d.set('qty', value); return d; })()
    }).then(function (res) { if (!res.ok) throw new Error(); return res.json(); }).then(function (data) {
      if (data.removed) {
        var artworkRow = $('[data-artwork-row="' + row.dataset.cartLine + '"]'); if (artworkRow) artworkRow.remove();
        row.remove(); if (!rows().length) { window.location.reload(); return; }
      }
      else {
        input.value = data.qty; row.dataset.qty = data.qty; row.dataset.subtotal = data.subtotal;
        $('[data-line-subtotal]', row).textContent = rp(data.subtotal);
      }
      document.querySelectorAll('[data-cart-count]').forEach(function (el) { el.textContent = data.count; el.hidden = data.count < 1; });
      document.querySelectorAll('[data-cart-total]').forEach(function (el) { el.textContent = rp(data.total); });
      syncSelection();
    }).catch(function () { qtyForm.submit(); }).finally(function () { row.classList.remove('is-busy'); });
  }
  flow.addEventListener('click', function (e) {
    var step = e.target.closest('[data-cart-qty-step]'); if (!step) return;
    var qtyForm = step.closest('[data-qty-ajax]'), input = $('input[name="qty"]', qtyForm);
    var next = Math.min(+input.max || 100000, Math.max(1, (parseInt(input.value, 10) || 1) + (+step.dataset.cartQtyStep)));
    if (String(next) === input.value) return;
    input.value = next; saveQty(qtyForm, next);
  });
  flow.addEventListener('change', function (e) {
    var input = e.target.closest('[data-qty-ajax] input[name="qty"]'); if (!input) return;
    var value = Math.min(+input.max || 100000, Math.max(1, parseInt(input.value, 10) || 1));
    input.value = value; saveQty(input.closest('[data-qty-ajax]'), value);
  });
  flow.addEventListener('submit', function (e) {
    if (e.target.matches('[data-qty-ajax]')) { e.preventDefault(); var i = $('input[name="qty"]', e.target); saveQty(e.target, i.value); }
  });

  /* ---------- Dua langkah ---------- */
  // Cek isian langkah 2 sebelum ke pembayaran; tampilkan pesan pada kolom pertama yang belum benar.
  function validDetails() {
    var panel = $('[data-step="2"]');
    var fields = $$('input, select, textarea', panel).filter(function (el) { return !el.disabled && !el.closest('[hidden]'); });
    for (var i = 0; i < fields.length; i++) {
      if (!fields[i].checkValidity()) { fields[i].reportValidity(); return false; }
    }
    if (isShip() && $('#region').value && !$('#courier-list input:checked')) {
      $('#courier-list').scrollIntoView({ block: 'center' });
      if (!$('#courier-list .field-error')) $('#courier-list').insertAdjacentHTML('beforeend', '<p class="field-error">Pilih layanan pengiriman.</p>');
      return false;
    }
    return true;
  }
  function fillRecap() {
    var rows = [['Nama', $('#customer_name').value], ['WhatsApp', $('#customer_phone').value], ['Email', $('#customer_email').value]];
    if (isShip()) {
      var region = $('#region'), courier = $('#courier-list input:checked');
      rows.push(['Pengambilan', 'Kirim ke ' + (region.selectedIndex > 0 ? region.options[region.selectedIndex].text : '—')]);
      rows.push(['Alamat', $('#address').value + ($('#postal').value ? ' ' + $('#postal').value : '')]);
      if (courier) rows.push(['Kurir', courier.closest('label').querySelector('strong').textContent]);
    } else {
      var pickup = $('#d-pickup'); rows.push(['Pengambilan', pickup ? pickup.nextElementSibling.textContent.replace(/\s+/g, ' ').trim() : 'Ambil di toko']);
    }
    var files = $$('[data-artwork-for]:not([hidden]) input[type=file]').reduce(function (n, i) { return n + i.files.length; }, 0);
    if ($$('[data-artwork-for]:not([hidden])').length) rows.push(['File desain', files ? files + ' file' : 'Tidak ada']);
    var dl = $('[data-recap]'); dl.innerHTML = '';
    rows.filter(function (r) { return r[1]; }).forEach(function (r) {
      var wrap = document.createElement('div'), dt = document.createElement('dt'), dd = document.createElement('dd');
      dt.textContent = r[0]; dd.textContent = r[1]; wrap.append(dt, dd); dl.appendChild(wrap);
    });
  }
  function paymentLabel() {
    var p = form.querySelector('input[name=payment_method]:checked');
    $$('[data-sum-payment]').forEach(function (el) { el.textContent = p ? p.nextElementSibling.firstChild.textContent.trim() : '—'; });
  }

  /* ---------- File desain di langkah 1 ---------- */
  var MAX_FILES = 5, MAX_BYTES = 5 * 1024 * 1024, MAX_TOTAL = 20 * 1024 * 1024;
  function artworkProblem(block) {
    var files = Array.prototype.slice.call($('input[type=file]', block).files || []);
    if (!files.length) return block.dataset.artworkRequired === '1' ? 'File desain untuk layanan ini wajib diunggah.' : '';
    if (files.length > MAX_FILES) return 'Maksimal ' + MAX_FILES + ' file per layanan.';
    if (files.some(function (f) { return f.size > MAX_BYTES; })) return 'Ukuran tiap file maksimal 5 MB.';
    return '';
  }
  // Ikon Lucide menurut jenis file desain.
  function fileIcon(name) {
    var ext = (name.split('.').pop() || '').toLowerCase();
    if (['jpg', 'jpeg', 'png', 'webp'].indexOf(ext) !== -1) return 'file-image';
    if (ext === 'zip') return 'file-archive';
    if (ext === 'psd') return 'layers';
    if (['ai', 'cdr'].indexOf(ext) !== -1) return 'pen-tool';
    if (ext === 'pdf') return 'file-text';
    return 'file';
  }
  function sizeText(bytes) {
    return bytes >= 1048576 ? (bytes / 1048576).toFixed(1).replace('.', ',') + ' MB' : Math.max(1, Math.round(bytes / 1024)) + ' KB';
  }
  function showFiles(block) {
    var input = $('input[type=file]', block), list = $('[data-artwork-files]', block), count = (input.files || []).length;
    list.innerHTML = '';
    Array.prototype.forEach.call(input.files || [], function (f, index) {
      var li = document.createElement('li');
      var canPreview = previewKind(f) !== '';
      // Gambar dan PDF bisa dipratinjau: seluruh baris menjadi tombol.
      var row = document.createElement(canPreview ? 'button' : 'span');
      row.className = 'cart-artwork-file';
      if (canPreview) {
        row.type = 'button';
        row.dataset.previewIndex = index;
        row.title = 'Lihat ' + f.name;
      } else {
        row.title = 'Pratinjau tidak tersedia untuk file ini';
      }
      var icon = document.createElement('i'); icon.className = 'i'; icon.setAttribute('data-lucide', fileIcon(f.name));
      var name = document.createElement('span'); name.className = 'cart-artwork-file-name'; name.textContent = f.name;
      var size = document.createElement('small'); size.textContent = sizeText(f.size);
      row.append(icon, name, size);
      if (canPreview) { var eye = document.createElement('i'); eye.className = 'i cart-artwork-eye'; eye.setAttribute('data-lucide', 'eye'); row.appendChild(eye); }
      li.appendChild(row); list.appendChild(li);
    });
    if (window.lucide) window.lucide.createIcons();
    list.hidden = !count;
    $('.cart-artwork-btn span', block).textContent = count ? 'Ganti file (' + count + ')'
      : (block.dataset.artworkRequired === '1' ? 'Unggah file desain' : 'Unggah file desain (opsional)');
    block.classList.toggle('is-filled', count > 0);
    var err = $('[data-artwork-error]', block), problem = count ? artworkProblem(block) : '';
    err.textContent = problem; err.hidden = !problem;
  }
  /* ---------- Pratinjau file desain yang dipilih ---------- */
  var previewDialog = $('[data-file-preview]'), previewUrl = '';
  function previewKind(file) {
    if (/^image\/(jpeg|png|webp|gif)$/.test(file.type)) return 'image';
    if (file.type === 'application/pdf' || /\.pdf$/i.test(file.name)) return 'pdf';
    return '';
  }
  function closePreview() {
    if (previewDialog.open) previewDialog.close();
  }
  function openPreview(file) {
    var body = $('[data-file-preview-body]', previewDialog), kind = previewKind(file);
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    previewUrl = URL.createObjectURL(file);
    $('[data-file-preview-name]', previewDialog).textContent = file.name;
    body.innerHTML = '';
    var view = document.createElement(kind === 'image' ? 'img' : 'iframe');
    view.src = previewUrl;
    if (kind === 'image') view.alt = 'Pratinjau ' + file.name;
    else view.title = 'Pratinjau ' + file.name;
    body.appendChild(view);
    previewDialog.classList.toggle('is-pdf', kind === 'pdf');
    if (previewDialog.showModal) previewDialog.showModal(); else previewDialog.setAttribute('open', '');
  }
  flow.addEventListener('click', function (e) {
    var trigger = e.target.closest('[data-preview-index]');
    if (trigger) {
      var input = $('input[type=file]', trigger.closest('[data-artwork-for]'));
      var file = input.files && input.files[+trigger.dataset.previewIndex];
      if (file) openPreview(file);
      return;
    }
    if (e.target.closest('[data-file-preview-close]') || e.target === previewDialog) closePreview();
  });
  previewDialog.addEventListener('close', function () {
    $('[data-file-preview-body]', previewDialog).innerHTML = '';
    if (previewUrl) { URL.revokeObjectURL(previewUrl); previewUrl = ''; }
  });

  // Barang terpilih yang wajib file desain harus sudah diunggah sebelum lanjut.
  function validArtwork() {
    var bad = null, total = 0;
    $$('[data-artwork-for]:not([hidden])').forEach(function (block) {
      var problem = artworkProblem(block), err = $('[data-artwork-error]', block);
      err.textContent = problem; err.hidden = !problem;
      if (problem && !bad) bad = block;
      Array.prototype.forEach.call($('input[type=file]', block).files || [], function (f) { total += f.size; });
    });
    var summary = $('[data-artwork-summary-error]');
    summary.textContent = bad ? 'Lengkapi file desain yang wajib sebelum lanjut.' : (total > MAX_TOTAL ? 'Total ukuran file desain maksimal 20 MB.' : '');
    summary.hidden = !summary.textContent;
    if (bad) { bad.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
    return !bad && total <= MAX_TOTAL;
  }
  flow.addEventListener('change', function (e) {
    var block = e.target.closest('[data-artwork-for]');
    if (block && e.target.type === 'file') { showFiles(block); if (!$('[data-artwork-summary-error]').hidden) validArtwork(); }
  });

  function goStep(n, scroll) {
    if (n >= 2 && !selectedRows().length) { $('[data-select-error]').hidden = false; n = 1; }
    if (n >= 2 && current === 1 && !validArtwork()) return;
    if (n === 3 && current === 2 && !validDetails()) return;
    if (n === 3) { fillRecap(); paymentLabel(); }
    current = n;
    $$('[data-step]').forEach(function (el) { el.hidden = +el.dataset.step !== n; });
    $$('[data-step-indicator]').forEach(function (el) {
      var i = +el.dataset.stepIndicator;
      el.classList.toggle('is-active', i === n); el.classList.toggle('is-done', i < n);
      if (i === n) el.setAttribute('aria-current', 'step'); else el.removeAttribute('aria-current');
      // Label langkah hanya bisa diklik untuk kembali ke langkah sebelumnya.
      $('[data-step-jump]', el).disabled = i >= n;
    });
    if (scroll) flow.scrollIntoView({ behavior: 'smooth', block: 'start' });
    if (n >= 2 && !scroll) { var err = $('[data-step="' + n + '"] .field-error'); if (err) err.closest('.checkout-card').scrollIntoView({ block: 'center' }); }
  }
  flow.addEventListener('click', function (e) {
    var go = e.target.closest('[data-step-go], [data-step-jump]'); if (!go || go.disabled) return;
    goStep(+(go.dataset.stepGo || go.dataset.stepJump), true);
  });

  /* ---------- Pengiriman, ongkir, dan pembayaran ---------- */
  function isShip() { var d = form.querySelector('input[name=delivery]:checked'); return d && d.value === 'ship'; }
  function totals() {
    $$('[data-sum-ship]').forEach(function (el) { el.textContent = isShip() ? (cost ? rp(cost) : 'Pilih layanan') : 'Gratis'; });
    $$('[data-sum-total]').forEach(function (el) { el.textContent = rp(subtotal() + (isShip() ? cost : 0)); });
  }
  function mode() {
    var ship = isShip();
    $('#ship-fields').hidden = !ship; if (!ship) cost = 0;
    var note = $('#pickup-note'); if (note) note.hidden = ship;
    // Kolom alamat wajib hanya untuk pengiriman.
    $('#region').required = ship; $('#address').required = ship; $('#address').minLength = ship ? 10 : 0;
    // Bayar di toko hanya untuk ambil di toko.
    var cash = $('#pay-cash');
    if (cash) {
      cash.disabled = ship;
      cash.closest('.form-check').classList.toggle('is-disabled', ship);
      if (ship && cash.checked) { var alt = form.querySelector('input[name=payment_method]:not(#pay-cash)'); if (alt) alt.checked = true; }
    }
    totals();
  }
  function render(data) {
    var list = $('#courier-list'), note = $('#weight-note');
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
  function pick() { var c = $('#courier-list input:checked'); cost = c ? +c.dataset.cost : 0; wantCourier = c ? c.value : ''; totals(); }
  // Ongkir dihitung dari berat barang yang dipilih saja.
  function loadQuotes() {
    var region = $('#region').value; if (!region) { $('#courier-list').innerHTML = ''; cost = 0; totals(); return; }
    var params = new URLSearchParams({ region: region });
    selectedRows().forEach(function (r) { params.append('items[]', r.dataset.cartLine); });
    fetch(form.dataset.quotesUrl + '?' + params.toString(), { headers: { Accept: 'application/json' } })
      .then(function (x) { return x.json(); }).then(render)
      .catch(function () { $('#courier-list').innerHTML = '<p class="field-error">Gagal memuat ongkir. Coba lagi.</p>'; });
  }
  form.addEventListener('change', function (e) {
    if (e.target.name === 'delivery') mode();
    else if (e.target.id === 'region') { wantCourier = ''; loadQuotes(); }
    else if (e.target.name === 'courier') { pick(); var err = $('#courier-list .field-error'); if (err) err.remove(); }
    else if (e.target.name === 'payment_method') paymentLabel();
  });
  /* ---------- Kirim pesanan: proses → notifikasi berhasil → WhatsApp ---------- */
  var checkoutDialog = $('[data-checkout-dialog]'), submitting = false, ordered = false, redirectTimer = null;
  function showState(name) {
    $$('[data-checkout-state]', checkoutDialog).forEach(function (el) { el.hidden = el.dataset.checkoutState !== name; });
  }
  // Jendela tidak bisa ditutup dengan Escape saat diproses maupun setelah pesanan dibuat.
  checkoutDialog.addEventListener('cancel', function (e) { if (submitting || ordered) e.preventDefault(); });

  // Muat ulang tab checkout: keranjang sudah dikosongkan server, jadi form lama hilang dan tidak bisa dikirim dua kali.
  function reloadCart() {
    window.location.replace(form.dataset.cartUrl || window.location.pathname);
  }
  function goToWhatsapp(url) {
    clearInterval(redirectTimer);
    var win = window.open(url, '_blank');
    if (win) {
      try { win.opener = null; } catch (e) { /* abaikan */ }
      reloadCart();
      return;
    }
    // Tab baru ditahan browser: pembeli membuka lewat tombol (klik langsung selalu diizinkan).
    $('[data-checkout-redirect]', checkoutDialog).hidden = true;
    $('[data-checkout-blocked]', checkoutDialog).hidden = false;
  }
  // Klik tombol WhatsApp: tab baru dibuka oleh tautan (target=_blank), lalu tab ini dimuat ulang.
  $('[data-checkout-wa]', checkoutDialog).addEventListener('click', function () {
    clearInterval(redirectTimer);
    setTimeout(reloadCart, 300);
  });
  function showSuccess(data) {
    submitting = false;
    ordered = true;
    $$('button[type=submit]', form).forEach(function (b) { b.disabled = true; });
    $('[data-checkout-code]', checkoutDialog).textContent = data.code;
    $('[data-checkout-wa]', checkoutDialog).href = data.whatsapp_url;
    $('[data-checkout-status]', checkoutDialog).href = data.status_url;
    showState('success');
    if (window.lucide) window.lucide.createIcons();
    try { sessionStorage.removeItem(STORE); } catch (e) { /* abaikan */ }
    var left = 3, counter = $('[data-checkout-countdown]', checkoutDialog);
    counter.textContent = left;
    redirectTimer = setInterval(function () {
      left -= 1; counter.textContent = Math.max(left, 0);
      if (left <= 0) goToWhatsapp(data.whatsapp_url);
    }, 1000);
  }
  // Batal otomatis bila pembeli memilih melihat status pesanan.
  $('[data-checkout-status]', checkoutDialog).addEventListener('click', function () { clearInterval(redirectTimer); });

  form.addEventListener('submit', function (e) {
    if (!selectedRows().length) { e.preventDefault(); goStep(1, true); return; }
    // Enter di langkah 2 tidak langsung mengirim pesanan, tetapi lanjut ke pembayaran.
    if (current !== 3) { e.preventDefault(); goStep(3, true); return; }
    if (!window.fetch || !window.FormData || !checkoutDialog.showModal) return; // browser lama: kirim biasa
    e.preventDefault();
    if (submitting || ordered) return;
    submitting = true;
    showState('loading');
    checkoutDialog.showModal();
    fetch(form.action, {
      method: 'POST',
      body: new FormData(form),
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (res) {
      var type = res.headers.get('Content-Type') || '';
      if (res.status === 201 && type.indexOf('application/json') !== -1) return res.json();
      throw new Error('validasi');
    }).then(showSuccess).catch(function () {
      // Isian ditolak server (atau koneksi gagal): kirim ulang biasa agar pesan kesalahan tampil di langkahnya.
      submitting = false;
      form.submit();
    });
  });

  syncSelection(); mode();
  goStep(+flow.dataset.startStep, false);
})();
</script>
@endpush
@endsection
