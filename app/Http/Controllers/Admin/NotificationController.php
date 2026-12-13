<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function readOrder(Order $order): RedirectResponse
    {
        if (! $order->read_at) {
            $order->forceFill(['read_at' => now()])->save();
        }

        return redirect()->route('admin.orders.show', $order);
    }

    public function readMessage(ContactMessage $message): RedirectResponse
    {
        if (! $message->is_read) {
            $message->update(['is_read' => true]);
        }

        return redirect()->route('admin.messages.index');
    }

    public function readAll(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->canAccessAdminModule('orders')) {
            Order::whereNull('read_at')->update(['read_at' => now()]);
        }
        if ($user->canAccessAdminModule('messages')) {
            ContactMessage::where('is_read', false)->update(['is_read' => true]);
        }

        return back()->with('status', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
