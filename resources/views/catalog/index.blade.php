@extends('layouts.app')
@section('title', 'Notre menu — Kaay Niam Food')
@section('content')
<header class="catalog-hero">
    <div class="container">
        <p class="catalog-kicker mb-3">Bon goût • Bonheur • Partage</p>
        <h1 class="catalog-title mb-4">Des saveurs qui donnent envie de revenir.</h1>
        <p class="lead mb-0 col-lg-7 text-white-50">Découvrez nos recettes préparées avec générosité à Bambey. Les prix sont affichés clairement, sans surprise.</p>
    </div>
</header>
<section class="catalog-menu-surface pb-5" aria-labelledby="menu-title"><div class="container">
    <nav class="category-strip" aria-label="Filtrer par catégorie">
        <a class="category-chip {{ request('category') ? '' : 'active' }}" href="{{ route('catalog.index') }}">Tout le menu</a>
        @foreach($categories as $item)
            <a class="category-chip {{ request('category') === $item->slug ? 'active' : '' }}" href="{{ route('catalog.index', ['category' => $item->slug]) }}">{{ $item->name }}</a>
        @endforeach
    </nav>
    <div class="d-flex justify-content-between align-items-end gap-3 mb-4 mt-2">
        <div><p class="catalog-kicker mb-1">À la carte</p><h2 id="menu-title" class="fw-black display-6 mb-0">Choisissez votre plaisir</h2></div>
        @if(method_exists($products, 'total'))<span class="text-secondary d-none d-sm-inline">{{ $products->total() }} produit(s)</span>@endif
    </div>
    @if($products->isEmpty())
        <div class="empty-state"><h3 class="h4 fw-bold">Aucun produit disponible</h3><p class="text-secondary mb-0">Notre cuisine met le menu à jour. Revenez très bientôt.</p></div>
    @else
        <div class="row g-4">
            @foreach($products as $product)
                <div class="col-sm-6 col-lg-4">
                    <article class="product-card">
                        <div class="product-media">
                            @if($product->image_path)<img src="{{ Storage::url($product->image_path) }}" alt="{{ $product->name }}" loading="lazy">@else<div class="product-placeholder"><span>{{ $product->name }}</span></div>@endif
                        </div>
                        <div class="p-4">
                            <div class="d-flex justify-content-between align-items-start gap-3 mb-2"><span class="catalog-kicker">{{ $product->category->name }}</span>@if($product->is_featured)<span class="badge text-bg-warning">Vedette</span>@endif</div>
                            <h3 class="h4 fw-bold mb-2">{{ $product->name }}</h3>
                            <p class="text-secondary">{{ Str::limit($product->description ?: 'Une recette savoureuse préparée par Kaay Niam Food.', 95) }}</p>
                            <div class="d-flex justify-content-between align-items-end gap-3"><div class="price-ticket"><div class="price-display">{{ number_format($product->price_xof, 0, ',', ' ') }} F CFA</div><small><span class="status-dot {{ $product->is_available ? '' : 'off' }}"></span> {{ $product->is_available ? 'Disponible' : 'Indisponible' }}</small></div><a class="btn btn-outline-kn" href="{{ route('catalog.show', $product) }}">Voir</a></div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
        @if(method_exists($products, 'links'))<div class="mt-5">{{ $products->withQueryString()->links() }}</div>@endif
    @endif
</div></section>
@endsection
