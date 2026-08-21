<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ClientOrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = Order::where('customer_id', $request->user()->id)->latest()->paginate(10);

        return view('client.orders.index', compact('orders'));
    }

    public function show(Request $request, Order $order): View
    {
        abort_unless($order->customer_id === $request->user()->id, 403);
        $order->load(['items.options', 'statusHistory']);

        return view('client.orders.show', ['order' => $order, 'canCancel' => $order->status === OrderStatus::PendingValidation]);
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->customer_id === $request->user()->id, 403);

        DB::transaction(function () use ($request, $order): void {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === OrderStatus::PendingValidation, 422, 'Cette commande ne peut plus être annulée.');
            $locked->update(['status' => OrderStatus::Cancelled, 'closure_reason' => 'Annulée par le client avant validation.']);
            $locked->statusHistory()->create([
                'changed_by' => $request->user()->id, 'old_status' => OrderStatus::PendingValidation,
                'new_status' => OrderStatus::Cancelled, 'reason' => 'Annulée par le client avant validation.',
            ]);
        });

        return redirect()->route('client.orders.show', $order)->with('success', 'La commande a été annulée.');
    }
}
