<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('staff.notifications.index', [
            'notifications' => $request->user()->notifications()->latest()->paginate(20),
            'staffUnreadNotifications' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function open(Request $request, string $notification): RedirectResponse
    {
        $notificationRecord = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $orderId = data_get($notificationRecord->data, 'order_id');

        if (! is_string($orderId) || ! Str::isUuid($orderId)) {
            $notificationRecord->markAsRead();

            return redirect()->route('staff.notifications.index')->withErrors(['notification' => 'Cette notification ne pointe vers aucune commande valide.']);
        }

        $order = Order::query()->find($orderId);
        if (! $order) {
            $notificationRecord->markAsRead();

            return redirect()->route('staff.notifications.index')->withErrors(['notification' => 'Cette commande n’existe plus.']);
        }

        $notificationRecord->markAsRead();

        return redirect()->route('secretary.orders.show', $order);
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', 'Toutes les notifications ont été marquées comme lues.');
    }

    public function status(Request $request): JsonResponse
    {
        $latest = $request->user()->unreadNotifications()->latest()->limit(5)->get()->map(fn ($notification): array => [
            'id' => $notification->id,
            'title' => (string) data_get($notification->data, 'title', 'Nouvelle notification'),
            'reference' => (string) data_get($notification->data, 'reference', ''),
            'created_at' => $notification->created_at?->toIso8601String(),
        ]);

        return response()->json([
            'unread_count' => $request->user()->unreadNotifications()->count(),
            'notifications' => $latest,
        ], headers: ['Cache-Control' => 'no-store, private']);
    }
}
