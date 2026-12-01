<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\Service;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'orderCount' => Order::count(),
            'newOrders' => Order::where('status', 'diterima')->count(),
            'revenue' => (int) Order::where('status', 'selesai')->sum('total'),
            'serviceCount' => Service::count(),
            'unreadMessages' => ContactMessage::where('is_read', false)->count(),
            'latestOrders' => Order::latest()->limit(8)->get(),
        ]);
    }
}
