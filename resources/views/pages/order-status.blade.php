@extends('layouts.app')

@section('content')
@php $pt = setting('pageText.orderStatus', []); @endphp
@include('partials.page-head', ['current' => 'Lacak Pesanan', 'heading' => data_get($pt, 'title', 'Lacak Pesanan'), 'lead' => data_get($pt, 'lead')])
<section class="section pt-4">
    <div class="container" style="max-width: 760px">
        <form class="search-bar-page" method="get" action="{{ route('order.status') }}">
            <label class="visually-hidden" for="kode">Kode pesanan</label>
            <input class="form-control" id="kode" name="kode" value="{{ $code }}" placeholder="Contoh: SC-261201-AB12" maxlength="40" required>
            <label class="visually-hidden" for="hp">4 digit terakhir nomor WhatsApp</label>
            <input class="form-control" id="hp" name="hp" value="{{ $phoneKey }}" placeholder="4 digit terakhir WhatsApp" inputmode="numeric" maxlength="4" pattern="[0-9]{4}">
            <button class="btn btn-brand" type="submit">Lacak</button>
        </form>

        @if(session('status'))
            <div class="flash" role="status">{{ session('status') }}</div>
        @endif

        @if($accessDenied)
            <div class="flash is-error" role="alert">Kode pesanan dan 4 digit terakhir nomor WhatsApp tidak cocok. Periksa kembali data Anda.</div>
        @elseif($code !== '' && ! $order)
            <div class="flash is-error" role="alert">Pesanan dengan kode <strong>{{ $code }}</strong> tidak ditemukan. Periksa kembali kode Anda.</div>
        @endif

        @if($order)
            @if($order->isCancelled())
                <div class="flash is-error" role="alert">
                    Pesanan ini <strong>dibatalkan</strong>{{ $order->cancel_reason ? ': '.$order->cancel_reason : '.' }}
                </div>
            @endif

            <div class="summary-card">
                <h2 class="h5">Pesanan {{ $order->code }}</h2>
                <p class="text-muted-x mb-0">Dibuat {{ tanggal_id($order->created_at) }} • a.n. {{ $order->customer_name }}</p>

                @unless($order->isCancelled())
                    <ol class="track">
                        @foreach(\App\Models\Order::STATUSES as $key => $label)
                            @continue($key === 'dibatalkan')
                            @php $i = $loop->index; $cur = $order->stepIndex(); @endphp
                            <li class="{{ $i < $cur ? 'is-done' : ($i === $cur ? 'is-current' : '') }}">
                                <span class="dot">{{ $i < $cur ? '✓' : $i + 1 }}</span>
                                <span><strong>{{ $label }}</strong></span>
                            </li>
                        @endforeach
                    </ol>
                @endunless

                <h3 class="h6">Rincian</h3>
                <ul class="list-unstyled">
                    @foreach($order->items as $it)
                        <li class="summary-row"><span>{{ $it->name }} × {{ $it->qty }} {{ $it->unit }}</span><span>{{ rupiah($it->subtotal()) }}</span></li>
                    @endforeach
                </ul>
                <div class="summary-row"><span>Subtotal</span><span>{{ rupiah($order->subtotal) }}</span></div>
                <div class="summary-row"><span>Ongkir{{ $order->courier ? ' ('.$order->courier.')' : '' }}</span><span>{{ $order->isShipped() ? rupiah($order->shipping_cost) : 'Gratis' }}</span></div>
                @if($order->tax_amount)
                    <div class="summary-row"><span>{{ $order->tax_label }} ({{ rtrim(rtrim(number_format((float) $order->tax_rate, 2, ',', '.'), '0'), ',') }}%)</span><span>{{ rupiah($order->tax_amount) }}</span></div>
                @endif
                @if($order->price_adjustment)
                    <div class="summary-row"><span>Penyesuaian harga</span><span>{{ $order->price_adjustment > 0 ? '+' : '-' }}{{ rupiah(abs($order->price_adjustment)) }}</span></div>
                @endif
                <div class="summary-row total"><span>Total</span><span>{{ rupiah($order->total) }}</span></div>
                @if($order->price_adjustment_reason)
                    <p class="form-note mb-0">{{ $order->price_adjustment_reason }}</p>
                @endif

                <h3 class="h6 mt-4">Pengambilan / pengiriman</h3>
                @if($order->isShipped())
                    <p class="mb-1">{{ $order->courier }} • est. {{ $order->eta }}</p>
                    <p class="mb-1 text-muted-x">{{ $order->address }}, {{ $order->region?->label() }}{{ $order->postal ? ' '.$order->postal : '' }}</p>
                    <p class="mb-0">Nomor resi: <strong>{{ $order->resi ?: 'belum ada (diisi saat pesanan dikirim)' }}</strong></p>
                    @if($order->resi && ($trackUrl = \App\Support\Courier::trackingUrl($order->courier_code, $order->resi)))
                        <a class="btn btn-outline-brand btn-sm mt-2" href="{{ $trackUrl }}" target="_blank" rel="noopener">Lacak di situs kurir</a>
                    @endif
                @else
                    <div class="pickup-info">
                        <p class="mb-1"><strong>Ambil di toko</strong> — {{ setting('shipping.pickup.note') }}</p>
                        <p class="mb-1">{{ setting('tenant.address') }}{{ setting('tenant.city') ? ', '.setting('tenant.city') : '' }}</p>
                        <p class="mb-1 text-muted-x">{{ setting('tenant.hoursSummary') }}{{ setting('tenant.phoneDisplay') ? ' • '.setting('tenant.phoneDisplay') : '' }}</p>
                        <p class="mb-1">Tunjukkan kode pesanan <strong>{{ $order->code }}</strong> saat mengambil.</p>
                        @if(setting('tenant.mapLink'))<a class="btn btn-outline-brand btn-sm mt-1" href="{{ setting('tenant.mapLink') }}" target="_blank" rel="noopener">Lihat lokasi toko</a>@endif
                        @if($order->status === 'siap')
                            <p class="mb-0 mt-2"><strong>Pesanan Anda sudah siap diambil.</strong></p>
                        @endif
                    </div>
                @endif
            </div>

            <div class="d-flex flex-wrap gap-2 my-3">
                <a class="btn btn-outline-brand" href="{{ route('order.invoice', array_filter(['order' => $order, 'token' => $token ?: null, 'hp' => $token ? null : $phoneKey])) }}" target="_blank" rel="noopener">
                    <i data-lucide="receipt-text" class="i"></i> Cetak invoice
                </a>
                @if($order->status === 'siap' && ! $order->isCancelled())
                    <form method="post" action="{{ route('order.confirmReceived', $order) }}">
                        @csrf
                        @if($token)
                            <input type="hidden" name="token" value="{{ $token }}">
                        @else
                            <input type="hidden" name="hp" value="{{ $phoneKey }}">
                        @endif
                        <button class="btn btn-brand" type="submit"><i data-lucide="package-check" class="i"></i> Saya sudah menerima pesanan</button>
                    </form>
                @endif
            </div>

            <div class="summary-card mt-3">
                <div class="d-flex align-items-center justify-content-between gap-2">
                    <h3 class="h6 mb-0">Pembayaran</h3>
                    <span class="pay-badge is-{{ $order->payment_status }}">{{ $order->paymentStatusLabel() }}</span>
                </div>
                <p class="mt-2 mb-1">Metode: <strong>{{ $order->paymentMethodLabel() }}</strong></p>
                @if($order->payment_reference)<p class="mb-1 text-muted-x">Referensi: {{ $order->payment_reference }}</p>@endif

                @if($order->isPaid())
                    <p class="mb-0 text-success">
                        Pembayaran terverifikasi{{ $order->paid_at ? ' pada '.$order->paid_at->format('d M Y, H:i') : '' }}.
                    </p>
                @elseif(! $order->isCancelled())
                    <ul class="pay-instructions">
                        @foreach(\App\Support\Payment::instructions($order->payment_method) as $instruction)
                            <li>{{ $instruction }}</li>
                        @endforeach
                    </ul>

                    @if($order->payment_proof)
                        @php
                            $proofUrl = str_starts_with($order->payment_proof, 'storage/')
                                ? img($order->payment_proof)
                                : route('order.paymentProofFile', array_filter(['order' => $order, 'token' => $token ?: null, 'hp' => $token ? null : $phoneKey]));
                        @endphp
                        <p class="mb-1">Bukti pembayaran yang tersimpan:</p>
                        <a href="{{ $proofUrl }}" target="_blank" rel="noopener">
                            <img class="pay-proof" src="{{ $proofUrl }}" alt="Bukti pembayaran {{ $order->code }}">
                        </a>
                    @endif

                    @if($order->payment_method !== 'cash')
                        <form class="pay-upload" method="post" enctype="multipart/form-data" action="{{ route('order.paymentProof', $order) }}">
                            @csrf
                            @if($token)
                                <input type="hidden" name="token" value="{{ $token }}">
                            @else
                                <input type="hidden" name="hp" value="{{ $phoneKey }}">
                            @endif
                            <label class="form-label" for="payment_reference">Referensi transfer (opsional)</label>
                            <input class="form-control" id="payment_reference" name="payment_reference" maxlength="100" placeholder="Contoh: nama pengirim atau nomor transaksi">
                            <label class="form-label" for="proof">Unggah bukti pembayaran</label>
                            <input class="form-control" id="proof" name="proof" type="file" accept="image/jpeg,image/png,image/webp" required>
                            <small class="form-note">JPG, PNG, atau WEBP maksimal 4 MB.</small>
                            @error('proof')<div class="field-error">{{ $message }}</div>@enderror
                            <button class="btn btn-brand" type="submit">Kirim bukti pembayaran</button>
                        </form>
                    @endif
                @endif

                @if(! $order->isCancelled())
                    <a class="btn btn-outline-brand mt-3" href="{{ wa_url('Halo, saya ingin menanyakan pembayaran pesanan '.$order->code.'.') }}" target="_blank" rel="noopener">
                        <i data-lucide="message-circle" class="i"></i> Tanya admin soal pembayaran
                    </a>
                @endif
            </div>

            @if(setting('tenant.payment.refundPolicy'))
                <div class="summary-card mt-3">
                    <h3 class="h6">Pembatalan &amp; refund</h3>
                    <p class="mb-0 text-muted-x">{!! nl2br(e(setting('tenant.payment.refundPolicy'))) !!}</p>
                </div>
            @endif

            <div class="summary-card mt-3">
                <h3 class="h6">Riwayat pesanan</h3>
                <ol class="order-log">
                    @forelse($order->logs->sortBy('created_at') as $log)
                        <li class="order-log-item">
                            <span class="order-log-dot is-{{ $log->actor }}"></span>
                            <div>
                                <strong>{{ $log->title }}</strong>
                                @if($log->note)<p class="mb-1">{{ $log->note }}</p>@endif
                                <small>{{ $log->created_at->format('d M Y, H:i') }} · {{ ['admin' => 'Admin', 'customer' => 'Anda', 'system' => 'Sistem'][$log->actor] ?? $log->actor }}</small>
                            </div>
                        </li>
                    @empty
                        <li class="text-muted-x">Belum ada riwayat.</li>
                    @endforelse
                </ol>
            </div>

            @if($relatedOrders->isNotEmpty())
                <div class="summary-card mt-3">
                    <h3 class="h6">Pesanan lain dengan nomor WhatsApp ini</h3>
                    <ul class="list-unstyled mb-0">
                        @foreach($relatedOrders as $related)
                            <li class="summary-row">
                                <a href="{{ route('order.status', array_filter(['kode' => $related->code, 'token' => $related->tracking_token])) }}">{{ $related->code }}</a>
                                <span>{{ $related->statusLabel() }} · {{ rupiah($related->total) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @endif
    </div>
</section>
@endsection
