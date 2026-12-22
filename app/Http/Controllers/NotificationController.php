<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(): View
    {
        $notifications = auth()->user()
            ->notifications()
            ->latest()
            ->paginate(20);

        $unreadCount = auth()->user()->unreadNotifications()->count();

        return view('notifications.index', compact('notifications', 'unreadCount'));
    }

    public function markRead(string $notification): RedirectResponse
    {
        $databaseNotification = auth()->user()
            ->notifications()
            ->findOrFail($notification);

        $databaseNotification->markAsRead();

        $url = $databaseNotification->data['url'] ?? route(auth()->user()->dashboardRoute());

        return redirect()->to($url);
    }

    public function markAllRead(): RedirectResponse
    {
        auth()->user()
            ->unreadNotifications()
            ->update(['read_at' => now()]);

        return back();
    }
}
