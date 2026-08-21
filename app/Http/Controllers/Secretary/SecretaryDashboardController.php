<?php

namespace App\Http\Controllers\Secretary;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\View\View;

class SecretaryDashboardController extends Controller
{
    public function __invoke(): View
    {
        $counts = Order::query()->selectRaw('status, COUNT(*) AS aggregate')->groupBy('status')->pluck('aggregate', 'status');
        $metrics = collect([
            OrderStatus::PendingValidation->value,
            OrderStatus::Validated->value,
            OrderStatus::Preparing->value,
            OrderStatus::Ready->value,
        ])->mapWithKeys(fn (string $status): array => [$status => (int) ($counts[$status] ?? 0)]);

        $recentOrders = Order::query()
            ->whereIn('status', [OrderStatus::PendingValidation, OrderStatus::CustomerUnreachable, OrderStatus::Validated, OrderStatus::Preparing, OrderStatus::Ready])
            ->orderByRaw("CASE WHEN status = 'pending_validation' THEN 0 ELSE 1 END")
            ->oldest()
            ->limit(8)
            ->get();

        return view('dashboards.secretary', compact('metrics', 'recentOrders'));
    }
}
