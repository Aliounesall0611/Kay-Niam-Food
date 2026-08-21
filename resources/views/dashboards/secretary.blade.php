@extends('layouts.app')
@section('title', 'Poste commandes — Kaay Niam Food')
@section('content')
@php
    $dashboardStatuses = [
        'pending_validation' => ['label' => 'En attente', 'hint' => 'À appeler', 'tone' => 'urgent'],
        'validated' => ['label' => 'Validées', 'hint' => 'Confirmées', 'tone' => 'confirmed'],
        'preparing' => ['label' => 'En préparation', 'hint' => 'En cuisine', 'tone' => 'preparing'],
        'ready' => ['label' => 'Prêtes', 'hint' => 'À remettre', 'tone' => 'ready'],
    ];
    $labels = ['pending_validation' => 'En attente de validation', 'customer_unreachable' => 'Client injoignable', 'validated' => 'Validée', 'preparing' => 'En préparation', 'ready' => 'Prête', 'handed_over' => 'Remise', 'delivered' => 'Livrée', 'rejected' => 'Rejetée', 'cancelled' => 'Annulée'];
@endphp
<section class="secretary-shell">
    <header class="secretary-header"><div class="container py-4 py-lg-5">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-4">
            <div><p class="secretary-eyebrow mb-2">Poste secrétaire · Bambey</p><h1 class="secretary-title mb-2">Tour de contrôle</h1><p class="mb-0 text-white-50">Appelez, confirmez et faites avancer chaque commande.</p></div>
            <div class="d-flex flex-wrap gap-2"><a class="btn btn-light" href="{{ route('secretary.dashboard') }}" aria-label="Rafraîchir le tableau de bord">Rafraîchir</a><a class="btn btn-kn" href="{{ route('secretary.orders.index') }}">Ouvrir la file</a></div>
        </div>
        <div class="mt-4">@include('secretary.partials.nav')</div>
    </div></header>
    <div class="container py-4 py-lg-5">
        <div class="row g-3 mb-5" aria-label="Résumé des commandes">
            @foreach($dashboardStatuses as $status => $meta)
                <div class="col-6 col-xl-3"><a class="metric-ticket metric-ticket--{{ $meta['tone'] }}" href="{{ route('secretary.orders.index', ['status' => $status]) }}"><span>{{ $meta['label'] }}</span><strong>{{ data_get($metrics, $status, 0) }}</strong><small>{{ $meta['hint'] }}</small></a></div>
            @endforeach
        </div>
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3"><div><p class="catalog-kicker mb-1">Priorité comptoir</p><h2 class="order-heading h3 mb-0">Commandes récentes</h2></div><a class="fw-bold text-success text-decoration-none" href="{{ route('secretary.orders.index') }}">Voir toutes les commandes →</a></div>
        @forelse($recentOrders as $order)
            @php $status = $order->status->value; @endphp
            <article class="control-order {{ $status === 'pending_validation' ? 'is-new' : '' }}">
                <div class="control-order__age"><span>{{ $order->created_at->diffForHumans(null, true) }}</span><small>{{ $order->created_at->format('H:i') }}</small></div>
                <div class="control-order__main"><div class="d-flex flex-wrap align-items-center gap-2 mb-1"><span class="order-status order-status--{{ $status }}">{{ $labels[$status] ?? str_replace('_', ' ', $status) }}</span><strong>{{ $order->reference }}</strong></div><h3 class="h5 mb-1">{{ $order->customer_name }}</h3><a class="phone-link" href="tel:{{ preg_replace('/[^0-9+]/', '', $order->customer_phone) }}">{{ $order->customer_phone }}</a></div>
                <strong class="control-order__total">{{ number_format($order->total_xof, 0, ',', ' ') }} F</strong>
                <a class="btn btn-outline-kn control-order__action" href="{{ route('secretary.orders.show', $order) }}">Traiter</a>
            </article>
        @empty
            <div class="empty-state bg-white"><span class="empty-state__mark" aria-hidden="true">✓</span><h2 class="h4 fw-bold">Le comptoir est à jour</h2><p class="text-secondary mb-0">Les nouvelles commandes apparaîtront ici après actualisation.</p></div>
        @endforelse
    </div>
</section>
@endsection
