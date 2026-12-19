<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderFile;
use App\Models\Region;
use App\Support\Cart;
use App\Support\DevDummy;
use App\Support\Notifier;
use App\Support\Shipping;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    /** Simpan pesanan (ongkir dihitung ulang di server), kosongkan keranjang, lalu buka WhatsApp dengan rincian pesanan. */
    public function checkout(Request $request, Cart $cart, Shipping $shipping): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{8,}$/'],
            'customer_email' => ['nullable', 'email', 'max:150'],
            'note' => ['nullable', 'string', 'max:1000'],
            'delivery' => ['nullable', 'in:pickup,ship'],
            'region' => ['required_if:delivery,ship', 'nullable', 'string', 'exists:regions,slug'],
            'address' => ['required_if:delivery,ship', 'nullable', 'string', 'min:10', 'max:300'],
            'postal' => ['nullable', 'digits:5'],
            'courier' => ['required_if:delivery,ship', 'nullable', 'string', 'max:60'],
            'payment_method' => ['nullable', Rule::in(array_keys(Order::PAYMENT_METHODS))],
            // Barang keranjang yang dipilih untuk di-checkout (kosong = semua).
            'items' => ['nullable', 'array'],
            'items.*' => ['string', 'max:64'],
            // File desain per barang: artwork[kunci_barang][] dan artwork_note[kunci_barang].
            'artwork' => ['nullable', 'array'],
            'artwork.*' => ['array', 'max:5'],
            'artwork.*.*' => ['file', 'max:5120', 'extensions:pdf,jpg,jpeg,png,webp,ai,cdr,psd,zip'],
            'artwork_note' => ['nullable', 'array'],
            'artwork_note.*' => ['nullable', 'string', 'max:500'],
        ], [
            'customer_phone.regex' => 'Nomor WhatsApp tidak valid.',
            'region.required_if' => 'Pilih kota tujuan.',
            'address.required_if' => 'Alamat lengkap wajib diisi untuk pengiriman.',
            'address.min' => 'Alamat terlalu singkat. Tulis jalan, nomor, RT/RW, dan kecamatan.',
            'courier.required_if' => 'Pilih layanan pengiriman.',
            'postal.digits' => 'Kode pos harus 5 angka.',
            'artwork.*.max' => 'Maksimal 5 file desain per layanan.',
            'artwork.*.*.max' => 'Ukuran tiap file maksimal 5 MB.',
            'artwork.*.*.extensions' => 'Format file harus PDF, JPG, PNG, WEBP, AI, CDR, PSD, atau ZIP.',
        ]);

        if ($cart->lines()->isEmpty()) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'Keranjang masih kosong.']);
        }
        $lines = $cart->lines(isset($data['items']) ? array_values($data['items']) : null);
        if ($lines->isEmpty()) {
            return back()->withInput()->withErrors(['cart' => 'Pilih minimal satu barang yang ingin di-checkout.']);
        }

        // File desain hanya diterima untuk barang terpilih yang layanannya memakai file desain.
        $artworkByKey = [];
        foreach ($lines as $l) {
            $files = array_values(array_filter((array) $request->file('artwork.'.$l->key, [])));
            $mode = $l->service->artworkMode();
            if ($mode === 'required' && ! $files) {
                return back()->withInput()->withErrors(['artwork.'.$l->key => 'File desain untuk '.$l->service->name.' wajib diunggah.']);
            }
            if ($mode !== 'none' && $files) {
                $artworkByKey[$l->key] = $files;
            }
        }
        $artworkBytes = collect($artworkByKey)->flatten()->sum(fn ($file) => $file->getSize());
        if ($artworkBytes > 20 * 1024 * 1024) {
            return back()->withInput()->withErrors(['artwork' => 'Total ukuran file desain maksimal 20 MB.']);
        }

        $delivery = $data['delivery'] ?? 'pickup';
        if ($delivery === 'pickup' && ! $shipping->pickupEnabled()) {
            return back()->withInput()->withErrors(['delivery' => 'Ambil di toko sedang tidak tersedia.']);
        }

        $paymentMethod = $data['payment_method'] ?? 'transfer';
        if ($paymentMethod === 'cash' && $delivery === 'ship') {
            return back()->withInput()->withErrors(['payment_method' => 'Pembayaran di toko hanya untuk pengambilan di toko. Pilih transfer atau QRIS untuk pengiriman.']);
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
        $taxEnabled = (string) setting('tenant.payment.taxEnabled', '0') === '1';
        $taxRate = $taxEnabled ? (float) setting('tenant.payment.taxRate', 0) : 0;
        $taxAmount = $taxRate > 0 ? (int) round($subtotal * $taxRate / 100) : 0;
        $taxLabel = $taxAmount > 0 ? (string) setting('tenant.payment.taxLabel', 'PPN') : null;

        $order = DB::transaction(function () use ($data, $lines, $delivery, $region, $quote, $grams, $subtotal, $cost, $paymentMethod, $taxRate, $taxAmount, $taxLabel) {
            $order = Order::create([
                'code' => Order::generateCode(),
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'customer_email' => $data['customer_email'] ?? null,
                'note' => $data['note'] ?? null,
                'status' => 'diterima',
                'payment_method' => $paymentMethod,
                'payment_status' => 'unpaid',
                'subtotal' => $subtotal,
                'shipping_cost' => $cost,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'tax_label' => $taxLabel,
                'total' => $subtotal + $cost + $taxAmount,
                'delivery' => $delivery,
                'region_id' => $region?->id,
                'address' => $delivery === 'ship' ? $data['address'] : null,
                'postal' => $delivery === 'ship' ? ($data['postal'] ?? null) : null,
                'courier' => $quote['label'] ?? null,
                'courier_code' => $quote['id'] ?? null,
                'weight_gram' => $grams,
                'eta' => $quote['eta'] ?? null,
            ]);

            $itemIds = [];
            foreach ($lines as $l) {
                $itemIds[$l->key] = $order->items()->create([
                    'service_id' => $l->service->id,
                    'name' => $l->service->name,
                    'options' => $l->options,
                    'qty' => $l->qty,
                    'unit_price' => $l->unit_price,
                    'unit' => $l->service->unit,
                ])->id;
            }

            $order->addLog('Pesanan dibuat', 'Pesanan masuk melalui website.', 'customer');

            return [$order, $itemIds];
        });
        [$order, $itemIds] = $order;

        $uploaded = 0;
        foreach ($artworkByKey as $key => $files) {
            $note = trim((string) ($data['artwork_note'][$key] ?? ''));
            foreach ($files as $file) {
                $path = $file->store('order-files/'.$order->id, 'local');
                $order->files()->create([
                    'order_item_id' => $itemIds[$key] ?? null,
                    'uploaded_by' => 'customer',
                    'type' => 'artwork',
                    'path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime' => $file->getClientMimeType(),
                    'size' => $file->getSize(),
                    'note' => $note !== '' ? $note : null,
                ]);
                $uploaded++;
            }
        }
        if ($uploaded) {
            $order->addLog('File desain diunggah', $uploaded.' file untuk '.count($artworkByKey).' layanan', 'customer');
        }

        // Barang yang tidak dipilih tetap di keranjang.
        $cart->removeMany($lines->pluck('key')->all());
        Notifier::newOrder($order);
        Notifier::orderCreated($order);

        $whatsappUrl = wa_url($this->waMessage($order));

        // Halaman keranjang mengirim lewat fetch: tampilkan notifikasi berhasil dulu, lalu buka WhatsApp.
        if ($request->expectsJson()) {
            $created = [
                'code' => $order->code,
                'whatsapp_url' => $whatsappUrl,
                'status_url' => route('order.status', ['kode' => $order->code, 'token' => $order->tracking_token]),
            ];
            // Tab checkout dimuat ulang setelah WhatsApp dibuka: tampilkan info pesanan sekali di keranjang.
            session()->flash('order_created', $created);

            return response()->json(['message' => 'Pesanan berhasil dibuat.'] + $created, 201);
        }

        return redirect()->away($whatsappUrl);
    }

    /** JSON: opsi kurir + ongkir ke wilayah untuk isi keranjang saat ini (dipakai halaman keranjang). */
    public function quotes(Request $request, Cart $cart, Shipping $shipping): JsonResponse
    {
        // Ongkir dihitung dari barang yang dipilih di keranjang (items[]); kosong = semua barang.
        $keys = $request->query('items');
        $lines = $cart->lines(is_array($keys) ? array_values(array_filter($keys, 'is_string')) : null);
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
        $token = trim((string) $request->query('token', ''));
        $phone = preg_replace('/\D+/', '', (string) $request->query('hp', ''));
        $phoneKey = strlen($phone) > 4 ? substr($phone, -4) : $phone;

        $order = null;
        $accessDenied = false;
        $relatedOrders = collect();
        if ($code !== '') {
            $found = Order::with(['items', 'region', 'logs.user', 'files.item'])->where('code', $code)->first();
            if ($found) {
                $byToken = $found->tracking_token && $token !== '' && hash_equals($found->tracking_token, $token);
                $byPhone = strlen($phoneKey) === 4
                    && str_ends_with(preg_replace('/\D+/', '', $found->customer_phone), $phoneKey);
                if ($byToken || $byPhone) {
                    $order = $found;
                    $relatedOrders = Order::where('customer_phone', $found->customer_phone)
                        ->whereKeyNot($found->id)
                        ->latest()
                        ->limit(5)
                        ->get();
                } else {
                    $accessDenied = true;
                }
            }
        }

        return view('pages.order-status', [
            'code' => $code,
            'order' => $order,
            'relatedOrders' => $relatedOrders,
            'accessDenied' => $accessDenied,
            'token' => $token,
            'phoneKey' => $phoneKey,
            'seo' => [
                'title' => setting('tenant.seo.pages.orderStatus.title'),
                'description' => setting('tenant.seo.pages.orderStatus.description'),
            ],
        ]);
    }

    /** Pelanggan mengunggah bukti pembayaran dari halaman lacak. */
    public function paymentProof(Request $request, Order $order): RedirectResponse
    {
        $this->ensureOrderAccess($request, $order);

        if ($order->isCancelled() || $order->isPaid()) {
            return back()->withErrors(['proof' => 'Pesanan ini tidak menerima bukti pembayaran baru.']);
        }

        if (! $order->isPriceConfirmed()) {
            return back()->withErrors(['proof' => 'Harga final belum dikonfirmasi admin. Pembayaran dibuka setelah harga dikonfirmasi.']);
        }

        $data = $request->validate([
            'proof' => ['required', 'image', 'max:4096'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
        ], [
            'proof.required' => 'Pilih gambar bukti pembayaran.',
            'proof.image' => 'Bukti pembayaran harus berupa gambar.',
            'proof.max' => 'Ukuran bukti pembayaran maksimal 4 MB.',
        ]);

        if ($order->payment_proof) {
            if (str_starts_with($order->payment_proof, 'storage/')) {
                Storage::disk('public')->delete(Str::after($order->payment_proof, 'storage/'));
            } else {
                Storage::disk('local')->delete($order->payment_proof);
            }
        }

        $path = $request->file('proof')->store('payment-proofs', 'local');
        $order->update([
            'payment_proof' => $path,
            'payment_reference' => ($data['payment_reference'] ?? null) ?: $order->payment_reference,
            'payment_status' => 'pending',
        ]);
        $order->addLog('Bukti pembayaran diunggah', $order->payment_reference, 'customer');

        Notifier::paymentProof($order);

        return back()->with('status', 'Bukti pembayaran diterima. Admin akan memverifikasi pesanan Anda.');
    }

    /** Tampilkan bukti pembayaran privat untuk pelanggan yang sudah terverifikasi. */
    public function paymentProofFile(Request $request, Order $order)
    {
        $this->ensureOrderAccess($request, $order);
        abort_unless($order->payment_proof, 404);

        if (str_starts_with($order->payment_proof, 'storage/')) {
            return redirect(img($order->payment_proof));
        }

        return Storage::disk('local')->response($order->payment_proof);
    }

    /** Unduh berkas pesanan (artwork/proof) sebagai pelanggan terverifikasi. */
    public function file(Request $request, Order $order, OrderFile $file)
    {
        $this->ensureOrderAccess($request, $order);
        abort_unless($file->order_id === $order->id, 404);

        return Storage::disk('local')->response($file->path, $file->original_name);
    }

    /** Pelanggan menyetujui proof atau meminta revisi. */
    public function respondProof(Request $request, Order $order): RedirectResponse
    {
        $this->ensureOrderAccess($request, $order);

        if ($order->proof_status !== 'pending') {
            return back()->withErrors(['proof' => 'Proof ini sudah diputuskan atau belum tersedia.']);
        }

        $data = $request->validate([
            'action' => ['required', 'in:approve,revision'],
            'note' => ['required_if:action,revision', 'nullable', 'string', 'max:500'],
        ], [
            'note.required_if' => 'Tuliskan bagian yang perlu direvisi.',
        ]);

        if ($data['action'] === 'approve') {
            $order->update(['proof_status' => 'approved', 'proof_note' => null, 'proof_approved_at' => now()]);
            $order->addLog('Proof disetujui pelanggan', null, 'customer');
            Notifier::proofResponse($order, true);
            $order->advanceStatus();
        } else {
            $order->update(['proof_status' => 'revision', 'proof_note' => $data['note']]);
            $order->addLog('Pelanggan meminta revisi proof', $data['note'], 'customer');
            Notifier::proofResponse($order, false);
        }

        return back()->with('status', 'Terima kasih, tanggapan proof sudah dikirim.');
    }

    /** Simulasi pembayaran berhasil. Hanya tersedia di development. */
    public function simulatePayment(Request $request, Order $order): RedirectResponse
    {
        abort_unless(DevDummy::payment(), 404);
        $this->ensureOrderAccess($request, $order);

        if ($order->isPaid()) {
            return back()->with('status', 'Pesanan ini sudah lunas.');
        }
        if ($order->isCancelled()) {
            return back()->withErrors(['proof' => 'Pesanan sudah dibatalkan.']);
        }
        if (! $order->isPriceConfirmed()) {
            return back()->withErrors(['proof' => 'Harga final belum dikonfirmasi admin. Pembayaran dibuka setelah harga dikonfirmasi.']);
        }

        $order->update([
            'payment_status' => 'paid',
            'paid_at' => now(),
            'payment_reference' => 'DUMMY-'.Str::upper(Str::random(6)),
        ]);
        $order->addLog('Pembayaran dummy diterima', 'Simulasi API development.', 'system');
        Notifier::paymentStatus($order, true);
        $order->advanceStatus();

        return back()->with('status', 'Pembayaran dummy berhasil disimulasikan.');
    }

    /** Invoice/halaman cetak pesanan untuk pelanggan. */
    public function invoice(Request $request, Order $order): View    {
        $this->ensureOrderAccess($request, $order);

        return view('pages.invoice', [
            'order' => $order->load(['items', 'region', 'logs']),
        ]);
    }

    /** Pelanggan mengonfirmasi pesanan sudah diterima/diambil. */
    public function confirmReceived(Request $request, Order $order): RedirectResponse
    {
        $this->ensureOrderAccess($request, $order);

        if ($order->isCancelled()) {
            return back()->withErrors(['order' => 'Pesanan ini sudah dibatalkan.']);
        }
        if ($order->status !== 'siap') {
            return back()->withErrors(['order' => 'Pesanan belum berstatus siap diambil/dikirim.']);
        }

        $order->update([
            'status' => 'selesai',
            'completed_at' => now(),
            'customer_confirmed_at' => now(),
        ]);
        $order->addLog('Pesanan diterima pelanggan', 'Dikonfirmasi oleh pelanggan.', 'customer', null, 'selesai');

        return back()->with('status', 'Terima kasih! Pesanan sudah ditandai selesai.');
    }

    protected function ensureOrderAccess(Request $request, Order $order): void
    {
        $token = trim((string) $request->input('token', ''));
        $phone = preg_replace('/\D+/', '', (string) $request->input('hp', ''));
        $phoneKey = strlen($phone) > 4 ? substr($phone, -4) : $phone;

        $byToken = $order->tracking_token && $token !== '' && hash_equals($order->tracking_token, $token);
        $byPhone = strlen($phoneKey) === 4
            && str_ends_with(preg_replace('/\D+/', '', $order->customer_phone), $phoneKey);

        abort_unless($byToken || $byPhone, 403, 'Akses pesanan tidak valid.');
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
        if ($order->tax_amount) {
            $lines[] = $order->tax_label.' ('.rtrim(rtrim(number_format((float) $order->tax_rate, 2, ',', '.'), '0'), ',').'%): '.rupiah($order->tax_amount);
        }
        $lines[] = 'Estimasi total: '.rupiah($order->total).' (harga final dikonfirmasi admin, pembayaran menyusul)';
        $lines[] = 'Pembayaran: '.$order->paymentMethodLabel();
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
        $lines[] = 'Lacak: '.route('order.status', array_filter(['kode' => $order->code, 'token' => $order->tracking_token]));

        return implode("\n", $lines);
    }
}
