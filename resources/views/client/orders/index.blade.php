@extends('layouts.app')
@section('title', 'Mes commandes — Kaay Niam Food')
@section('content')
@php
    $statusLabels = ['pending_validation' => 'En attente de validation', 'customer_unreachable' => 'Client injoignable', 'validated' => 'Validée', 'preparing' => 'En préparation', 'ready' => 'Prête', 'handed_over' => 'Remise', 'delivered' => 'Livrée', 'rejected' => 'Refusée', 'cancelled' => 'Annulée'];
@endphp
<section class="order-shell client-order-archive"><header class="flow-header flow-header--compact"><div class="container"><p class="catalog-kicker mb-1">Carnet de commandes</p><h1 class="order-heading">Mes tickets.</h1><p>De l’appel de validation jusqu’au retrait, chaque étape reste visible.</p></div></header><div class="container py-4 py-lg-5">
    <div class="d-flex flex-wrap justify-content-end gap-2 mb-4"><a class="btn btn-outline-kn" href="{{ route('client.notifications.index') }}">Voir mes notifications @if(($clientUnreadNotifications ?? 0) > 0)<span class="client-notification-count ms-1" aria-label="{{ $clientUnreadNotifications }} non lue(s)">{{ $clientUnreadNotifications > 99 ? '99+' : $clientUnreadNotifications }}</span>@endif</a><a class="btn btn-kn" href="{{ route('catalog.index') }}">Commander à nouveau</a></div>
    @if($orders->isEmpty())
        <div class="empty-state bg-white"><h2 class="h3 fw-bold">Aucune commande pour le moment</h2><p class="text-secondary">Votre première recette préférée vous attend au menu.</p><a class="btn btn-kn" href="{{ route('catalog.index') }}">Découvrir le menu</a></div>
    @else
        <div class="client-ticket-grid">@foreach($orders as $order)<article class="client-order-ticket"><div class="client-order-ticket__number">TICKET {{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</div><span class="client-status client-status--{{ $order->status->value }}">{{ $statusLabels[$order->status->value] ?? 'Suivi en cours' }}</span><div class="client-order-ticket__head"><div><h2>{{ $order->reference }}</h2><time datetime="{{ $order->created_at->toIso8601String() }}">{{ $order->created_at->translatedFormat('d M Y à H:i') }}</time></div><strong>{{ number_format($order->total_xof, 0, ',', ' ') }} F</strong></div><a href="{{ route('client.orders.show', $order) }}">Voir le suivi complet <span aria-hidden="true">→</span></a></article>@endforeach</div>
        @if(method_exists($orders, 'links'))<div class="mt-4">{{ $orders->links() }}</div>@endif
    @endif
</div></section>
@endsection
