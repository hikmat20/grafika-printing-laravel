<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Region;
use App\Support\Cart;
use App\Support\Notifier;
use App\Support\Shipping;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    /** Simpan pesanan (ongkir dihitung ulang di server), kosongkan keranjang, lalu buka WhatsApp dengan rincian pesanan. */
    public function checkout(Request $request, Cart $cart, Shipping $shipping): RedirectResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{8,}$/'],
            'note' => ['nullable', 'string', 'max:1000'],
            'delivery' => ['nullable', 'in:pickup,ship'],
            'region' => ['required_if:delivery,ship', 'nullable', 'string', 'exists:regions,slug'],
            'address' => ['required_if:delivery,ship', 'nullable', 'string', 'min:10', 'max:300'],
            'postal' => ['nullable', 'digits:5'],
            'courier' => ['required_if:delivery,ship', 'nullable', 'string', 'max:60'],
        ], [
            'customer_phone.regex' => 'Nomor WhatsApp tidak valid.',
            'region.required_if' => 'Pilih kota tujuan.',
            'address.required_if' => 'Alamat lengkap wajib diisi untuk pengiriman.',
            'address.min' => 'Alamat terlalu singkat. Tulis jalan, nomor, RT/RW, dan kecamatan.',
            'courier.required_if' => 'Pilih layanan pengiriman.',
            'postal.digits' => 'Kode pos harus 5 angka.',
        ]);

        $lines = $cart->lines();
        if ($lines->isEmpty()) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'Keranjang masih kosong.']);
        }

        $delivery = $data['delivery'] ?? 'pickup';
        if ($delivery === 'pickup' && ! $shipping->pickupEnabled()) {
            return back()->withInput()->withErrors(['delivery' => 'Ambil di toko sedang tidak tersedia.']);
        }

        $grams = $shipping->weightGram($lines);
        $region = null;
        $quote = null;
        if ($delivery === 'ship') {
            $region = Region::where('slug', $data['region'])->firstOrFail();
            $quote = $shipping->quote($region, $shipping->billKg($grams), $data['courier']);
            if (! $quote) {
                return back()->withInput()->withErrors(['courier' => 'Layanan pengiriman tidak tersedia untuk tujuan ini. Pilih ulang.']);
            }
        }

        $subtotal = (int) $lines->sum('subtotal');
        $cost = $quote['cost'] ?? 0;

        $order = DB::transaction(function () use ($data, $lines, $delivery, $region, $quote, $grams, $subtotal, $cost) {
            $order = Order::create([
                'code' => Order::generateCode(),
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'note' => $data['note'] ?? null,
                'status' => 'diterima',
                'subtotal' => $subtotal,
                'shipping_cost' => $cost,
                'total' => $subtotal + $cost,
                'delivery' => $delivery,
                'region_id' => $region?->id,
                'address' => $delivery === 'ship' ? $data['address'] : null,
                'postal' => $delivery === 'ship' ? ($data['postal'] ?? null) : null,
                'courier' => $quote['label'] ?? null,
                'courier_code' => $quote['id'] ?? null,
                'weight_gram' => $grams,
                'eta' => $quote['eta'] ?? null,
            ]);

            foreach ($lines as $l) {
                $order->items()->create([
                    'service_id' => $l->service->id,
                    'name' => $l->service->name,
                    'options' => $l->options,
                    'qty' => $l->qty,
                    'unit_price' => $l->unit_price,
                    'unit' => $l->service->unit,
                ]);
            }

            return $order;
        });

        $cart->clear();
        Notifier::newOrder($order);

        return redirect()->away(wa_url($this->waMessage($order)));
    }

    /** JSON: opsi kurir + ongkir ke wilayah untuk isi keranjang saat ini (dipakai halaman keranjang). */
    public function quotes(Request $request, Cart $cart, Shipping $shipping): JsonResponse
    {
        $lines = $cart->lines();
        $grams = $shipping->weightGram($lines);
        $bill = $shipping->billKg($grams);
        $region = Region::where('slug', (string) $request->query('region'))->first();

        return response()->json([
            'weight_kg' => round($grams / 1000, 2),
            'bill_kg' => $bill,
            'region' => $region?->label(),
            'quotes' => $region && $lines->isNotEmpty() ? $shipping->quotes($region, $bill) : [],
        ]);
    }

    public function status(Request $request): View
    {
        $code = strtoupper(trim((string) $request->query('kode', '')));
        $order = $code !== '' ? Order::with(['items', 'region'])->where('code', $code)->first() : null;

        return view('pages.order-status', [
            'code' => $code,
            'order' => $order,
            'seo' => [
                'title' => setting('tenant.seo.pages.orderStatus.title'),
                'description' => setting('tenant.seo.pages.orderStatus.description'),
            ],
        ]);
    }

    protected function waMessage(Order $order): string
    {
        $lines = ['Halo '.setting('tenant.name', config('app.name')).', saya ingin memesan:', ''];
        foreach ($order->items as $i => $it) {
            $opts = collect($it->options ?? [])->map(fn ($v, $k) => "$k: $v")->implode(', ');
            $lines[] = ($i + 1).'. '.$it->name.($opts ? " ($opts)" : '').' x '.$it->qty.' '.$it->unit.' = '.rupiah($it->subtotal());
        }
        $lines[] = '';
        $lines[] = 'Subtotal: '.rupiah($order->subtotal);
        if ($order->isShipped()) {
            $lines[] = 'Ongkir ('.$order->courier.', est. '.$order->eta.'): '.rupiah($order->shipping_cost);
        } else {
            $lines[] = 'Pengambilan: ambil di toko';
        }
        $lines[] = 'Estimasi total: '.rupiah($order->total).' (harga final dikonfirmasi admin)';
        $lines[] = 'Nama: '.$order->customer_name;
        $lines[] = 'WhatsApp: '.$order->customer_phone;
        if ($order->isShipped()) {
            $lines[] = 'Alamat: '.$order->address.', '.$order->region?->label().($order->postal ? ' '.$order->postal : '');
        }
        if ($order->note) {
            $lines[] = 'Catatan: '.$order->note;
        }
        $lines[] = '';
        $lines[] = 'Kode pesanan: '.$order->code;
        $lines[] = 'Lacak: '.route('order.status', ['kode' => $order->code]);

        return implode("\n", $lines);
    }
}
