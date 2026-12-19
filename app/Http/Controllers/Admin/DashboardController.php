<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /** Periode grafik pada dasbor (hari terakhir). */
    public const CHART_DAYS = 14;

    public function index(): View
    {
        $days = self::CHART_DAYS;
        $from = now()->startOfDay()->subDays($days - 1);

        $daily = Order::query()->where('created_at', '>=', $from)->get(['created_at', 'total', 'payment_status']);

        $counts = [];
        $revenues = [];
        for ($i = 0; $i < $days; $i++) {
            $key = $from->copy()->addDays($i)->toDateString();
            $counts[$key] = 0;
            $revenues[$key] = 0;
        }

        foreach ($daily as $row) {
            $key = $row->created_at->toDateString();
            if (array_key_exists($key, $counts)) {
                $counts[$key]++;
                if ($row->payment_status === 'paid') {
                    $revenues[$key] += (int) $row->total;
                }
            }
        }

        $orderSeries = collect($counts)->map(fn ($count, $date) => [
            'label' => Carbon::parse($date)->format('d/m'),
            'value' => $count,
        ])->values();

        $revenueSeries = collect($revenues)->map(fn ($amount, $date) => [
            'label' => Carbon::parse($date)->format('d/m'),
            'value' => $amount,
        ])->values();

        $statusCounts = Order::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusSeries = collect(Order::STATUSES)->map(fn ($label, $key) => [
            'key' => $key,
            'label' => $label,
            'value' => (int) ($statusCounts[$key] ?? 0),
            'color' => Order::STATUS_COLORS[$key] ?? '#1A6FEB',
        ])->values();

        $topServices = OrderItem::query()
            ->select('name', DB::raw('SUM(qty) as total'))
            ->groupBy('name')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'orderCount' => Order::count(),
            'newOrders' => (int) ($statusCounts['diterima'] ?? 0),
            // Menunggu pembayaran: pesanan berjalan yang belum lunas (belum bayar atau bukti menunggu verifikasi).
            'awaitingPayment' => Order::whereNotIn('status', ['selesai', 'dibatalkan'])->whereIn('payment_status', ['unpaid', 'pending'])->count(),
            'pendingPayments' => Order::whereNotIn('status', ['selesai', 'dibatalkan'])->where('payment_status', 'pending')->count(),
            'processingOrders' => (int) ($statusCounts['diproses'] ?? 0),
            'readyOrders' => (int) ($statusCounts['siap'] ?? 0),
            'doneOrders' => (int) ($statusCounts['selesai'] ?? 0),
            'revenue' => (int) Order::where('payment_status', 'paid')->sum('total'),
            'serviceCount' => Service::count(),
            'unreadMessages' => ContactMessage::where('is_read', false)->count(),
            'messageCount' => ContactMessage::count(),
            'todayOrders' => Order::whereDate('created_at', today())->count(),
            'latestOrders' => Order::latest()->limit(8)->get(),
            'newOrderList' => Order::where('status', 'diterima')->latest()->limit(3)->get(),
            'latestMessages' => ContactMessage::latest()->limit(3)->get(),
            'orderSeries' => $orderSeries,
            'revenueSeries' => $revenueSeries,
            'statusSeries' => $statusSeries,
            'topServices' => $topServices,
            'chartDays' => $days,
            'ordersInPeriod' => array_sum($counts),
            'revenueInPeriod' => array_sum($revenues),
        ]);
    }
}
