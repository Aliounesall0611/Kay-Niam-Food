@extends('layouts.app')
@section('title', $product->name.' — Kaay Niam Food')
@section('content')
<section class="product-detail-shell py-4 py-lg-5"><div class="container">
    <a class="d-inline-block mb-4 text-decoration-none fw-bold text-success" href="{{ route('catalog.index') }}">← Retour au menu</a>
    <nav aria-label="Fil d’Ariane"><ol class="breadcrumb small"><li class="breadcrumb-item"><a href="{{ route('catalog.index') }}">Menu</a></li><li class="breadcrumb-item">{{ $product->category->name }}</li><li class="breadcrumb-item active" aria-current="page">{{ $product->name }}</li></ol></nav>
    <div class="row g-0 bg-white overflow-hidden product-detail-card">
        <div class="col-lg-7 product-media product-detail-media">@if($product->image_path)<img src="{{ Storage::url($product->image_path) }}" alt="{{ $product->name }}">@else<div class="product-placeholder"><span>{{ $product->name }}</span></div>@endif</div>
        <div class="col-lg-5 p-4 p-lg-5 d-flex flex-column justify-content-center">
            <p class="catalog-kicker mb-2">{{ $product->category->name }}</p>
            <h1 class="display-4 fw-bold mb-3">{{ $product->name }}</h1>
            <p class="lead text-secondary">{{ $product->description ?: 'Une recette généreuse signée Kaay Niam Food.' }}</p>
            <div class="price-ticket my-3"><div class="price-display display-6">{{ number_format($product->price_xof, 0, ',', ' ') }} F CFA</div><small><span class="status-dot {{ $product->is_available ? '' : 'off' }}"></span> {{ $product->is_available ? 'Disponible aujourd’hui' : 'Momentanément indisponible' }}</small></div>
            @if($product->is_available && auth()->user()?->role === \App\Enums\UserRole::Client)
                <form class="add-to-cart-panel mt-3" method="POST" action="{{ route('cart.store', $product) }}">@csrf
                    <div class="row g-3 align-items-end">
                        <div class="col-4"><label class="form-label" for="quantity">Quantité</label><input class="form-control form-control-lg" id="quantity" name="quantity" type="number" min="1" max="20" value="{{ old('quantity', 1) }}" required></div>
                        <div class="col-8"><label class="form-label" for="instructions">Une précision ? <span class="fw-normal text-secondary">(facultatif)</span></label><input class="form-control form-control-lg" id="instructions" name="instructions" maxlength="500" value="{{ old('instructions') }}" placeholder="Ex. sans oignons"></div>
                        <div class="col-12"><button class="btn btn-kn btn-lg w-100" type="submit">Ajouter au panier</button></div>
                    </div>
                </form>
            @elseif(! $product->is_available)
                <button class="btn btn-secondary btn-lg mt-3" type="button" disabled>Indisponible actuellement</button>
            @elseif(auth()->guest())
                <a class="btn btn-kn btn-lg mt-3" href="{{ route('login') }}">Se connecter pour commander</a>
            @else
                <p class="alert alert-light border mt-3 mb-0">La commande en ligne est réservée aux comptes clients.</p>
            @endif
            <a class="mt-3 text-success fw-bold" href="{{ route('catalog.index') }}">Continuer à explorer le menu →</a>
        </div>
    </div>
</div></section>
@endsection
