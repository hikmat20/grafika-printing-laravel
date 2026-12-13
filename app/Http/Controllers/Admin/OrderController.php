<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\Notifier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $q = trim((string) $request->query('q', ''));
        $perPage = min(100, max(5, (int) $request->query('per_page', 20)));

        $orders = Order::query()
            ->when($status !== '', fn ($query) => $query->where('status', $status))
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
            'q' => $q,
            'perPage' => $perPage,
            'statusCounts' => $statusCounts,
            'totalOrders' => Order::count(),
        ]);
    }

    public function show(Order $order): View
    {
        if (! $order->read_at) {
            $order->forceFill(['read_at' => now()])->save();
        }

        return view('admin.orders.show', ['order' => $order->load(['items', 'region'])]);
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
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
        if (($data['status'] ?? null) === 'selesai' && ! $order->completed_at) {
            $data['completed_at'] = now();
        }
        $order->update($data);

        if ($order->status !== $oldStatus) {
            $order->addLog('Status: '.$order->statusLabel(), $note, 'admin', auth()->id(), $order->status);
        } elseif ($order->resi !== $oldResi) {
            $order->addLog('Nomor resi diperbarui', $order->resi, 'admin', auth()->id());
        }

        if ($order->wasChanged(['status', 'resi'])) {
            Notifier::orderStatus($order);
        }

        return back()->with('status', 'Status pesanan diperbarui.');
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
            'total' => $order->subtotal + $order->shipping_cost + $adjustment,
        ]);
        $order->addLog(
            'Harga final disesuaikan',
            $data['price_adjustment_reason'].' ('.($adjustment >= 0 ? '+' : '-').rupiah(abs($adjustment)).')',
            'admin',
            auth()->id(),
        );
        Notifier::priceAdjusted($order);

        return back()->with('status', 'Total pesanan diperbarui.');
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

            return back()->with('status', 'Pembayaran ditandai lunas.');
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

    public function destroy(Order $order): RedirectResponse
    {
        $order->delete();

        return redirect()->route('admin.orders.index')->with('status', 'Pesanan dihapus.');
    }
}
