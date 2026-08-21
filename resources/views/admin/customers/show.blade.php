@extends('layouts.app')
@section('title', $customer->name.' — Dossier client')
@section('content')
@php
    $money = static fn ($amount) => number_format((int) $amount, 0, ',', ' ').' F';
    $enumValue = static fn ($value) => $value instanceof \BackedEnum ? $value->value : (string) $value;
    $statusLabels = ['pending_validation' => 'En attente', 'customer_unreachable' => 'Injoignable', 'validated' => 'Validée', 'preparing' => 'En préparation', 'ready' => 'Prête', 'handed_over' => 'Remise', 'delivered' => 'Livrée', 'rejected' => 'Rejetée', 'cancelled' => 'Annulée'];
@endphp
<section class="trust-register">
    <header class="trust-register__header trust-register__header--compact"><div class="container py-4">
        <a class="trust-back" href="{{ route('admin.customers.index') }}">← Retour au registre</a>
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mt-3"><div><p class="trust-kicker mb-1">Dossier client</p><h1 class="trust-detail-title mb-1">{{ $customer->name }}</h1><p class="trust-intro mb-0">Compte créé le {{ $customer->created_at->format('d/m/Y à H:i') }}</p></div><span class="trust-state trust-state--{{ $customer->is_active ? 'active' : 'inactive' }} trust-state--large">{{ $customer->is_active ? 'Compte actif' : 'Compte suspendu' }}</span></div>
        <div class="mt-4">@include('admin.partials.nav')</div>
    </div></header>
    <div class="container py-4 py-lg-5">
        <div class="row g-4">
            <div class="col-lg-8">
                <section class="customer-record mb-4" aria-labelledby="identity-title">
                    <header><p class="trust-kicker mb-1">Identité vérifiable</p><h2 class="h4 fw-bold mb-0" id="identity-title">Coordonnées du client</h2></header>
                    <dl class="customer-facts"><div><dt>Nom complet</dt><dd>{{ $customer->name }}</dd></div><div><dt>Téléphone</dt><dd><a href="tel:{{ $customer->phone }}">{{ $customer->phone }}</a></dd></div><div><dt>Adresse e-mail</dt><dd>{{ $customer->email ?: 'Non renseignée' }}</dd></div><div><dt>Identifiant du dossier</dt><dd class="font-monospace">{{ $customer->id }}</dd></div></dl>
                </section>
                <section class="trust-ledger" aria-labelledby="orders-title">
                    <header><div><p class="trust-kicker mb-1">Historique commercial</p><h2 class="h4 fw-bold mb-0" id="orders-title">Commandes du client</h2></div><span>{{ number_format((int) $orders->total(), 0, ',', ' ') }} commande(s)</span></header>
                    <div class="customer-order-labels" aria-hidden="true"><span>Référence</span><span>Date</span><span>Statut</span><span>Total</span></div>
                    @forelse($orders as $order)@php $status = $enumValue($order->status); @endphp
                        <article class="customer-order-row"><div data-label="Référence"><strong>{{ $order->reference }}</strong></div><div data-label="Date"><time datetime="{{ $order->created_at->toIso8601String() }}">{{ $order->created_at->format('d/m/Y H:i') }}</time></div><div data-label="Statut"><span class="order-status order-status--{{ $status }}">{{ $statusLabels[$status] ?? ucfirst(str_replace('_', ' ', $status)) }}</span></div><div data-label="Total"><strong>{{ $money($order->total_xof) }}</strong></div></article>
                    @empty<div class="trust-empty trust-empty--small"><h3>Aucune commande</h3><p>Ce client n’a pas encore passé de commande.</p></div>@endforelse
                </section>
                @if($orders->hasPages())<nav class="mt-4" aria-label="Pagination des commandes">{{ $orders->withQueryString()->links() }}</nav>@endif
            </div>
            <aside class="col-lg-4">
                <section class="customer-scorecard mb-4" aria-label="Synthèse client"><p class="trust-kicker mb-3">Synthèse du dossier</p><div><span>Commandes</span><strong>{{ number_format((int) data_get($customerMetrics, 'orders', 0), 0, ',', ' ') }}</strong></div><div><span>Dépenses</span><strong>{{ $money(data_get($customerMetrics, 'spent_xof', 0)) }}</strong></div><div><span>Dernière commande</span><strong class="fs-6">{{ data_get($customerMetrics, 'last_order_at') ? \Illuminate\Support\Carbon::parse(data_get($customerMetrics, 'last_order_at'))->format('d/m/Y H:i') : 'Aucune' }}</strong></div></section>
                <section class="status-decision {{ $customer->is_active ? 'is-danger' : 'is-safe' }}" aria-labelledby="status-title">
                    <p class="trust-kicker mb-1">Action sensible</p><h2 class="h5 fw-bold" id="status-title">{{ $customer->is_active ? 'Suspendre ce compte' : 'Réactiver ce compte' }}</h2>
                    <p>{{ $customer->is_active ? 'Le client ne pourra plus se connecter ni commander. Cette action sera inscrite au journal de sécurité.' : 'Le client retrouvera l’accès à son compte et pourra commander de nouveau.' }}</p>
                    <form method="POST" action="{{ route('admin.customers.status', $customer) }}">@csrf @method('PATCH')
                        <input type="hidden" name="is_active" value="{{ $customer->is_active ? '0' : '1' }}">
                        <input type="hidden" name="expected_active" value="{{ $customer->is_active ? '1' : '0' }}">
                        <div class="mb-3"><label class="form-label" for="reason">Motif de la décision</label><textarea class="form-control" id="reason" name="reason" rows="4" maxlength="500" required placeholder="Expliquez précisément la raison…">{{ old('reason') }}</textarea><div class="form-text">Obligatoire • conservé dans le journal.</div></div>
                        <button class="btn {{ $customer->is_active ? 'btn-danger' : 'btn-kn' }} w-100" type="submit">{{ $customer->is_active ? 'Confirmer la suspension' : 'Confirmer la réactivation' }}</button>
                    </form>
                </section>
            </aside>
        </div>
    </div>
</section>
@endsection
