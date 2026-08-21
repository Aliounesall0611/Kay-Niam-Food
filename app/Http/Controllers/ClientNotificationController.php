<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ClientNotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('client.notifications.index', [
            'notifications' => $request->user()->notifications()->latest()->paginate(20),
            'clientUnreadNotifications' => $request->user()->unreadNotifications()->count(),
            'statusLabels' => $this->statusLabels(),
        ]);
    }

    public function open(Request $request, string $notification): RedirectResponse
    {
        $record = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $orderId = data_get($record->data, 'order_id');

        if (! is_string($orderId) || ! Str::isUuid($orderId)) {
            $record->markAsRead();

            return redirect()->route('client.notifications.index')->withErrors(['notification' => 'Cette notification ne pointe vers aucune commande valide.']);
        }

        $order = Order::query()->where('customer_id', $request->user()->id)->find($orderId);
        if (! $order) {
            $record->markAsRead();

            return redirect()->route('client.notifications.index')->withErrors(['notification' => 'Cette commande n’est pas accessible.']);
        }

        $record->markAsRead();

        return redirect()->route('client.orders.show', $order);
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', 'Toutes vos notifications ont été marquées comme lues.');
    }

    public function status(Request $request): JsonResponse
    {
        $latest = $request->user()->unreadNotifications()->latest()->limit(5)->get()->map(fn ($notification): array => [
            'id' => $notification->id,
            'title' => (string) data_get($notification->data, 'title', 'Mise à jour de commande'),
            'reference' => (string) data_get($notification->data, 'reference', ''),
            'status' => (string) data_get($notification->data, 'status', ''),
            'created_at' => $notification->created_at?->toIso8601String(),
        ]);

        return response()->json(['unread_count' => $request->user()->unreadNotifications()->count(), 'notifications' => $latest], headers: ['Cache-Control' => 'no-store, private']);
    }

    private function statusLabels(): array
    {
        return [
            'customer_unreachable' => 'À confirmer', 'validated' => 'Validée', 'preparing' => 'En préparation',
            'ready' => 'Prête', 'handed_over' => 'Remise', 'delivered' => 'Livrée',
            'rejected' => 'Non validée', 'cancelled' => 'Annulée',
        ];
    }
}
