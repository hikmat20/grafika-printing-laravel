<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderFile;
use App\Support\Notifier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $payment = (string) $request->query('payment', '');
        $q = trim((string) $request->query('q', ''));
        $perPage = min(100, max(5, (int) $request->query('per_page', 20)));

        $orders = Order::query()
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($payment !== '', fn ($query) => $query->where('payment_status', $payment))
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.$q.'%';
                $query->where(function ($inner) use ($like) {
                    $inner->where('code', 'like', $like)
                        ->orWhere('customer_name', 'like', $like)
                        ->orWhere('customer_phone', 'like', $like);
                });
            })
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        $statusCounts = Order::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.orders.index', [
            'orders' => $orders,
            'status' => $status,
            'payment' => $payment,
            'paymentStatuses' => Order::PAYMENT_STATUSES,
            'q' => $q,
            'perPage' => $perPage,
            'statusCounts' => $statusCounts,
            'totalOrders' => Order::count(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $status = (string) $request->query('status', '');
        $payment = (string) $request->query('payment', '');
        $q = trim((string) $request->query('q', ''));

        $orders = Order::query()
            ->with('region')
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($payment !== '', fn ($query) => $query->where('payment_status', $payment))
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.$q.'%';
                $query->where(fn ($inner) => $inner->where('code', 'like', $like)
                    ->orWhere('customer_name', 'like', $like)
                    ->orWhere('customer_phone', 'like', $like));
            })
            ->latest()
            ->cursor();

        return response()->streamDownload(function () use ($orders) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Kode', 'Tanggal', 'Nama', 'WhatsApp', 'Email', 'Pengiriman', 'Wilayah', 'Kurir', 'Resi',
                'Status pesanan', 'Status pembayaran', 'Metode bayar', 'Subtotal', 'Ongkir', 'Pajak',
                'Penyesuaian', 'Total', 'Dibayar pada',
            ]);
            foreach ($orders as $o) {
                fputcsv($out, [
                    $o->code,
                    $o->created_at?->format('Y-m-d H:i'),
                    $o->customer_name,
                    $o->customer_phone,
                    $o->customer_email,
                    $o->isShipped() ? 'Kirim' : 'Ambil di toko',
                    $o->region?->label(),
                    $o->courier,
                    $o->resi,
                    $o->statusLabel(),
                    $o->paymentStatusLabel(),
                    $o->paymentMethodLabel(),
                    $o->subtotal,
                    $o->shipping_cost,
                    $o->tax_amount,
                    $o->price_adjustment,
                    $o->total,
                    $o->paid_at?->format('Y-m-d H:i'),
                ]);
            }
            fclose($out);
        }, 'pesanan-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function show(Order $order): View
    {
        if (! $order->read_at) {
            $order->forceFill(['read_at' => now()])->save();
        }

        return view('admin.orders.show', ['order' => $order->load(['items', 'region', 'logs', 'notificationLogs', 'files.item'])]);
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        if ($order->isStatusFinal()) {
            return back()->withErrors([
                'status' => 'Pesanan sudah '.($order->isCancelled() ? 'dibatalkan' : 'selesai').'. Statusnya tidak dapat diubah lagi.',
            ]);
        }

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Order::STATUSES))],
            'resi' => ['nullable', 'string', 'max:80'],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);
        if (! $request->has('resi')) {
            unset($data['resi']);
        }
        $note = $data['admin_note'] ?? null;
        unset($data['admin_note']);

        $oldStatus = $order->status;
        $oldResi = $order->resi;
        // Nomor resi pertama kali diisi pada pesanan kirim → otomatis "Siap diambil / dikirim"
        // (kecuali admin sendiri memilih status lain pada saat yang sama).
        $autoShipped = $order->isShipped() && blank($oldResi) && filled($data['resi'] ?? null)
            && $data['status'] === $oldStatus && in_array($oldStatus, ['diterima', 'diproses'], true);
        if ($autoShipped) {
            $data['status'] = 'siap';
        }
        if (($data['status'] ?? null) === 'selesai' && ! $order->completed_at) {
            $data['completed_at'] = now();
        }
        $order->update($data);

        if ($order->status !== $oldStatus) {
            if ($autoShipped) {
                $note = trim('Otomatis: nomor resi '.$order->resi.' diisi. '.($note ?? ''));
            }
            $order->addLog('Status: '.$order->statusLabel(), $note, 'admin', auth()->id(), $order->status);
        } elseif ($order->resi !== $oldResi) {
            $order->addLog('Nomor resi diperbarui', $order->resi, 'admin', auth()->id());
        }

        if ($order->wasChanged(['status', 'resi'])) {
            Notifier::orderStatus($order);
        }

        return back()->with('status', $autoShipped
            ? 'Nomor resi disimpan. Status otomatis menjadi "'.$order->statusLabel().'".'
            : 'Status pesanan diperbarui.');
    }

    /** Admin menyesuaikan harga final (mis. biaya tambahan bahan atau diskon). */
    public function adjustTotal(Request $request, Order $order): RedirectResponse
    {
        if ($order->isPaid()) {
            return back()->withErrors(['price_adjustment' => 'Batalkan verifikasi pembayaran sebelum mengubah total.']);
        }

        $data = $request->validate([
            'price_adjustment' => ['required', 'integer', 'min:-100000000', 'max:100000000'],
            'price_adjustment_reason' => ['required', 'string', 'max:255'],
        ]);

        $adjustment = (int) $data['price_adjustment'];
        $order->update([
            'price_adjustment' => $adjustment,
            'price_adjustment_reason' => $data['price_adjustment_reason'],
            'price_confirmed_at' => now(),
            'total' => $order->subtotal + $order->shipping_cost + (int) $order->tax_amount + $adjustment,
        ]);
        $order->addLog(
            'Harga final disesuaikan',
            $data['price_adjustment_reason'].' ('.($adjustment >= 0 ? '+' : '-').rupiah(abs($adjustment)).')',
            'admin',
            auth()->id(),
        );
        Notifier::priceAdjusted($order);
        $order->advanceStatus();

        return back()->with('status', 'Total pesanan diperbarui.');
    }

    /** Admin mengonfirmasi harga final apa adanya; pembayaran pelanggan baru dibuka setelah ini. */
    public function confirmPrice(Order $order): RedirectResponse
    {
        if ($order->isPaid() || $order->isCancelled()) {
            return back()->withErrors(['price_adjustment' => 'Pesanan ini tidak dapat dikonfirmasi harganya.']);
        }
        if ($order->isPriceConfirmed()) {
            return back()->with('status', 'Harga final sudah dikonfirmasi.');
        }

        $order->update(['price_confirmed_at' => now()]);
        $order->addLog('Harga final dikonfirmasi', 'Total final '.$order->total.' dikonfirmasi admin tanpa perubahan.', 'admin', auth()->id());
        Notifier::priceConfirmed($order);
        $order->advanceStatus();

        return back()->with('status', 'Harga final dikonfirmasi. Pelanggan sudah dapat membayar.');
    }

    /** Admin memverifikasi atau menolak bukti pembayaran. */
    public function updatePayment(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['verify', 'reject'])],
            'payment_reference' => ['nullable', 'string', 'max:100'],
        ]);

        if ($data['action'] === 'verify') {
            $order->update([
                'payment_status' => 'paid',
                'paid_at' => now(),
                'payment_reference' => ($data['payment_reference'] ?? null) ?: $order->payment_reference,
            ]);
            $order->addLog('Pembayaran diverifikasi', $order->payment_reference, 'admin', auth()->id());
            Notifier::paymentStatus($order, true);
            $advanced = $order->advanceStatus();

            return back()->with('status', 'Pembayaran ditandai lunas.'.($advanced ? ' Status otomatis menjadi "'.$order->statusLabel().'".' : ''));
        }

        $order->update(['payment_status' => 'unpaid', 'paid_at' => null]);
        $order->addLog('Bukti pembayaran ditolak', null, 'admin', auth()->id());
        Notifier::paymentStatus($order, false);

        return back()->with('status', 'Bukti pembayaran ditolak. Pelanggan diminta mengunggah ulang.');
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        if ($order->isCancelled()) {
            return back()->with('status', 'Pesanan sudah dibatalkan.');
        }

        $data = $request->validate([
            'cancel_reason' => ['required', 'string', 'max:255'],
        ]);

        $order->update([
            'status' => 'dibatalkan',
            'cancelled_at' => now(),
            'cancel_reason' => $data['cancel_reason'],
        ]);
        $order->addLog('Pesanan dibatalkan', $data['cancel_reason'], 'admin', auth()->id(), 'dibatalkan');
        Notifier::orderStatus($order);

        return back()->with('status', 'Pesanan dibatalkan.');
    }

    /** Tampilkan bukti pembayaran privat di panel admin. */
    public function paymentProof(Order $order)    {
        abort_unless($order->payment_proof, 404);

        if (str_starts_with($order->payment_proof, 'storage/')) {
            return redirect(img($order->payment_proof));
        }

        return Storage::disk('local')->response($order->payment_proof);
    }

    /** Unggah proof/desain untuk disetujui pelanggan. */
    public function uploadProof(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'proof_file' => ['required', 'file', 'max:10240', 'extensions:pdf,jpg,jpeg,png,webp'],
            'proof_note' => ['nullable', 'string', 'max:500'],
        ], [
            'proof_file.extensions' => 'Proof harus PDF, JPG, PNG, atau WEBP.',
            'proof_file.max' => 'Ukuran proof maksimal 10 MB.',
        ]);

        $file = $request->file('proof_file');
        $path = $file->store('order-files/'.$order->id, 'local');
        $order->files()->create([
            'uploaded_by' => 'admin',
            'type' => 'proof',
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getClientMimeType(),
            'size' => $file->getSize(),
            'note' => $data['proof_note'] ?? null,
        ]);
        $order->update([
            'proof_status' => 'pending',
            'proof_note' => null,
            'proof_requested_at' => now(),
            'proof_approved_at' => null,
        ]);
        $order->addLog('Proof dikirim ke pelanggan', $data['proof_note'] ?? null, 'admin', auth()->id());
        Notifier::proofReady($order);

        return back()->with('status', 'Proof dikirim ke pelanggan untuk disetujui.');
    }

    /** Unduh berkas pesanan (artwork/proof) dari penyimpanan privat. */
    public function file(Order $order, OrderFile $file)
    {
        abort_unless($file->order_id === $order->id, 404);

        return Storage::disk('local')->response($file->path, $file->original_name);
    }

    public function destroy(Order $order): RedirectResponse
    {
        if ($order->payment_proof) {
            if (str_starts_with($order->payment_proof, 'storage/')) {
                Storage::disk('public')->delete(Str::after($order->payment_proof, 'storage/'));
            } else {
                Storage::disk('local')->delete($order->payment_proof);
            }
        }

        foreach ($order->files as $file) {
            Storage::disk('local')->delete($file->path);
        }

        $order->delete();

        return redirect()->route('admin.orders.index')->with('status', 'Pesanan dihapus.');
    }
}
