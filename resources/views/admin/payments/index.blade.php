@extends('layouts.app')
@section('title', 'Registre des paiements — Administration')
@section('content')
@php
    $money = static fn ($amount) => number_format((int) $amount, 0, ',', ' ').' F';
    $enumValue = static fn ($value) => $value instanceof \BackedEnum ? $value->value : (string) $value;
@endphp
<section class="admin-dashboard payment-ledger-page">
    <header class="admin-command-header"><div class="container py-4 py-lg-5">
        <p class="admin-eyebrow mb-2">Contrôle de caisse</p>
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3"><div><h1 class="payment-ledger-title mb-2">Chaque franc.<br><span>Chaque trace.</span></h1><p class="admin-dashboard-intro mb-0">Le registre vérifiable des encaissements Kaay Niam Food.</p></div><div class="ledger-seal"><span>Journal</span><strong>{{ now()->format('d·m·Y') }}</strong><small>accès administrateur</small></div></div>
        <div class="mt-4">@include('admin.partials.nav')</div>
    </div></header>

    <div class="container py-4 py-lg-5">
        <section class="payment-metrics mb-4" aria-label="Indicateurs des paiements">
            <article><span>Total encaissé</span><strong>{{ $money(data_get($metrics, 'paid_xof', 0)) }}</strong><small>{{ number_format((int) data_get($metrics, 'transactions', 0), 0, ',', ' ') }} transaction(s) au registre</small></article>
            <article><span>En attente</span><strong>{{ number_format((int) data_get($metrics, 'pending', 0), 0, ',', ' ') }}</strong><small>opération(s) à suivre</small></article>
            <article><span>Échecs</span><strong>{{ number_format((int) data_get($metrics, 'failed', 0), 0, ',', ' ') }}</strong><small>à contrôler dans le journal</small></article>
        </section>

        <form class="payment-filters mb-4" method="GET" action="{{ route('admin.payments.index') }}">
            <div class="payment-filters__heading"><div><p class="ledger-kicker mb-1">Recherche ciblée</p><h2 class="h5 fw-bold mb-0">Filtrer le registre</h2></div><a href="{{ route('admin.payments.index') }}">Réinitialiser</a></div>
            <div class="row g-3 align-items-end">
                <div class="col-lg-4"><label class="form-label" for="search">Référence ou commande</label><input class="form-control" id="search" name="search" type="search" maxlength="100" value="{{ data_get($filters, 'search') }}" placeholder="Ex. PAY-2026 ou KNF-"></div>
                <div class="col-sm-6 col-lg-2"><label class="form-label" for="status">Statut</label><select class="form-select" id="status" name="status"><option value="">Tous</option>@foreach($statuses as $status)@php $value = $enumValue($status); @endphp<option value="{{ $value }}" @selected(data_get($filters, 'status') === $value)>{{ data_get($statusLabels, $value, ucfirst($value)) }}</option>@endforeach</select></div>
                <div class="col-sm-6 col-lg-2"><label class="form-label" for="method">Méthode</label><select class="form-select" id="method" name="method"><option value="">Toutes</option>@foreach($methods as $method)@php $value = $enumValue($method); @endphp<option value="{{ $value }}" @selected(data_get($filters, 'method') === $value)>{{ data_get($methodLabels, $value, ucfirst($value)) }}</option>@endforeach</select></div>
                <div class="col-sm-6 col-lg-2"><label class="form-label" for="from">Du</label><input class="form-control" id="from" name="from" type="date" value="{{ data_get($filters, 'from') }}"></div>
                <div class="col-sm-6 col-lg-2"><label class="form-label" for="to">Au</label><input class="form-control" id="to" name="to" type="date" value="{{ data_get($filters, 'to') }}"></div>
                <div class="col-12"><button class="btn btn-kn payment-filter-submit" type="submit">Appliquer les filtres</button></div>
            </div>
        </form>

        <section class="payment-register" aria-labelledby="register-title">
            <header class="payment-register__head"><div><p class="ledger-kicker mb-1">Pièces enregistrées</p><h2 class="h4 fw-bold mb-0" id="register-title">Journal des transactions</h2></div><span>{{ number_format((int) $payments->total(), 0, ',', ' ') }} résultat(s)</span></header>
            <div class="payment-register__labels" aria-hidden="true"><span>Transaction</span><span>Commande</span><span>Méthode</span><span>Statut</span><span>Agent / date</span><span>Montant</span></div>
            @forelse($payments as $payment)
                @php $status = $enumValue($payment->status); $method = $enumValue($payment->method); @endphp
                <article class="payment-register-row">
                    <div data-label="Transaction"><a class="payment-reference" href="{{ route('admin.payments.show', $payment) }}">{{ $payment->transaction_reference }}</a><small>Voir le reçu →</small></div>
                    <div data-label="Commande"><strong>{{ $payment->order?->reference ?? '—' }}</strong><small>{{ $payment->order?->customer_name ?? 'Client indisponible' }}</small></div>
                    <div data-label="Méthode"><span class="payment-method payment-method--{{ $method }}">{{ data_get($methodLabels, $method, ucfirst($method)) }}</span></div>
                    <div data-label="Statut"><span class="payment-state payment-state--{{ $status }}">{{ data_get($statusLabels, $status, ucfirst($status)) }}</span></div>
                    <div data-label="Agent / date"><strong>{{ $payment->recorder?->name ?? 'Système' }}</strong><time datetime="{{ $payment->created_at->toIso8601String() }}">{{ $payment->created_at->format('d/m/Y H:i') }}</time></div>
                    <div class="payment-register-row__amount" data-label="Montant"><strong>{{ $money($payment->amount_xof) }}</strong></div>
                </article>
            @empty
                <div class="ledger-empty"><span aria-hidden="true">0 F</span><h3>Aucun paiement ne correspond</h3><p>Modifiez les filtres ou attendez le prochain encaissement.</p></div>
            @endforelse
        </section>
        @if($payments->hasPages())<nav class="mt-4" aria-label="Pagination des paiements">{{ $payments->withQueryString()->links() }}</nav>@endif
    </div>
</section>
@endsection
