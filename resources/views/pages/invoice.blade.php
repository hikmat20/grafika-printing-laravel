<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Invoice {{ $order->code }} | {{ setting('tenant.name', config('app.name')) }}</title>
    <style>
        :root { --ink: #0F1F3A; --muted: #5B6675; --line: #E3E8F0; --brand: #1A6FEB; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 2rem 1rem; background: #F3F6FB; color: var(--ink); font: 14px/1.5 "Inter", system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; }
        .sheet { max-width: 760px; margin: 0 auto; background: #fff; border-radius: 16px; box-shadow: 0 12px 40px rgba(10,45,98,.12); padding: 2rem; }
        .top { display: flex; justify-content: space-between; gap: 1.5rem; flex-wrap: wrap; border-bottom: 2px solid var(--line); padding-bottom: 1.25rem; }
        .brand { display: flex; align-items: center; gap: .7rem; }
        .brand img { width: 44px; height: 44px; object-fit: contain; }
        .brand strong { display: block; font-size: 1.15rem; }
        .brand span, .muted { color: var(--muted); font-size: .8rem; }
        h1 { margin: 0; font-size: 1.35rem; letter-spacing: .04em; text-transform: uppercase; }
        .meta { text-align: right; }
        .meta p { margin: .1rem 0; }
        .grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.25rem; margin: 1.35rem 0; }
        .box { border: 1px solid var(--line); border-radius: 12px; padding: .85rem 1rem; }
        .box h2 { margin: 0 0 .35rem; font-size: .72rem; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); }
        .box p { margin: .1rem 0; }
        table { width: 100%; border-collapse: collapse; margin: 1rem 0; }
        th, td { padding: .55rem .5rem; border-bottom: 1px solid var(--line); text-align: left; vertical-align: top; }
        th { font-size: .72rem; text-transform: uppercase; letter-spacing: .06em; color: var(--muted); }
        td.num, th.num { text-align: right; white-space: nowrap; }
        .sum { margin-left: auto; width: min(100%, 320px); }
        .sum div { display: flex; justify-content: space-between; gap: 1rem; padding: .3rem 0; }
        .sum .total { border-top: 2px solid var(--ink); margin-top: .35rem; padding-top: .55rem; font-size: 1.05rem; font-weight: 800; }
        .badge { display: inline-block; padding: .15rem .6rem; border-radius: 999px; background: #E8F1FD; color: #1252B3; font-size: .72rem; font-weight: 700; }
        .badge.paid { background: #E3F6E8; color: #1B6B33; }
        .badge.pending { background: #FFF4D6; color: #8A5B00; }
        .note { margin-top: 1.25rem; padding: .8rem 1rem; border-left: 3px solid var(--brand); background: #F5F9FF; border-radius: 0 10px 10px 0; font-size: .82rem; }
        .foot { margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid var(--line); display: flex; justify-content: space-between; gap: 1rem; flex-wrap: wrap; color: var(--muted); font-size: .75rem; }
        .print-btn { position: fixed; right: 1rem; bottom: 1rem; border: 0; border-radius: 999px; padding: .7rem 1.2rem; background: var(--brand); color: #fff; font: inherit; font-weight: 700; cursor: pointer; box-shadow: 0 8px 24px rgba(26,111,235,.35); }
        @media print {
            body { padding: 0; background: #fff; }
            .sheet { box-shadow: none; border-radius: 0; padding: 0; max-width: none; }
            .print-btn { display: none; }
        }
        @media (max-width: 560px) { .grid { grid-template-columns: 1fr; } .meta { text-align: left; } }
    </style>
</head>
<body>
<div class="sheet">
    <div class="top">
        <div class="brand">
            <img src="{{ setting('tenant.logo') ? img(setting('tenant.logo')) : asset('assets/images/logo/logo-mark.svg') }}" alt="">
            <div>
                <strong>{{ setting('tenant.name', config('app.name')) }}</strong>
                <span>{{ setting('tenant.tagline') }}</span>
                <span>{{ setting('tenant.address') }}{{ setting('tenant.city') ? ', '.setting('tenant.city') : '' }}</span>
                <span>{{ setting('tenant.phoneDisplay') }}{{ setting('tenant.email') ? ' · '.setting('tenant.email') : '' }}</span>
            </div>
        </div>
        <div class="meta">
            <h1>Invoice</h1>
            <p><strong>{{ $order->code }}</strong></p>
            <p class="muted">Dibuat {{ $order->created_at->format('d M Y, H:i') }}</p>
            <p><span class="badge {{ $order->payment_status }}">{{ $order->paymentStatusLabel() }}</span></p>
        </div>
    </div>

    <div class="grid">
        <div class="box">
            <h2>Ditagihkan kepada</h2>
            <p><strong>{{ $order->customer_name }}</strong></p>
            <p>{{ $order->customer_phone }}</p>
            @if($order->customer_email)<p>{{ $order->customer_email }}</p>@endif
            @if($order->isShipped())
                <p>{{ $order->address }}, {{ $order->region?->label() }}{{ $order->postal ? ' '.$order->postal : '' }}</p>
            @endif
        </div>
        <div class="box">
            <h2>{{ $order->isShipped() ? 'Pengiriman' : 'Pengambilan' }}</h2>
            @if($order->isShipped())
                <p>{{ $order->courier }} · est. {{ $order->eta }}</p>
                <p>Resi: {{ $order->resi ?: '—' }}</p>
            @else
                <p>Ambil di toko</p>
                <p>{{ setting('shipping.pickup.note') }}</p>
            @endif
            <p>Metode bayar: {{ $order->paymentMethodLabel() }}</p>
            @if($order->paid_at)<p>Dibayar {{ $order->paid_at->format('d M Y, H:i') }}</p>@endif
        </div>
    </div>

    <table>
        <thead>
            <tr><th>Layanan</th><th>Spesifikasi</th><th class="num">Qty</th><th class="num">Harga</th><th class="num">Subtotal</th></tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
                <tr>
                    <td>{{ $item->name }}</td>
                    <td class="muted">{{ collect($item->options ?? [])->map(fn ($v, $k) => "$k: $v")->implode(', ') ?: '—' }}</td>
                    <td class="num">{{ $item->qty }} {{ $item->unit }}</td>
                    <td class="num">{{ rupiah($item->unit_price) }}</td>
                    <td class="num">{{ rupiah($item->subtotal()) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="sum">
        <div><span>Subtotal</span><span>{{ rupiah($order->subtotal) }}</span></div>
        <div><span>Ongkir</span><span>{{ rupiah($order->shipping_cost) }}</span></div>
        @if($order->tax_amount)
            <div><span>{{ $order->tax_label }} ({{ rtrim(rtrim(number_format((float) $order->tax_rate, 2, ',', '.'), '0'), ',') }}%)</span><span>{{ rupiah($order->tax_amount) }}</span></div>
        @endif
        @if($order->price_adjustment)
            <div><span>Penyesuaian</span><span>{{ $order->price_adjustment > 0 ? '+' : '-' }}{{ rupiah(abs($order->price_adjustment)) }}</span></div>
        @endif
        <div class="total"><span>Total</span><span>{{ rupiah($order->total) }}</span></div>
    </div>

    @if($order->price_adjustment_reason)
        <p class="muted">Catatan harga: {{ $order->price_adjustment_reason }}</p>
    @endif
    @if($order->note)
        <div class="note"><strong>Catatan pesanan:</strong> {{ $order->note }}</div>
    @endif

    <div class="foot">
        <span>Terima kasih telah memesan di {{ setting('tenant.name', config('app.name')) }}.</span>
        <span>Lacak: {{ route('order.status', array_filter(['kode' => $order->code, 'token' => $order->tracking_token])) }}</span>
    </div>
</div>

<button class="print-btn" type="button" onclick="window.print()">Cetak / Simpan PDF</button>
</body>
</html>
