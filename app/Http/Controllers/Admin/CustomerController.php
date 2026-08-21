<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CustomerStatusRequest;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $v = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'active' => ['nullable', 'in:0,1']]);
        $search = trim((string) ($v['search'] ?? ''));
        $base = User::query()->where('role', UserRole::Client);
        $customers = (clone $base)->withCount('orders')->withSum(['orders as spent_xof' => fn (Builder $q) => $q->where('payment_status', PaymentStatus::Paid)], 'total_xof')->when(isset($v['active']), fn (Builder $q) => $q->where('is_active', (bool) $v['active']))->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $n) => $n->whereLike('name', "%{$search}%", caseSensitive: false)->orWhereLike('phone', "%{$search}%", caseSensitive: false)->orWhereLike('email', "%{$search}%", caseSensitive: false)))->latest()->paginate(20)->withQueryString();

        return view('admin.customers.index', ['customers' => $customers, 'filters' => ['search' => $search, 'active' => $v['active'] ?? null], 'metrics' => ['total' => (clone $base)->count(), 'active' => (clone $base)->where('is_active', true)->count(), 'inactive' => (clone $base)->where('is_active', false)->count()]]);
    }

    public function show(User $customer): View
    {
        $this->clientOnly($customer);
        $orders = $customer->orders()->latest()->paginate(10);

        return view('admin.customers.show', ['customer' => $customer, 'orders' => $orders, 'customerMetrics' => ['orders' => $customer->orders()->count(), 'spent_xof' => (int) $customer->orders()->where('payment_status', PaymentStatus::Paid)->sum('total_xof'), 'last_order_at' => $customer->orders()->max('created_at')]]);
    }

    public function status(CustomerStatusRequest $request, User $customer): RedirectResponse
    {
        $this->clientOnly($customer);
        $v = $request->validated();
        DB::transaction(function () use ($request, $customer, $v) {
            $locked = User::query()->whereKey($customer->id)->where('role', UserRole::Client)->lockForUpdate()->firstOrFail();
            if ($locked->is_active !== (bool) $v['expected_active']) {
                throw ValidationException::withMessages(['is_active' => 'Ce compte a déjà été modifié. Rechargez la page.']);
            } $old = $locked->is_active;
            $locked->update(['is_active' => (bool) $v['is_active']]);
            ActivityLog::create(['user_id' => $request->user()->id, 'action' => $v['is_active'] ? 'customer.activated' : 'customer.deactivated', 'subject_type' => User::class, 'subject_id' => $locked->id, 'old_values' => ['is_active' => $old], 'new_values' => ['is_active' => (bool) $v['is_active'], 'reason' => $v['reason']], 'ip_address' => $request->ip()]);
        });

        return back()->with('success', 'État du compte client mis à jour.');
    }

    private function clientOnly(User $customer): void
    {
        abort_unless($customer->role === UserRole::Client,404);
    }
}
