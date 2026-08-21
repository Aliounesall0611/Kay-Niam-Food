<?php

namespace App\Http\Controllers\Secretary;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Secretary\TransitionOrderRequest;
use App\Models\Order;
use App\Services\OrderWorkflowService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
            'search' => ['nullable', 'string', 'min:3', 'max:80'],
        ]);
        $search = trim((string) ($validated['search'] ?? ''));

        $orders = Order::query()
            ->when($validated['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $nested) use ($search): void {
                    $nested->whereLike('reference', "{$search}%", caseSensitive: false)
                        ->orWhereLike('customer_name', "{$search}%", caseSensitive: false)
                        ->orWhereLike('customer_phone', "{$search}%", caseSensitive: false);
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $counts = Order::query()->selectRaw('status, COUNT(*) AS aggregate')->groupBy('status')->pluck('aggregate', 'status');
        $metrics = collect(OrderStatus::cases())->mapWithKeys(fn (OrderStatus $status): array => [$status->value => (int) ($counts[$status->value] ?? 0)]);

        return view('secretary.orders.index', [
            'orders' => $orders,
            'statuses' => OrderStatus::cases(),
            'filters' => ['status' => $validated['status'] ?? null, 'search' => $search],
            'metrics' => $metrics,
        ]);
    }

    public function show(Order $order, OrderWorkflowService $workflow): View
    {
        $order->load(['items.options', 'statusHistory.changedBy', 'customer', 'payments.recorder']);
        $paidAmount = (int) $order->payments->where('status', PaymentStatus::Paid)->sum('amount_xof');
        $canRecordCashPayment = $order->payment_status !== PaymentStatus::Paid
            && in_array($order->status, [OrderStatus::Validated, OrderStatus::Preparing, OrderStatus::Ready, OrderStatus::HandedOver], true);
        $cashPaymentToken = null;
        if ($canRecordCashPayment) {
            $cashPaymentToken = (string) Str::uuid();
            session()->put("cash_payment_tokens.{$order->id}", $cashPaymentToken);
        }

        return view('secretary.orders.show', [
            'order' => $order,
            'allowedTransitions' => $workflow->allowedTransitions($order->status),
            'statusLabels' => $this->statusLabels(),
            'paymentSummary' => [
                'paid_xof' => $paidAmount,
                'remaining_xof' => max(0, $order->total_xof - $paidAmount),
                'latest' => $order->payments->sortByDesc('created_at')->first(),
            ],
            'canRecordCashPayment' => $canRecordCashPayment,
            'cashPaymentToken' => $cashPaymentToken,
        ]);
    }

    public function transition(TransitionOrderRequest $request, Order $order, OrderWorkflowService $workflow): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($request, $order, $workflow, $validated): void {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status->value !== $validated['expected_status']) {
                throw ValidationException::withMessages(['status' => 'La commande a déjà été modifiée. Rechargez la page avant de continuer.']);
            }

            $workflow->transition(
                $locked,
                OrderStatus::from($validated['status']),
                $request->user(),
                $validated['reason'] ?? null,
                $validated['notes'] ?? null,
                $request->ip(),
            );
        });

        return redirect()->route('secretary.orders.show', $order)->with('success', 'L’état de la commande a été mis à jour.');
    }

    private function statusLabels(): array
    {
        return [
            'pending_validation' => 'En attente de validation', 'customer_unreachable' => 'Client injoignable',
            'validated' => 'Validée', 'preparing' => 'En préparation', 'ready' => 'Prête',
            'handed_over' => 'Remise au client', 'delivered' => 'Livrée', 'rejected' => 'Rejetée', 'cancelled' => 'Annulée',
        ];
    }
}
