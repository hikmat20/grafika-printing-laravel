<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $read = (string) $request->query('read', '');
        $perPage = min(100, max(5, (int) $request->query('per_page', 20)));

        $messages = ContactMessage::query()
            ->when($read !== '', fn ($query) => $query->where('is_read', $read === '1'))
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.$q.'%';
                $query->where(function ($inner) use ($like) {
                    $inner->where('name', 'like', $like)
                        ->orWhere('subject', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('message', 'like', $like);
                });
            })
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.messages', [
            'messages' => $messages,
            'q' => $q,
            'read' => $read,
            'perPage' => $perPage,
            'unreadCount' => ContactMessage::where('is_read', false)->count(),
            'totalCount' => ContactMessage::count(),
        ]);
    }

    public function update(ContactMessage $message): RedirectResponse
    {
        $message->update(['is_read' => ! $message->is_read]);

        return back();
    }

    public function markAllRead(): RedirectResponse
    {
        ContactMessage::where('is_read', false)->update(['is_read' => true]);

        return back()->with('status', 'Semua pesan ditandai sudah dibaca.');
    }

    public function destroy(ContactMessage $message): RedirectResponse
    {
        $message->delete();

        return back()->with('status', 'Pesan dihapus.');
    }
}
