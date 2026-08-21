@extends('layouts.app')
@section('title', 'File des commandes — Kaay Niam Food')
@section('content')
@php
    $labels = ['pending_validation' => 'En attente de validation', 'customer_unreachable' => 'Client injoignable', 'validated' => 'Validée', 'preparing' => 'En préparation', 'ready' => 'Prête', 'handed_over' => 'Remise', 'delivered' => 'Livrée', 'rejected' => 'Rejetée', 'cancelled' => 'Annulée'];
@endphp
<section class="secretary-shell">
    <header class="secretary-header secretary-header--compact"><div class="container py-4"><div class="d-flex flex-wrap justify-content-between align-items-end gap-3"><div><p class="secretary-eyebrow mb-1">File opérationnelle</p><h1 class="secretary-title h2 mb-0">Commandes</h1></div><a class="btn btn-light" href="{{ route('secretary.orders.index', array_filter($filters ?? [])) }}">Rafraîchir</a></div><div class="mt-3">@include('secretary.partials.nav')</div></div></header>
    <div class="container py-4 py-lg-5">
        <form class="queue-filters mb-4" method="GET" action="{{ route('secretary.orders.index') }}" role="search">
            <div class="row g-3 align-items-end"><div class="col-lg-6"><label class="form-label" for="search">Référence, client ou téléphone</label><input class="form-control form-control-lg" id="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Ex. KNF-2026 ou 77 000 00 00"></div><div class="col-md-7 col-lg-4"><label class="form-label" for="status">Statut</label><select class="form-select form-select-lg" id="status" name="status"><option value="">Tous les statuts</option>@foreach($statuses as $status)@php $value = $status instanceof \BackedEnum ? $status->value : (is_array($status) ? ($status['value'] ?? '') : (string) $status); @endphp<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $labels[$value] ?? str_replace('_', ' ', $value) }}</option>@endforeach</select></div><div class="col-md-5 col-lg-2"><button class="btn btn-kn btn-lg w-100" type="submit">Filtrer</button></div></div>
        </form>
        <div class="queue-summary mb-4"><span><strong>{{ $orders->total() }}</strong> commande(s)</span><span><strong>{{ data_get($metrics, 'pending_validation', 0) }}</strong> à appeler</span><span><strong>{{ data_get($metrics, 'ready', 0) }}</strong> prête(s)</span></div>
        <div class="visually-hidden" aria-live="polite">{{ $orders->total() }} résultat(s)</div>
        @forelse($orders as $order)
            @php $status = $order->status->value; @endphp
            <article class="control-order {{ $status === 'pending_validation' ? 'is-new' : '' }}">
                <div class="control-order__age"><span>{{ $order->created_at->diffForHumans(null, true) }}</span><small>{{ $order->created_at->format('H:i') }}</small></div>
                <div class="control-order__main"><div class="d-flex flex-wrap align-items-center gap-2 mb-1"><span class="order-status order-status--{{ $status }}">{{ $labels[$status] ?? str_replace('_', ' ', $status) }}</span><strong>{{ $order->reference }}</strong></div><h2 class="h5 mb-1">{{ $order->customer_name }}</h2><a class="phone-link" href="tel:{{ preg_replace('/[^0-9+]/', '', $order->customer_phone) }}">{{ $order->customer_phone }}</a></div>
                <strong class="control-order__total">{{ number_format($order->total_xof, 0, ',', ' ') }} F</strong>
                <a class="btn btn-outline-kn control-order__action" href="{{ route('secretary.orders.show', $order) }}">Voir le ticket</a>
            </article>
        @empty
            <div class="empty-state bg-white"><span class="empty-state__mark" aria-hidden="true">⌕</span><h2 class="h4 fw-bold">Aucune commande trouvée</h2><p class="text-secondary">Modifiez vos filtres ou actualisez la file.</p><a class="btn btn-outline-kn" href="{{ route('secretary.orders.index') }}">Effacer les filtres</a></div>
        @endforelse
        @if($orders->hasPages())<nav class="mt-4" aria-label="Pagination des commandes">{{ $orders->withQueryString()->links() }}</nav>@endif
    </div>
</section>
@endsection
