@extends('layouts.app')
@section('title', 'Pilotage — Kaay Niam Food')
@section('content')
@php
    $money = static fn ($amount) => number_format((int) $amount, 0, ',', ' ').' F';
    $enumValue = static fn ($value) => $value instanceof \BackedEnum ? $value->value : (string) $value;
    $period = (string) data_get($filters, 'period', '30');
    $statusTotal = max(1, (int) collect($statusBreakdown)->sum('count'));
    $paymentTotal = max(1, (int) collect($paymentMethods)->sum('amount_xof'));
@endphp
<section class="admin-dashboard">
    <header class="admin-command-header"><div class="container py-4 py-lg-5">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
            <div><p class="admin-eyebrow mb-2">Carnet de bord • {{ data_get($range, 'label', 'Activité récente') }}</p><h1 class="admin-dashboard-title mb-2">Le service,<br><span>en un regard.</span></h1><p class="admin-dashboard-intro mb-0">Commandes, encaissements et produits qui font vivre Kaay Niam Food.</p></div>
            <div class="admin-range-ticket" aria-label="Période analysée"><small>Du</small><strong>{{ data_get($range, 'start')?->format('d/m/Y') }}</strong><span aria-hidden="true"></span><small>Au</small><strong>{{ data_get($range, 'end')?->format('d/m/Y') }}</strong></div>
        </div><div class="mt-4">@include('admin.partials.nav')</div>
    </div></header>
    <div class="container py-4 py-lg-5">
        <form class="admin-period-filter mb-4" method="GET" action="{{ route('admin.dashboard') }}"><fieldset><legend class="visually-hidden">Choisir la période des statistiques</legend><div class="d-flex flex-wrap align-items-end gap-2 gap-lg-3">
            <div class="period-presets" aria-label="Périodes rapides">@foreach(['7' => '7 jours', '30' => '30 jours', '90' => '90 jours'] as $value => $label)<button class="period-preset {{ $period === $value ? 'active' : '' }}" type="submit" name="period" value="{{ $value }}" aria-pressed="{{ $period === $value ? 'true' : 'false' }}">{{ $label }}</button>@endforeach</div>
            <span class="filter-divider" aria-hidden="true"></span><div><label class="form-label" for="from">Du</label><input class="form-control" id="from" name="from" type="date" value="{{ data_get($filters, 'from') }}"></div><div><label class="form-label" for="to">Au</label><input class="form-control" id="to" name="to" type="date" value="{{ data_get($filters, 'to') }}"></div><button class="btn btn-kn filter-submit" type="submit">Appliquer</button>
        </div></fieldset></form>

        <section aria-labelledby="kpi-heading" class="mb-4 mb-lg-5"><h2 class="visually-hidden" id="kpi-heading">Indicateurs clés</h2><div class="admin-kpi-strip">
            <article class="admin-kpi"><span>Commandes reçues</span><strong>{{ number_format((int) data_get($kpis, 'orders', 0), 0, ',', ' ') }}</strong><small>sur la période</small></article>
            <article class="admin-kpi admin-kpi--revenue"><span>Chiffre encaissé</span><strong>{{ $money(data_get($kpis, 'paid_revenue_xof', 0)) }}</strong><small>paiements confirmés</small></article>
            <article class="admin-kpi"><span>Panier moyen</span><strong>{{ $money(data_get($kpis, 'average_basket_xof', 0)) }}</strong><small>commandes exploitables</small></article>
            <article class="admin-kpi"><span>Nouveaux clients</span><strong>{{ number_format((int) data_get($kpis, 'new_clients', 0), 0, ',', ' ') }}</strong><small>comptes créés</small></article>
        </div></section>

        <div class="row g-4 mb-4 mb-lg-5"><div class="col-xl-8"><section class="admin-ledger-panel admin-activity-panel h-100" aria-labelledby="activity-heading">
            <header class="ledger-heading"><div><p class="ledger-kicker">Rythme quotidien</p><h2 id="activity-heading">Activité des commandes</h2></div><span>{{ data_get($range, 'label') }}</span></header>
            @if(collect($dailySeries)->isNotEmpty())<div class="activity-chart" role="img" aria-label="Histogramme des commandes quotidiennes">@foreach($dailySeries as $day)<div class="activity-day" tabindex="0" aria-label="{{ data_get($day, 'label') }} : {{ data_get($day, 'orders', 0) }} commande(s), {{ $money(data_get($day, 'amount_xof', 0)) }}"><div class="activity-value"><strong>{{ data_get($day, 'orders', 0) }}</strong><small>{{ $money(data_get($day, 'amount_xof', 0)) }}</small></div><div class="activity-track"><span style="--bar-height: {{ max(3, min(100, (int) data_get($day, 'height_percent', 0))) }}%"></span></div><time datetime="{{ data_get($day, 'date') }}">{{ data_get($day, 'label') }}</time></div>@endforeach</div>
            @else <div class="ledger-empty"><span aria-hidden="true">—</span><h3>Aucune activité à tracer</h3><p>Les futures commandes dessineront ici le rythme du service.</p></div> @endif
        </section></div><div class="col-xl-4"><section class="admin-ledger-panel h-100" aria-labelledby="status-heading">
            <header class="ledger-heading"><div><p class="ledger-kicker">Flux de production</p><h2 id="status-heading">Commandes par statut</h2></div></header>
            @forelse($statusBreakdown as $item)@php $status = (string) data_get($item, 'status'); $count = (int) data_get($item, 'count', 0); $percent = (int) round(($count / $statusTotal) * 100); @endphp<div class="status-ledger-row"><div><span class="status-marker status-marker--{{ $status }}" aria-hidden="true"></span><span>{{ data_get($statusLabels, $status, str_replace('_', ' ', $status)) }}</span><strong>{{ $count }}</strong></div><div class="status-progress" role="progressbar" aria-label="{{ data_get($statusLabels, $status, $status) }}" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100"><span class="status-progress--{{ $status }}" style="--progress: {{ $percent }}%"></span></div></div>
            @empty <div class="ledger-empty ledger-empty--compact"><span aria-hidden="true">—</span><h3>Aucun statut</h3><p>La répartition apparaîtra avec les premières commandes.</p></div> @endforelse
        </section></div></div>

        <div class="row g-4 mb-4 mb-lg-5"><div class="col-lg-7"><section class="admin-ledger-panel h-100" aria-labelledby="products-heading">
            <header class="ledger-heading"><div><p class="ledger-kicker">Favoris du comptoir</p><h2 id="products-heading">Produits les plus vendus</h2></div><a href="{{ route('admin.products.index') }}">Gérer <span aria-hidden="true">→</span></a></header>
            @forelse($topProducts as $product)<article class="ranked-product"><span class="ranked-product__rank">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><div><h3>{{ data_get($product, 'product_name', 'Produit') }}</h3><small>{{ number_format((int) data_get($product, 'quantity', 0), 0, ',', ' ') }} vendu(s)</small></div><strong>{{ $money(data_get($product, 'amount_xof', 0)) }}</strong></article>
            @empty <div class="ledger-empty"><span aria-hidden="true">01</span><h3>Le classement attend son premier service</h3><p>Les ventes seront agrégées ici.</p></div> @endforelse
        </section></div><div class="col-lg-5"><section class="admin-ledger-panel h-100" aria-labelledby="methods-heading">
            <header class="ledger-heading"><div><p class="ledger-kicker">Encaissements</p><h2 id="methods-heading">Méthodes de paiement</h2></div></header>
            @forelse($paymentMethods as $method)@php $methodValue = $enumValue(data_get($method, 'method', '')); $percent = (int) round(((int) data_get($method, 'amount_xof', 0) / $paymentTotal) * 100); @endphp<div class="payment-method-row"><div><span>{{ data_get($paymentMethodLabels, $methodValue, str_replace('_', ' ', $methodValue)) }}</span><strong>{{ $money(data_get($method, 'amount_xof', 0)) }}</strong></div><div class="payment-method-meter"><span style="--progress: {{ $percent }}%"></span></div><small>{{ data_get($method, 'transactions', 0) }} paiement(s) • {{ $percent }} %</small></div>
            @empty <div class="ledger-empty ledger-empty--compact"><span aria-hidden="true">F</span><h3>Aucun encaissement</h3><p>Les moyens utilisés seront comparés ici.</p></div> @endforelse
        </section></div></div>

        <div class="row g-4"><div class="col-xl-7"><section class="admin-ledger-panel" aria-labelledby="recent-orders-heading">
            <header class="ledger-heading"><div><p class="ledger-kicker">Dernières entrées</p><h2 id="recent-orders-heading">Commandes récentes</h2></div><a href="{{ route('secretary.orders.index') }}">Ouvrir la file <span aria-hidden="true">→</span></a></header>
            @forelse($recentOrders as $order)@php $orderStatus = $enumValue($order->status); @endphp<article class="admin-recent-row"><time datetime="{{ $order->created_at->toIso8601String() }}"><strong>{{ $order->created_at->format('H:i') }}</strong><small>{{ $order->created_at->format('d/m') }}</small></time><div><a href="{{ route('secretary.orders.show', $order) }}">{{ $order->reference }}</a><small>{{ $order->customer_name }}</small></div><span class="order-status order-status--{{ $orderStatus }}">{{ data_get($statusLabels, $orderStatus, str_replace('_', ' ', $orderStatus)) }}</span><strong>{{ $money($order->total_xof) }}</strong></article>
            @empty <div class="ledger-empty"><span aria-hidden="true">№</span><h3>Aucune commande récente</h3><p>Les prochains tickets apparaîtront ici.</p></div> @endforelse
        </section></div><div class="col-xl-5"><section class="admin-ledger-panel" aria-labelledby="recent-payments-heading">
            <header class="ledger-heading"><div><p class="ledger-kicker">Journal de caisse</p><h2 id="recent-payments-heading">Derniers paiements</h2></div></header>
            @forelse($recentPayments as $payment)@php $paymentStatus = $enumValue($payment->status); $paymentMethod = $enumValue($payment->method); @endphp<article class="payment-entry"><span class="payment-entry__mark payment-entry__mark--{{ $paymentStatus }}" aria-hidden="true"></span><div><strong>{{ $payment->order?->reference ?? 'Commande indisponible' }}</strong><small>{{ data_get($paymentMethodLabels, $paymentMethod, str_replace('_', ' ', $paymentMethod)) }} • {{ $payment->created_at->format('d/m H:i') }}</small></div><div><strong>{{ $money($payment->amount_xof) }}</strong><small>{{ data_get($paymentStatusLabels, $paymentStatus, str_replace('_', ' ', $paymentStatus)) }}</small></div></article>
            @empty <div class="ledger-empty ledger-empty--compact"><span aria-hidden="true">F</span><h3>Aucun paiement récent</h3><p>Le journal de caisse est à jour.</p></div> @endforelse
        </section></div></div>
    </div>
</section>
@endsection
