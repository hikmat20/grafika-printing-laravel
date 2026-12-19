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
                    @php
                        $cur = $order->stepIndex();
                        $trackIcons = ['diterima' => 'clipboard-check', 'diproses' => 'printer', 'siap' => 'package-check', 'selesai' => 'circle-check-big'];
                    @endphp
                    {{-- Timeline status mendatar: selesai = terisi, sekarang = disorot, berikutnya = pudar. --}}
                    <ol class="track" aria-label="Status pesanan">
                        @foreach(\App\Models\Order::STATUSES as $key => $label)
                            @continue($key === 'dibatalkan')
                            @php
                                $i = $loop->index;
                                $done = $i < $cur || ($i === $cur && $key === 'selesai');
                                $state = $done ? 'is-done' : ($i === $cur ? 'is-current' : '');
                            @endphp
                            <li class="track-step {{ $state }}" @if($i === $cur) aria-current="step" @endif>
                                <span class="track-dot" aria-hidden="true"><i data-lucide="{{ $trackIcons[$key] ?? 'circle' }}" class="i"></i></span>
                                <span class="track-label">{{ $label }}</span>
                                <small class="track-state">{{ $done ? 'Selesai' : ($i === $cur ? 'Sedang berjalan' : 'Menunggu') }}</small>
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
                    <div class="summary-row price-adjustment"><span><i data-lucide="badge-check" class="i"></i> Penyesuaian harga</span><span>{{ $order->price_adjustment > 0 ? '+' : '-' }}{{ rupiah(abs($order->price_adjustment)) }}</span></div>
                @endif
                <div class="summary-row total"><span>{{ $order->isPriceConfirmed() ? 'Total' : 'Estimasi total' }}</span><span>{{ rupiah($order->total) }}</span></div>
                @if($order->price_adjustment_reason)
                    <p class="price-adjustment-note mb-0"><strong>Alasan penyesuaian:</strong> {{ $order->price_adjustment_reason }}</p>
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
                @if(! $order->isCancelled())
                    <a class="btn btn-outline-brand" href="{{ wa_url('Halo, saya ingin menanyakan pembayaran pesanan '.$order->code.'.') }}" target="_blank" rel="noopener">
                        <i data-lucide="message-circle" class="i"></i> Tanya admin soal pembayaran
                    </a>
                @endif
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
                @elseif(! $order->isCancelled() && ! $order->isPriceConfirmed())
                    <p class="form-note mb-0">Harga masih estimasi. Admin akan mengonfirmasi harga final setelah memeriksa pesanan dan file Anda. Instruksi pembayaran dan kolom unggah bukti akan muncul di sini setelah harga final dikonfirmasi.</p>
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

                    @if(\App\Support\DevDummy::payment())
                        <div class="pay-upload" style="border-top-color:#F59E0B">
                            <p class="form-note mb-0"><strong>Mode development:</strong> tombol ini mensimulasikan pembayaran berhasil tanpa gateway sungguhan.</p>
                            <form method="post" action="{{ route('order.dummyPayment', $order) }}">
                                @csrf
                                @if($token)<input type="hidden" name="token" value="{{ $token }}">@else<input type="hidden" name="hp" value="{{ $phoneKey }}">@endif
                                <button class="btn btn-outline-brand" type="submit"><i data-lucide="flask-conical" class="i"></i> Simulasikan pembayaran berhasil</button>
                            </form>
                        </div>
                    @endif
                @endif

            </div>

            @php
                $artworks = $order->files->where('type', 'artwork');
                $proofs = $order->files->where('type', 'proof');
                $fileUrl = fn ($file) => route('order.files.show', array_filter([
                    'order' => $order, 'file' => $file, 'token' => $token ?: null, 'hp' => $token ? null : $phoneKey,
                ]));
            @endphp

            @if($order->files->isNotEmpty())
                <div class="summary-card mt-3">
                    <h3 class="h6">Berkas pesanan</h3>
                    @foreach([['File desain Anda', $artworks], ['Proof dari admin', $proofs]] as [$groupTitle, $group])
                        @if($group->isNotEmpty())
                            <h4 class="h6 mt-3" style="font-size:.82rem">{{ $groupTitle }}</h4>
                            <ul class="list-unstyled mb-0">
                                @foreach($group as $file)
                                    <li class="summary-row">
                                        <a href="{{ $fileUrl($file) }}" target="_blank" rel="noopener">{{ $file->original_name }}@if($file->item) <small class="text-muted-x">· {{ $file->item->name }}</small>@endif</a>
                                        <span class="text-muted-x">{{ $file->humanSize() }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    @endforeach
                </div>
            @endif

            @if($order->proof_status)
                <div class="summary-card mt-3">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <h3 class="h6 mb-0">Persetujuan desain</h3>
                        <span class="pay-badge {{ ['pending' => 'is-pending', 'approved' => 'is-paid', 'revision' => 'is-refunded'][$order->proof_status] ?? 'is-unpaid' }}">{{ $order->proofStatusLabel() }}</span>
                    </div>

                    @if($order->proof_status === 'pending')
                        <p class="mt-2 mb-2">Periksa proof di atas. Setujui bila sudah sesuai, atau minta revisi dengan menjelaskan bagian yang perlu diubah.</p>
                        <form class="pay-upload" method="post" action="{{ route('order.proof.respond', $order) }}">
                            @csrf
                            @if($token)<input type="hidden" name="token" value="{{ $token }}">@else<input type="hidden" name="hp" value="{{ $phoneKey }}">@endif
                            <label class="form-label" for="note">Catatan revisi (wajib bila minta revisi)</label>
                            <textarea class="form-control" id="note" name="note" rows="2" maxlength="500" placeholder="Contoh: warna logo terlalu gelap, mohon dinaikkan kontrasnya"></textarea>
                            @error('note')<div class="field-error">{{ $message }}</div>@enderror
                            @error('proof')<div class="field-error">{{ $message }}</div>@enderror
                            <div class="d-flex flex-wrap gap-2">
                                <button class="btn btn-brand" type="submit" name="action" value="approve"><i data-lucide="check" class="i"></i> Setujui proof</button>
                                <button class="btn btn-outline-brand" type="submit" name="action" value="revision"><i data-lucide="rotate-ccw" class="i"></i> Minta revisi</button>
                            </div>
                        </form>
                    @elseif($order->proof_status === 'revision')
                        <p class="mt-2 mb-0">Revisi diminta{{ $order->proof_note ? ': '.$order->proof_note : '.' }} Admin akan mengirim proof baru.</p>
                    @elseif($order->proof_status === 'approved')
                        <p class="mt-2 mb-0">Proof disetujui{{ $order->proof_approved_at ? ' pada '.$order->proof_approved_at->format('d M Y, H:i') : '' }}. Pesanan siap dikerjakan.</p>
                    @endif
                </div>
            @endif

            @if(setting('tenant.payment.refundPolicy'))
                <div class="summary-card mt-3">
                    <h3 class="h6">Pembatalan &amp; refund</h3>
                    <p class="mb-0 text-muted-x">{!! nl2br(e(setting('tenant.payment.refundPolicy'))) !!}</p>
                </div>
            @endif

            <div class="summary-card mt-3">
                <h3 class="h6">Riwayat pesanan</h3>
                @php
                    $timeline = $order->logs->sortBy('created_at')->values();
                    // Ikon menurut jenis kejadian (kata kunci pada judul riwayat).
                    $timelineIcon = function (string $title): array {
                        $t = mb_strtolower($title);
                        return match (true) {
                            str_contains($t, 'dibatalkan') || str_contains($t, 'ditolak') => ['x-circle', 'is-danger'],
                            str_contains($t, 'revisi') => ['pencil-line', 'is-warn'],
                            str_contains($t, 'dibuat') => ['shopping-bag', ''],
                            str_contains($t, 'file desain') => ['paperclip', ''],
                            str_contains($t, 'proof') => ['file-check', ''],
                            str_contains($t, 'harga') || str_contains($t, 'penyesuaian') => ['badge-dollar-sign', 'is-ok'],
                            str_contains($t, 'bukti pembayaran') => ['receipt', ''],
                            str_contains($t, 'pembayaran') => ['wallet', 'is-ok'],
                            str_contains($t, 'resi') => ['truck', ''],
                            str_contains($t, 'diterima pelanggan') || str_contains($t, 'selesai') => ['circle-check-big', 'is-ok'],
                            str_contains($t, 'status') => ['refresh-cw', ''],
                            default => ['circle-dot', ''],
                        };
                    };
                    $actorLabels = ['admin' => 'Admin', 'customer' => 'Anda', 'system' => 'Sistem'];
                @endphp
                <ol class="order-timeline">
                    @forelse($timeline as $log)
                        @php [$icon, $tone] = $timelineIcon($log->title); $isLatest = $loop->last; @endphp
                        <li class="order-timeline-item {{ $tone }} {{ $isLatest ? 'is-latest' : '' }}">
                            <span class="order-timeline-marker" aria-hidden="true"><i data-lucide="{{ $icon }}" class="i"></i></span>
                            <div class="order-timeline-body">
                                <div class="order-timeline-head">
                                    <strong>{{ $log->title }}</strong>
                                    @if($isLatest && $timeline->count() > 1)<span class="order-timeline-badge">Terbaru</span>@endif
                                </div>
                                @if($log->note)<p>{{ $log->note }}</p>@endif
                                <small><time datetime="{{ $log->created_at->toIso8601String() }}">{{ $log->created_at->format('d M Y, H:i') }}</time> · {{ $actorLabels[$log->actor] ?? $log->actor }}</small>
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
