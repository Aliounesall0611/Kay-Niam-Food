@extends('layouts.app')
@section('title', 'Reçu '.$payment->transaction_reference.' — Administration')
@section('content')
@php
    $money = static fn ($amount) => number_format((int) $amount, 0, ',', ' ').' F CFA';
    $enumValue = static fn ($value) => $value instanceof \BackedEnum ? $value->value : (string) $value;
    $status = $enumValue($payment->status);
    $method = $enumValue($payment->method);
@endphp
<section class="admin-dashboard payment-receipt-page">
    <header class="admin-command-header"><div class="container py-4">
        <a class="secretary-back" href="{{ route('admin.payments.index') }}">← Retour au registre</a>
        <div class="mt-3">@include('admin.partials.nav')</div>
    </div></header>
    <div class="container py-4 py-lg-5"><div class="row justify-content-center"><div class="col-xl-9">
        <article class="payment-receipt" aria-labelledby="receipt-title">
            <header class="payment-receipt__head"><div><p class="ledger-kicker mb-1">Reçu de caisse</p><h1 id="receipt-title">{{ $payment->transaction_reference }}</h1><p class="mb-0">Kaay Niam Food · Bambey</p></div><span class="payment-state payment-state--{{ $status }}">{{ data_get($statusLabels, $status, ucfirst($status)) }}</span></header>
            <div class="payment-receipt__amount"><span>Montant de la transaction</span><strong>{{ $money($payment->amount_xof) }}</strong><small>{{ data_get($methodLabels, $method, ucfirst($method)) }}</small></div>
            <div class="payment-receipt__grid">
                <section aria-labelledby="transaction-details"><h2 id="transaction-details">Transaction</h2><dl><dt>Référence</dt><dd>{{ $payment->transaction_reference }}</dd><dt>Méthode</dt><dd>{{ data_get($methodLabels, $method, ucfirst($method)) }}</dd><dt>Statut</dt><dd>{{ data_get($statusLabels, $status, ucfirst($status)) }}</dd><dt>Agent</dt><dd>{{ $payment->recorder?->name ?? 'Système' }}</dd></dl></section>
                <section aria-labelledby="order-details"><h2 id="order-details">Commande liée</h2><dl><dt>Commande</dt><dd>@if($payment->order)<a href="{{ route('secretary.orders.show', $payment->order) }}">{{ $payment->order->reference }}</a>@else—@endif</dd><dt>Client</dt><dd>{{ $payment->order?->customer_name ?? '—' }}</dd><dt>Téléphone</dt><dd>{{ $payment->order?->customer_phone ?? '—' }}</dd><dt>Total commande</dt><dd>{{ $money($payment->order?->total_xof ?? 0) }}</dd></dl></section>
            </div>
            <section class="payment-receipt__audit" aria-labelledby="audit-details"><h2 id="audit-details">Piste d’audit</h2><div><span>Créé le<strong>{{ $payment->created_at->translatedFormat('d M Y à H:i:s') }}</strong></span><span>Payé le<strong>{{ $payment->paid_at?->translatedFormat('d M Y à H:i:s') ?? '—' }}</strong></span><span>Dernière mise à jour<strong>{{ $payment->updated_at->translatedFormat('d M Y à H:i:s') }}</strong></span></div></section>
            @if($payment->provider || $payment->provider_reference)<section class="payment-receipt__metadata" aria-labelledby="metadata-details"><h2 id="metadata-details">Métadonnées autorisées</h2><dl><dt>Prestataire</dt><dd>{{ $payment->provider ?? '—' }}</dd><dt>Référence externe</dt><dd>{{ $payment->provider_reference ?? '—' }}</dd></dl></section>@endif
            <footer class="payment-receipt__foot"><span>Document de contrôle</span><strong>Bon goût • Bonheur • Partage</strong><small>Ce reçu est généré depuis le journal interne.</small></footer>
        </article>
    </div></div></div>
</section>
@endsection
