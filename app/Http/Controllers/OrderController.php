<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Support\Cart;
use App\Support\Notifier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    /** Simpan pesanan, kosongkan keranjang, lalu buka WhatsApp dengan rincian pesanan. */
    public function checkout(Request $request, Cart $cart): RedirectResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{8,}$/'],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [
            'customer_phone.regex' => 'Nomor WhatsApp tidak valid.',
        ]);

        $lines = $cart->lines();
        if ($lines->isEmpty()) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'Keranjang masih kosong.']);
        }

        $order = DB::transaction(function () use ($data, $lines) {
            $order = Order::create([
                'code' => Order::generateCode(),
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'note' => $data['note'] ?? null,
                'status' => 'diterima',
                'total' => $lines->sum('subtotal'),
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

    public function status(Request $request): View
    {
        $code = strtoupper(trim((string) $request->query('kode', '')));
        $order = $code !== '' ? Order::with('items')->where('code', $code)->first() : null;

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
        $lines[] = 'Estimasi total: '.rupiah($order->total).' (harga final dikonfirmasi admin)';
        $lines[] = 'Nama: '.$order->customer_name;
        $lines[] = 'WhatsApp: '.$order->customer_phone;
        if ($order->note) {
            $lines[] = 'Catatan: '.$order->note;
        }
        $lines[] = '';
        $lines[] = 'Kode pesanan: '.$order->code;
        $lines[] = 'Lacak: '.route('order.status', ['kode' => $order->code]);

        return implode("\n", $lines);
    }
}
