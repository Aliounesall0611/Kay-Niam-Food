<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    private const ACTIONS = ['cash_payment.recorded', 'customer.activated', 'customer.deactivated', 'order.status_changed'];

    public function index(Request $request): View
    {
        $v = $request->validate(['action' => ['nullable', Rule::in(self::ACTIONS)], 'search' => ['nullable', 'string', 'max:100'], 'from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from']]);
        $search = trim((string) ($v['search'] ?? ''));
        $logs = ActivityLog::query()->with('user')->when($v['action'] ?? null, fn (Builder $q, $a) => $q->where('action', $a))->when($v['from'] ?? null, fn (Builder $q, $d) => $q->whereDate('created_at', '>=', $d))->when($v['to'] ?? null, fn (Builder $q, $d) => $q->whereDate('created_at', '<=', $d))->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $n) => $n->whereLike('ip_address', "%{$search}%", caseSensitive: false)->orWhereLike('subject_id', "%{$search}%", caseSensitive: false)->orWhereHas('user', fn (Builder $u) => $u->whereLike('name', "%{$search}%", caseSensitive: false))))->latest()->paginate(25)->withQueryString();

        return view('admin.activity-logs.index', ['logs' => $logs, 'filters' => array_merge($v, ['search' => $search]), 'actions' => self::ACTIONS]);
    }

    public function show(ActivityLog $activityLog): View
    {
        $activityLog->load('user');

        return view('admin.activity-logs.show', ['log' => $activityLog, 'actionLabels' => $this->labels(), 'safeOldValues' => $this->redact($activityLog->old_values ?? []), 'safeNewValues' => $this->redact($activityLog->new_values ?? [])]);
    }

    private function labels(): array
    {
        return ['cash_payment.recorded' => 'Paiement espèces enregistré', 'customer.activated' => 'Compte client activé', 'customer.deactivated' => 'Compte client désactivé', 'order.status_changed' => 'État de commande modifié'];
    }

    private function redact(array $values): array
    {
        foreach ($values as $key => $value) {
            if (preg_match('/password|token|secret|authorization|provider_payload|idempotency/i', (string) $key)) {
                $values[$key] = '[MASQUÉ]';
            } elseif (is_array($value)) {
                $values[$key] = $this->redact($value);
            }
        }

return $values;
    }
}
