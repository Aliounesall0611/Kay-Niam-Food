<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DashboardFilterRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __invoke(DashboardFilterRequest $request): View
    {
        $filters = $request->validated();
        $period = $filters['period'] ?? '30';
        [$start, $end, $label] = $this->dateRange($period, $filters);
        $orderRange = fn ($query) => $query->whereBetween('created_at', [$start, $end]);

        $usableOrders = Order::query()->whereBetween('created_at', [$start, $end])
            ->whereNotIn('status', [OrderStatus::Rejected, OrderStatus::Cancelled]);

        $kpis = [
            'orders' => Order::query()->tap($orderRange)->count(),
            'paid_revenue_xof' => (int) Payment::query()->where('status', PaymentStatus::Paid)->whereBetween('paid_at', [$start, $end])->sum('amount_xof'),
            'average_basket_xof' => (int) round((float) (clone $usableOrders)->avg('total_xof')),
            'new_clients' => User::query()->where('role', UserRole::Client)->whereBetween('created_at', [$start, $end])->count(),
        ];

        $statusCounts = Order::query()->tap($orderRange)->selectRaw('status, COUNT(*) AS aggregate')->groupBy('status')->pluck('aggregate', 'status');
        $statusBreakdown = collect(OrderStatus::cases())->map(fn (OrderStatus $status): array => [
            'status' => $status->value,
            'label' => $this->statusLabels()[$status->value],
            'count' => (int) ($statusCounts[$status->value] ?? 0),
        ]);

        $dailyRows = Order::query()->tap($orderRange)
            ->whereNotIn('status', [OrderStatus::Rejected, OrderStatus::Cancelled])
            ->selectRaw('DATE(created_at) AS day, COUNT(*) AS orders, COALESCE(SUM(total_xof), 0) AS amount_xof')
            ->groupByRaw('DATE(created_at)')->orderBy('day')->get()->keyBy('day');
        $dailySeries = $this->dailySeries($start, $end, $dailyRows);

        $topProducts = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereBetween('orders.created_at', [$start, $end])
            ->whereNotIn('orders.status', [OrderStatus::Rejected, OrderStatus::Cancelled])
            ->selectRaw('order_items.product_name, SUM(order_items.quantity) AS quantity, SUM(order_items.total_xof) AS amount_xof')
            ->groupBy('order_items.product_name')->orderByDesc('quantity')->limit(7)->get();

        $paymentCounts = Payment::query()->where('status', PaymentStatus::Paid)->whereBetween('paid_at', [$start, $end])
            ->selectRaw('method, COUNT(*) AS transactions, SUM(amount_xof) AS amount_xof')->groupBy('method')->get()->keyBy(fn ($row) => $row->method->value);
        $paymentMethods = collect(PaymentMethod::cases())->map(fn (PaymentMethod $method): array => [
            'method' => $method->value,
            'label' => $this->paymentMethodLabels()[$method->value],
            'transactions' => (int) ($paymentCounts->get($method->value)?->transactions ?? 0),
            'amount_xof' => (int) ($paymentCounts->get($method->value)?->amount_xof ?? 0),
        ]);

        $recentPayments = Payment::query()->with('order')->latest()->limit(7)->get();
        $recentOrders = Order::query()->latest()->limit(7)->get();

        return view('dashboards.admin', [
            'range' => ['start' => $start, 'end' => $end, 'label' => $label],
            'filters' => ['period' => $period, 'from' => $filters['from'] ?? null, 'to' => $filters['to'] ?? null],
            'kpis' => $kpis, 'statusBreakdown' => $statusBreakdown, 'dailySeries' => $dailySeries,
            'topProducts' => $topProducts, 'paymentMethods' => $paymentMethods,
            'recentPayments' => $recentPayments, 'recentOrders' => $recentOrders,
            'statusLabels' => $this->statusLabels(), 'paymentMethodLabels' => $this->paymentMethodLabels(),
            'paymentStatusLabels' => $this->paymentStatusLabels(),
        ]);
    }

    private function dateRange(string $period, array $filters): array
    {
        $end = $period === 'custom'
            ? CarbonImmutable::createFromFormat('Y-m-d', $filters['to'], 'Africa/Dakar')->endOfDay()
            : CarbonImmutable::now('Africa/Dakar')->endOfDay();
        $start = $period === 'custom'
            ? CarbonImmutable::createFromFormat('Y-m-d', $filters['from'], 'Africa/Dakar')->startOfDay()
            : $end->subDays(((int) $period) - 1)->startOfDay();

        return [$start, $end, $start->translatedFormat('d M Y').' – '.$end->translatedFormat('d M Y')];
    }

    private function dailySeries(CarbonImmutable $start, CarbonImmutable $end, Collection $rows): Collection
    {
        $maxOrders = max(1, (int) $rows->max('orders'));

        return collect(CarbonPeriod::create($start->startOfDay(), $end->startOfDay()))->map(function ($date) use ($rows, $maxOrders): array {
            $key = $date->format('Y-m-d');
            $row = $rows->get($key);
            $orders = (int) ($row?->orders ?? 0);

            return [
                'date' => $key, 'label' => $date->translatedFormat('d M'), 'orders' => $orders,
                'amount_xof' => (int) ($row?->amount_xof ?? 0),
                'height_percent' => (int) round(($orders / $maxOrders) * 100),
            ];
        });
    }

    private function statusLabels(): array
    {
        return [
            'pending_validation' => 'En attente', 'customer_unreachable' => 'Client injoignable', 'validated' => 'Validée',
            'preparing' => 'En préparation', 'ready' => 'Prête', 'handed_over' => 'Remise', 'delivered' => 'Livrée',
            'rejected' => 'Rejetée', 'cancelled' => 'Annulée',
        ];
    }

    private function paymentMethodLabels(): array
    {
        return ['cash' => 'Espèces', 'mobile_money' => 'Mobile Money', 'bank_card' => 'Carte bancaire', 'manual_transfer' => 'Virement manuel'];
    }

    private function paymentStatusLabels(): array
    {
        return ['unpaid' => 'Non payé', 'pending' => 'En attente', 'paid' => 'Payé', 'failed' => 'Échoué', 'cancelled' => 'Annulé', 'refunded' => 'Remboursé'];
    }
}
