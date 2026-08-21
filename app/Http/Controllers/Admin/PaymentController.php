<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PaymentFilterRequest;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(PaymentFilterRequest $request): View
    {
        $filters = $request->validated();
        $search = trim((string) ($filters['search'] ?? ''));
        $query = Payment::query()
            ->when($filters['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->when($filters['method'] ?? null, fn (Builder $query, string $method): Builder => $query->where('method', $method))
            ->when($filters['from'] ?? null, fn (Builder $query, string $from): Builder => $query->where('created_at', '>=', CarbonImmutable::createFromFormat('Y-m-d', $from, 'Africa/Dakar')->startOfDay()))
            ->when($filters['to'] ?? null, fn (Builder $query, string $to): Builder => $query->where('created_at', '<=', CarbonImmutable::createFromFormat('Y-m-d', $to, 'Africa/Dakar')->endOfDay()))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $nested) use ($search): void {
                    $nested->whereLike('transaction_reference', "{$search}%", caseSensitive: false)
                        ->orWhereHas('order', fn (Builder $order): Builder => $order->whereLike('reference', "{$search}%", caseSensitive: false));
                });
            });

        $summary = (clone $query)->reorder()->selectRaw(
            'COUNT(*) AS transactions, COALESCE(SUM(CASE WHEN status = ? THEN amount_xof ELSE 0 END), 0) AS paid_xof, COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) AS pending, COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) AS failed',
            [PaymentStatus::Paid->value, PaymentStatus::Pending->value, PaymentStatus::Failed->value]
        )->firstOrFail();
        $metrics = [
            'transactions' => (int) $summary->transactions,
            'paid_xof' => (int) $summary->paid_xof,
            'pending' => (int) $summary->pending,
            'failed' => (int) $summary->failed,
        ];

        return view('admin.payments.index', [
            'payments' => $query->with(['order', 'recorder'])->latest()->paginate(20)->withQueryString(),
            'filters' => array_merge($filters, ['search' => $search]),
            'statuses' => PaymentStatus::cases(), 'methods' => PaymentMethod::cases(), 'metrics' => $metrics,
            'methodLabels' => $this->methodLabels(), 'statusLabels' => $this->statusLabels(),
        ]);
    }

    public function show(Payment $payment): View
    {
        $payment->load(['order.customer', 'recorder']);

        return view('admin.payments.show', ['payment' => $payment, 'methodLabels' => $this->methodLabels(), 'statusLabels' => $this->statusLabels()]);
    }

    private function methodLabels(): array
    {
        return ['cash' => 'Espèces', 'mobile_money' => 'Mobile Money', 'bank_card' => 'Carte bancaire', 'manual_transfer' => 'Virement manuel'];
    }

    private function statusLabels(): array
    {
        return ['unpaid' => 'Non payé', 'pending' => 'En attente', 'paid' => 'Payé', 'failed' => 'Échoué', 'cancelled' => 'Annulé', 'refunded' => 'Remboursé'];
    }
}
