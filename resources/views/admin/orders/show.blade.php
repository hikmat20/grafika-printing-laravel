@extends('admin.layout')
@section('title', 'Pesanan '.$order->code)

@push('styles')
<link rel="stylesheet" href="{{ asset_v('assets/css/admin-crud.css') }}">
<link rel="stylesheet" href="{{ asset_v('assets/css/admin-ops.css') }}">
@endpush

@php
    $wa = 'https://wa.me/'.preg_replace('/^0/', '62', preg_replace('/\D+/', '', $order->customer_phone))
        .'?text='.rawurlencode('Halo '.$order->customer_name.', pesanan '.$order->code.' Anda: '.$order->statusLabel().'.');
    $step = $order->stepIndex();
    $statuses = \App\Models\Order::STATUSES;
@endphp

@section('content')
<div class="crud-page ops-page">
    <header class="crud-hero">
        <div class="crud-hero-text">
            <a class="crud-back" href="{{ route('admin.orders.index') }}">
                <i data-lucide="arrow-left" class="i"></i> Kembali ke Pesanan
            </a>
            <span class="page-eyebrow"><i data-lucide="receipt-text" class="i"></i> Operasional</span>
            <h1>Pesanan {{ $order->code }}</h1>
            <p>
                {{ $order->customer_name }} &bull; masuk {{ $order->created_at->format('d M Y, H:i') }} &bull;
                {{ $order->isShipped() ? 'Dikirim ke '.$order->region?->label() : 'Ambil di toko' }}
            </p>
        </div>
        <div class="crud-hero-actions">
            <a class="btn btn-wa" href="{{ $wa }}" target="_blank" rel="noopener">
                <i data-lucide="message-circle" class="i"></i><span>Hubungi WhatsApp</span>
            </a>
            <a class="btn btn-outline-brand" href="{{ route('order.invoice', ['order' => $order, 'token' => $order->tracking_token]) }}" target="_blank" rel="noopener">
                <i data-lucide="receipt-text" class="i"></i><span>Invoice</span>
            </a>
            <a class="btn btn-outline-brand" href="{{ route('admin.orders.index') }}">
                <i data-lucide="list" class="i"></i><span>Daftar pesanan</span>
            </a>
        </div>
    </header>


    <div class="ops-detail ops-order">
        <div class="ops-detail-main">
            {{-- Progres status --}}
            <section class="crud-card ops-progress" aria-label="Progres pesanan">
                <div class="ops-card-head">
                    <div>
                        <span class="ops-card-eyebrow"><i data-lucide="git-branch" class="i"></i> Progres</span>
                        <h2>{{ $order->statusLabel() }}</h2>
                        <p>Diperbarui {{ $order->updated_at->format('d M Y, H:i') }}</p>
                    </div>
                    <div class="ops-card-actions">
                        <span class="ops-status is-{{ $order->status }}">{{ $order->statusLabel() }}</span>
                    </div>
                </div>
                <div class="ops-card-body">
                    @php
                        $stepIcons = ['diterima' => 'clipboard-check', 'diproses' => 'printer', 'siap' => 'package-check', 'selesai' => 'circle-check-big'];
                        $cancelled = $order->isCancelled();
                    @endphp
                    {{-- Langkah selesai = terisi, aktif = berdenyut tiap 3 detik, berikutnya = pudar. Pesanan batal: semua pudar. --}}
                    <ol class="ops-steps {{ $cancelled ? 'is-cancelled' : '' }}" aria-label="Progres pesanan">
                        @foreach($statuses as $key => $label)
                            @continue($key === 'dibatalkan')
                            @php
                                $i = $loop->index;
                                $done = ! $cancelled && ($i < $step || ($i === $step && $key === 'selesai'));
                                $current = ! $cancelled && ! $done && $i === $step;
                            @endphp
                            <li class="ops-step {{ $done ? 'is-done' : ($current ? 'is-current' : '') }}" @if($current) aria-current="step" @endif>
                                <span class="ops-step-dot" aria-hidden="true"><i data-lucide="{{ $stepIcons[$key] ?? 'circle' }}" class="i"></i></span>
                                <span class="ops-step-label">{{ $label }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </section>

            {{-- Item pesanan --}}
            <section class="crud-card" aria-labelledby="items-title">
                <div class="ops-card-head">
                    <div>
                        <span class="ops-card-eyebrow"><i data-lucide="shopping-cart" class="i"></i> Rincian</span>
                        <h2 id="items-title">Item pesanan</h2>
                        <p>{{ $order->items->count() }} item dalam pesanan ini.</p>
                    </div>
                </div>
                <div class="crud-table-wrap">
                    <table class="crud-table">
                        <thead>
                            <tr>
                                <th class="col-no">No.</th>
                                <th>Layanan</th>
                                <th>Spesifikasi</th>
                                <th>Jumlah</th>
                                <th>Harga</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($order->items as $it)
                            <tr>
                                <td class="col-no"><span class="crud-no">{{ $loop->iteration }}</span></td>
                                <td data-label="Layanan">
                                    <div class="crud-primary">
                                        <strong>{{ $it->name }}</strong>
                                    </div>
                                </td>
                                <td data-label="Spesifikasi">
                                    @php $opts = collect($it->options ?? [])->filter(); @endphp
                                    @if($opts->isEmpty())
                                        <span class="crud-empty-cell">—</span>
                                    @else
                                        @foreach($opts as $k => $v)
                                            <span class="crud-inline"><i data-lucide="sliders-horizontal" class="i"></i> {{ $k }}: {{ $v }}</span>
                                        @endforeach
                                    @endif
                                </td>
                                <td data-label="Jumlah">{{ $it->qty }} {{ $it->unit }}</td>
                                <td data-label="Harga"><span class="crud-price">{{ rupiah($it->unit_price) }}</span></td>
                                <td data-label="Subtotal"><strong class="crud-price">{{ rupiah($it->subtotal()) }}</strong></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <div class="crud-empty">
                                        <span class="crud-empty-ico"><i data-lucide="shopping-cart" class="i"></i></span>
                                        <h3>Tidak ada item</h3>
                                        <p>Pesanan ini tidak memiliki rincian item.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="ops-card-body">
                    <div class="ops-summary">
                        <div class="ops-summary-row"><span>Subtotal</span><strong>{{ rupiah($order->subtotal) }}</strong></div>
                        <div class="ops-summary-row"><span>Ongkir{{ $order->courier ? ' · '.strtoupper($order->courier) : '' }}</span><strong>{{ rupiah($order->shipping_cost) }}</strong></div>
                        @if($order->tax_amount)
                            <div class="ops-summary-row"><span>{{ $order->tax_label }} ({{ rtrim(rtrim(number_format((float) $order->tax_rate, 2, ',', '.'), '0'), ',') }}%)</span><strong>{{ rupiah($order->tax_amount) }}</strong></div>
                        @endif
                        @if($order->price_adjustment)
                            <div class="ops-summary-row"><span>Penyesuaian harga</span><strong>{{ $order->price_adjustment > 0 ? '+' : '-' }}{{ rupiah(abs($order->price_adjustment)) }}</strong></div>
                        @endif
                        <div class="ops-summary-row is-total"><span>Total</span><strong>{{ rupiah($order->total) }}</strong></div>
                        @if($order->price_adjustment_reason)
                            <p class="crud-help mb-0 mt-2">{{ $order->price_adjustment_reason }}</p>
                        @endif
                    </div>
                </div>
            </section>

            @if($order->note)
                <section class="crud-card" aria-labelledby="note-title">
                    <div class="ops-card-head">
                        <div>
                            <span class="ops-card-eyebrow"><i data-lucide="message-square-text" class="i"></i> Catatan</span>
                            <h2 id="note-title">Catatan pelanggan</h2>
                        </div>
                    </div>
                    <div class="ops-card-body">
                        <div class="ops-note">
                            <i data-lucide="info" class="i"></i>
                            <span>{{ $order->note }}</span>
                        </div>
                    </div>
                </section>
            @endif

            {{-- Pembayaran & pembatalan --}}
            <section class="crud-card" aria-labelledby="payment-title">
                <div class="ops-card-head">
                    <div>
                        <span class="ops-card-eyebrow"><i data-lucide="wallet" class="i"></i> Pembayaran</span>
                        <h2 id="payment-title">{{ $order->paymentStatusLabel() }}</h2>
                        <p>{{ $order->paymentMethodLabel() }} · total {{ rupiah($order->total) }}</p>
                    </div>
                    <div class="ops-card-actions">
                        <span class="ops-status is-{{ $order->payment_status }}">{{ $order->paymentStatusLabel() }}</span>
                    </div>
                </div>
                <div class="ops-card-body">
                    @if($order->payment_reference)
                        <p class="mb-2"><strong>Referensi:</strong> {{ $order->payment_reference }}</p>
                    @endif
                    @if($order->paid_at)
                        <p class="mb-2 text-success">Dibayar {{ $order->paid_at->format('d M Y, H:i') }}</p>
                    @endif
                    @if($order->payment_proof)
                        @php
                            $proofUrl = str_starts_with($order->payment_proof, 'storage/')
                                ? img($order->payment_proof)
                                : route('admin.orders.paymentProof', $order);
                        @endphp
                        <p class="mb-1">Bukti pembayaran:</p>
                        <a href="{{ $proofUrl }}" target="_blank" rel="noopener">
                            <img src="{{ $proofUrl }}" alt="Bukti pembayaran {{ $order->code }}" class="ops-proof-img">
                        </a>
                    @endif

                    @if(! $order->isPaid())
                        <div class="d-flex flex-wrap gap-2 align-items-end">
                            <form method="post" action="{{ route('admin.orders.payment.update', $order) }}" class="d-flex flex-wrap gap-2 align-items-end">
                                @csrf @method('PATCH')
                                <input type="hidden" name="action" value="verify">
                                <div>
                                    <label class="crud-label" for="payment_reference">Referensi pembayaran</label>
                                    <input class="crud-input" id="payment_reference" name="payment_reference" value="{{ old('payment_reference', $order->payment_reference) }}" maxlength="100" placeholder="Opsional">
                                </div>
                                <button class="btn btn-brand" type="submit"><i data-lucide="check" class="i"></i> Tandai lunas</button>
                            </form>
                            @if($order->payment_status === 'pending')
                                <form method="post" action="{{ route('admin.orders.payment.update', $order) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="action" value="reject">
                                    <button class="btn btn-outline-danger" type="submit"><i data-lucide="x" class="i"></i> Tolak bukti</button>
                                </form>
                            @endif
                        </div>
                    @endif

                    @if(! $order->isPaid() && ! $order->isCancelled())
                        @if($order->isPriceConfirmed())
                            <p class="ops-sub mb-0 text-success">
                                <i data-lucide="badge-check" class="i"></i> Harga final dikonfirmasi {{ $order->price_confirmed_at?->format('d M Y, H:i') }}. Pembayaran pelanggan sudah dibuka.
                            </p>
                        @else
                            <form class="ops-sub" method="post" action="{{ route('admin.orders.priceConfirm', $order) }}" onsubmit="return confirm('Konfirmasi harga final sebesar {{ rupiah($order->total) }} apa adanya? Instruksi pembayaran akan dibuka untuk pelanggan.')">
                                @csrf
                                <label class="crud-label">Harga final</label>
                                <div class="d-flex flex-wrap gap-2 align-items-center">
                                    <button class="btn btn-brand" type="submit"><i data-lucide="badge-check" class="i"></i> Konfirmasi harga final ({{ rupiah($order->total) }})</button>
                                    <span class="crud-help mb-0">Atau sesuaikan dulu lewat form di bawah; menyimpan penyesuaian juga mengonfirmasi harga.</span>
                                </div>
                            </form>
                        @endif
                        <form class="ops-sub" method="post" action="{{ route('admin.orders.adjustment', $order) }}">
                            @csrf @method('PATCH')
                            <label class="crud-label" for="price_adjustment">Sesuaikan harga final</label>
                            <div class="d-flex flex-wrap gap-2 align-items-end">
                                <div>
                                    <input class="crud-input" id="price_adjustment" name="price_adjustment" type="number" step="500" value="{{ old('price_adjustment', $order->price_adjustment) }}" placeholder="Contoh: 15000 atau -5000">
                                </div>
                                <div style="flex:1 1 220px">
                                    <input class="crud-input" id="price_adjustment_reason" name="price_adjustment_reason" value="{{ old('price_adjustment_reason', $order->price_adjustment_reason) }}" maxlength="255" required placeholder="Alasan (wajib)">
                                </div>
                                <button class="btn btn-outline-brand" type="submit"><i data-lucide="calculator" class="i"></i> Simpan harga</button>
                            </div>
                            <p class="crud-help mb-0 mt-1">Total = subtotal + ongkir + penyesuaian. Isi 0 untuk mengembalikan harga awal.</p>
                            @error('price_adjustment')<p class="crud-error">{{ $message }}</p>@enderror
                        </form>
                    @endif

                    @if($order->isCancelled())
                        <p class="ops-sub mb-0 text-muted-x">Dibatalkan {{ $order->cancelled_at?->format('d M Y, H:i') }}{{ $order->cancel_reason ? ' · '.$order->cancel_reason : '' }}.</p>
                    @endif
                </div>
            </section>

            {{-- Berkas & proof --}}
            <section class="crud-card" aria-labelledby="files-title">
                <div class="ops-card-head">
                    <div>
                        <span class="ops-card-eyebrow"><i data-lucide="file-check-2" class="i"></i> Berkas &amp; Proof</span>
                        <h2 id="files-title">Persetujuan desain</h2>
                        <p>File desain pelanggan dan proof yang harus disetujui sebelum produksi.</p>
                    </div>
                    <div class="ops-card-actions">
                        @php $proofClass = ['pending' => 'is-pending', 'approved' => 'is-paid', 'revision' => 'is-diproses'][$order->proof_status] ?? 'is-unpaid'; @endphp
                        <span class="ops-status {{ $proofClass }}">{{ $order->proofStatusLabel() }}</span>
                    </div>
                </div>
                <div class="ops-card-body">
                    @if($order->proof_note)
                        <div class="ops-note mb-3"><i data-lucide="message-square-text" class="i"></i><span>Catatan revisi pelanggan: {{ $order->proof_note }}</span></div>
                    @endif

                    @php
                        $artworks = $order->files->where('type', 'artwork');
                        $proofs = $order->files->where('type', 'proof');
                    @endphp
                    @foreach([['File desain pelanggan', $artworks], ['Proof dari admin', $proofs]] as [$groupTitle, $group])
                        <h3 class="ops-sub-title">{{ $groupTitle }}</h3>
                        @forelse($group as $file)
                            <div class="ops-file-row">
                                <i data-lucide="{{ $file->isImage() ? 'image' : 'file-text' }}" class="i mt-1"></i>
                                <div class="flex-grow-1" style="min-width: 0">
                                    <strong style="overflow-wrap:anywhere">{{ $file->original_name }}</strong>
                                    @if($file->item)<div style="font-size: .78rem; font-weight: 600">Untuk: {{ $file->item->name }}@if($file->item->options) <span class="text-muted-x">({{ collect($file->item->options)->implode(' • ') }})</span>@endif</div>@endif
                                    <div class="text-muted-x" style="font-size: .75rem">{{ ucfirst($file->uploaded_by) }} · {{ $file->humanSize() }} · {{ $file->created_at->format('d M Y, H:i') }}</div>
                                    @if($file->note)<div class="text-muted-x" style="font-size: .78rem">{{ $file->note }}</div>@endif
                                </div>
                                <a class="btn btn-outline-brand btn-sm" href="{{ route('admin.orders.files.show', ['order' => $order, 'file' => $file]) }}" target="_blank" rel="noopener">Lihat</a>
                            </div>
                        @empty
                            <p class="text-muted-x mb-0 small">Belum ada berkas.</p>
                        @endforelse
                    @endforeach

                    <form class="ops-sub" method="post" enctype="multipart/form-data" action="{{ route('admin.orders.proof.store', $order) }}">
                        @csrf
                        <label class="crud-label" for="proof_file">Kirim proof baru</label>
                        <div class="ops-inline-form">
                            <input class="crud-input" id="proof_file" name="proof_file" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" required>
                            <input class="crud-input" name="proof_note" maxlength="500" placeholder="Catatan untuk pelanggan (opsional)" aria-label="Catatan proof untuk pelanggan">
                            <button class="btn btn-brand" type="submit"><i data-lucide="send" class="i"></i> Kirim proof</button>
                        </div>
                        @error('proof_file')<p class="crud-error">{{ $message }}</p>@enderror
                    </form>
                </div>
            </section>

            {{-- Riwayat pesanan --}}
            <section class="crud-card" aria-labelledby="history-title">
                <div class="ops-card-head">
                    <div>
                        <span class="ops-card-eyebrow"><i data-lucide="history" class="i"></i> Riwayat</span>
                        <h2 id="history-title">Jejak pesanan</h2>
                
                    </div>
                </div>
                <div class="ops-card-body">
                    <ol class="order-log">
                        @forelse($order->logs as $log)
                            <li class="order-log-item">
                                <span class="order-log-dot is-{{ $log->actor }}"></span>
                                <div>
                                    <strong>{{ $log->title }}</strong>
                                    @if($log->note)<p class="mb-1">{{ $log->note }}</p>@endif
                                    <small>
                                        {{ $log->created_at->format('d M Y, H:i') }}
                                        · {{ ['admin' => 'Admin', 'customer' => 'Pelanggan', 'system' => 'Sistem'][$log->actor] ?? $log->actor }}
                                        @if($log->user) ({{ $log->user->name }}) @endif
                                    </small>
                                </div>
                            </li>
                        @empty
                            <li class="text-muted-x">Belum ada riwayat.</li>
                        @endforelse
                    </ol>
                </div>
            </section>
        </div>

        <div class="ops-detail-side">
            {{-- Pelanggan --}}
            <section class="crud-card" aria-labelledby="customer-title">
                <div class="ops-card-head">
                    <div>
                        <span class="ops-card-eyebrow"><i data-lucide="user" class="i"></i> Pelanggan</span>
                        <h2 id="customer-title">Data pembeli</h2>
                    </div>
                </div>
                <div class="ops-card-body">
                    <div class="ops-customer">
                        <span class="ops-avatar">{{ strtoupper(substr($order->customer_name, 0, 1)) }}</span>
                        <span class="ops-customer-body">
                            <strong>{{ $order->customer_name }}</strong>
                            <span>{{ $order->customer_phone }}</span>
                            @if($order->customer_email)<span>{{ $order->customer_email }}</span>@endif
                        </span>
                    </div>

                    <a class="btn btn-wa w-100 mb-2" href="{{ $wa }}" target="_blank" rel="noopener">
                        <i data-lucide="message-circle" class="i"></i> Chat WhatsApp
                    </a>

                    <dl class="ops-meta-list">
                        <div><dt>Pengiriman</dt><dd>{{ $order->isShipped() ? 'Dikirim' : 'Ambil di toko' }}</dd></div>
                        @if($order->isShipped())
                            <div><dt>Kurir</dt><dd>{{ strtoupper($order->courier ?: '—') }}{{ $order->eta ? ' · '.$order->eta : '' }}</dd></div>
                            <div><dt>Berat</dt><dd>{{ number_format($order->weight_gram / 1000, 2, ',', '.') }} kg</dd></div>
                            <div><dt>Resi</dt><dd>{{ $order->resi ?: 'Belum ada' }}</dd></div>
                            <div><dt>Alamat</dt><dd>{{ $order->address }}, {{ $order->region?->label() }} {{ $order->postal }}</dd></div>
                        @endif
                        <div><dt>Masuk</dt><dd>{{ $order->created_at->format('d/m/Y H:i') }}</dd></div>
                    </dl>
                </div>
            </section>

            {{-- Perbarui status --}}
            <section class="crud-card" aria-labelledby="update-title">
                <div class="ops-card-head">
                    <div>
                        <span class="ops-card-eyebrow"><i data-lucide="refresh-cw" class="i"></i> Tindakan</span>
                        <h2 id="update-title">Perbarui status</h2>
                    </div>
                </div>
                <div class="ops-card-body">
                    @if($order->isStatusFinal())
                        {{-- Status akhir: selesai/dibatalkan tidak dapat diubah lagi. --}}
                        <div class="ops-status-locked {{ $order->isCancelled() ? 'is-cancelled' : 'is-done' }}">
                            <span class="ops-status-locked-ico" aria-hidden="true"><i data-lucide="{{ $order->isCancelled() ? 'ban' : 'lock' }}" class="i"></i></span>
                            <div>
                                <strong>Status final: {{ $order->isCancelled() ? 'Dibatalkan' : 'Selesai' }}</strong>
                                <p>
                                    @if($order->isCancelled())
                                        Dibatalkan {{ $order->cancelled_at?->format('d M Y, H:i') }}.
                                    @else
                                        Selesai {{ ($order->completed_at ?? $order->updated_at)->format('d M Y, H:i') }}{{ $order->customer_confirmed_at ? ', dikonfirmasi pelanggan' : '' }}.
                                    @endif
                                    Status tidak dapat diubah lagi.
                                </p>
                            </div>
                        </div>
                        @error('status')<p class="crud-error mt-2 mb-0">{{ $message }}</p>@enderror
                    @else
                        @if(! $order->isShipped() && ! $order->isCancelled() && in_array($order->status, ['diterima', 'diproses'], true))
                            {{-- Satu klik saat cetakan selesai dan siap diambil pelanggan. --}}
                            <form class="mb-2" method="post" action="{{ route('admin.orders.update', $order) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="siap">
                                <button class="btn btn-ok w-100" type="submit"><i data-lucide="package-check" class="i"></i> Tandai siap diambil</button>
                            </form>
                        @endif
                        <form method="post" action="{{ route('admin.orders.update', $order) }}">
                            @csrf @method('PATCH')

                            <label class="crud-label" for="status">Status pesanan</label>
                            <select class="crud-input mb-2" id="status" name="status">
                                @foreach($statuses as $k => $label)
                                    @continue($k === 'dibatalkan')
                                    <option value="{{ $k }}" @selected($order->status === $k)>{{ $label }}</option>
                                @endforeach
                            </select>

                            @if($order->isShipped())
                                <label class="crud-label" for="resi">Nomor resi</label>
                                <input class="crud-input" id="resi" name="resi" value="{{ old('resi', $order->resi) }}" maxlength="80" placeholder="Contoh: JNE-0012345">
                                @if(! $order->resi && in_array($order->status, ['diterima', 'diproses'], true))
                                    <p class="crud-help mt-1">Saat resi disimpan, status otomatis menjadi "Siap diambil / dikirim".</p>
                                @endif
                                <div class="mb-2"></div>
                            @endif

                            <label class="crud-label" for="admin_note">Catatan untuk pelanggan (opsional)</label>
                            <textarea class="crud-input mb-2" id="admin_note" name="admin_note" rows="2" maxlength="500" placeholder="Contoh: bahan sedang menunggu kiriman supplier">{{ old('admin_note') }}</textarea>

                            <button class="btn btn-brand w-100" type="submit">
                                <i data-lucide="save" class="i"></i> Simpan perubahan
                            </button>
                            <p class="crud-help mt-2 mb-0">
                                Status juga berubah otomatis: lunas &rarr; dikerjakan, resi diisi &rarr; siap dikirim, diterima pelanggan &rarr; selesai. Perubahan dikabarkan ke pelanggan bila notifikasi aktif.
                            </p>
                        </form>
                    @endif
                </div>
            </section>

            {{-- Log notifikasi --}}
            <section class="crud-card" aria-labelledby="notif-log-title">
                <div class="ops-card-head">
                    <div>
                        <span class="ops-card-eyebrow"><i data-lucide="bell" class="i"></i> Notifikasi</span>
                        <h2 id="notif-log-title">Log pengiriman</h2>
                        <p>WhatsApp, email, dan Telegram.</p>
                    </div>
                </div>
                <div class="ops-card-body">
                    @forelse($order->notificationLogs as $log)
                        <div class="ops-notif-row">
                            <span class="ops-status is-{{ $log->status === 'sent' ? 'paid' : ($log->status === 'failed' ? 'refunded' : 'pending') }}">{{ ucfirst($log->status) }}</span>
                            <div class="flex-grow-1" style="min-width: 0">
                                <strong>{{ ucfirst($log->channel) }}</strong>
                                @if($log->target)<span class="text-muted-x">→ {{ $log->target }}</span>@endif
                                <div class="text-muted-x" style="font-size: .75rem">{{ $log->created_at->format('d M Y, H:i') }} · {{ $log->attempts }}x percobaan</div>
                                @if($log->error)<div class="text-danger" style="font-size: .75rem">{{ $log->error }}</div>@endif
                            </div>
                            @if($log->status === 'failed')
                                <form method="post" action="{{ route('admin.notifications.retry', $log) }}">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-outline-brand btn-sm" type="submit"><i data-lucide="refresh-cw" class="i"></i> Kirim ulang</button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="text-muted-x mb-0">Belum ada notifikasi untuk pesanan ini.</p>
                    @endforelse
                </div>
            </section>

            {{-- Zona bahaya: batalkan & hapus pesanan --}}
            <div class="ops-danger-zone is-stack">
                @if(! $order->isCancelled() && $order->status !== 'selesai')
                    <form method="post" action="{{ route('admin.orders.cancel', $order) }}">
                        @csrf @method('PATCH')
                        <label class="ops-danger-title" for="cancel_reason">Batalkan pesanan</label>
                        <div class="ops-inline-form">
                            <input class="crud-input" id="cancel_reason" name="cancel_reason" maxlength="255" required placeholder="Alasan (dilihat pelanggan)">
                            <button class="btn btn-outline-danger" type="submit" onclick="return confirm('Batalkan pesanan {{ $order->code }}?')">
                                <i data-lucide="ban" class="i"></i> Batalkan
                            </button>
                        </div>
                        @error('cancel_reason')<p class="crud-error">{{ $message }}</p>@enderror
                    </form>
                @endif
                <div class="ops-danger-row">
                    <p>
                        <strong>Hapus pesanan</strong>
                        Menghapus {{ $order->code }} beserta itemnya secara permanen.
                    </p>
                    <form method="post" action="{{ route('admin.orders.destroy', $order) }}"
                          onsubmit="return confirm('Hapus pesanan {{ $order->code }}? Tindakan ini tidak bisa dibatalkan.')">
                        @csrf @method('DELETE')
                        <button class="btn btn-danger-ghost btn-sm" type="submit">
                            <i data-lucide="trash-2" class="i"></i> Hapus
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset_v('assets/js/admin-ops.js') }}"></script>
@endpush
