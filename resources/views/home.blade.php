@extends('layouts.app')
@section('title', 'Kaay Niam Food — Le goût qui rassemble Bambey')
@section('content')
<div class="home-page">
    <header class="home-hero" aria-labelledby="home-title">
        <div class="container home-hero__grid">
            <div class="home-hero__copy home-reveal">
                <img class="home-hero__logo" src="{{ asset('brand/kaay-niam-logo.svg') }}" alt="Kaay Niam Food" width="320" height="129">
                <p class="home-eyebrow">Le comptoir gourmand de Bambey</p>
                <h1 id="home-title">Le goût qui<br><em>rassemble Bambey.</em></h1>
                <p class="home-hero__lead">Bon goût <span aria-hidden="true">•</span> Bonheur <span aria-hidden="true">•</span> Partage</p>
                <div class="home-hero__mobile-food" aria-hidden="true"><img src="{{ asset('brand/posters/affiche-burger-signature.webp') }}" alt="" width="1024" height="1536"></div>
                <div class="home-actions">
                    <a class="home-button home-button--primary" href="{{ route('catalog.index') }}">Commander maintenant <span aria-hidden="true">→</span></a>
                    <a class="home-button home-button--ghost" href="#nos-categories">Voir les catégories</a>
                </div>
                <dl class="home-proof">
                    <div><dt>On vous appelle</dt><dd>Chaque commande est validée par téléphone.</dd></div>
                    <div><dt>Notre adresse</dt><dd>À côté de la salle Diouf Khéweul Fitness, à Bambey.</dd></div>
                </dl>
            </div>
            <div class="home-hero__visual home-reveal home-reveal--late">
                <div class="home-poster-frame"><img src="{{ asset('brand/posters/affiche-burger-signature.webp') }}" alt="Burger signature, sandwich, fataya et tacos Kaay Niam Food" width="1024" height="1536" fetchpriority="high"></div>
                <span class="home-stamp" aria-hidden="true">Fait à<br>Bambey</span>
                <span class="home-scribble" aria-hidden="true">Ça donne faim !</span>
            </div>
        </div>
    </header>

    <section class="home-benefits" aria-label="Les avantages Kaay Niam Food"><div class="home-benefits__track">
        @foreach(range(1, 2) as $repeat)
            <span>Préparé à la commande</span><b aria-hidden="true">✦</b><span>Prix clairs en FCFA</span><b aria-hidden="true">✦</b><span>Validation par téléphone</span><b aria-hidden="true">✦</b>
        @endforeach
    </div></section>

    <section id="nos-categories" class="home-category-nav home-reveal" aria-labelledby="category-nav-title"><div class="container">
        <div class="home-section-intro home-section-intro--compact"><p class="home-eyebrow">Choisissez votre envie</p><h2 id="category-nav-title">Le menu, sans détour.</h2></div>
        @if($categories->isEmpty())
            <p class="home-empty">Notre équipe prépare le menu du jour. Revenez bientôt pour découvrir nos recettes.</p>
        @else
            <nav class="home-category-links" aria-label="Aller à une catégorie du menu">
                @foreach($categories as $category)<a href="#categorie-{{ $category->slug }}"><span>{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>{{ $category->name }}</a>@endforeach
            </nav>
        @endif
    </div></section>

    @if($featuredProducts->isNotEmpty())
        <section class="home-favorites" aria-labelledby="favorites-title"><div class="container">
            <div class="home-section-intro home-reveal"><p class="home-eyebrow">Les favoris du comptoir</p><h2 id="favorites-title">Ceux qu’on recommande les yeux fermés.</h2><a href="{{ route('catalog.index') }}">Voir tout le menu <span aria-hidden="true">↗</span></a></div>
            <div class="home-favorites__grid">
                @foreach($featuredProducts as $product)
                    <article class="home-favorite home-reveal">
                        <div class="home-product-art">
                            @if($product->image_path)<img src="{{ Storage::url($product->image_path) }}" alt="{{ $product->name }}" width="640" height="480" loading="lazy">
                            @else<span aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><b aria-hidden="true">KN</b>@endif
                        </div>
                        <div class="home-favorite__body"><p>{{ $product->category->name }}</p><h3><a href="{{ route('catalog.show', $product) }}">{{ $product->name }}</a></h3><strong>{{ number_format($product->price_xof, 0, ',', ' ') }} <small>F CFA</small></strong></div>
                    </article>
                @endforeach
            </div>
        </div></section>
    @endif

    @foreach($categories as $category)
        <section id="categorie-{{ $category->slug }}" class="home-menu-section home-menu-section--{{ ($loop->index % 3) + 1 }}" aria-labelledby="category-{{ $category->slug }}-title"><div class="container">
            <header class="home-menu-section__head home-reveal"><div><span>{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><p>Au comptoir</p></div><h2 id="category-{{ $category->slug }}-title">{{ $category->name }}</h2><a href="{{ route('catalog.index', ['category' => $category->slug]) }}">Toute la catégorie <span aria-hidden="true">→</span></a></header>
            <div class="home-menu-list">
                @foreach($category->products as $product)
                    <article class="home-menu-item home-reveal">
                        <a class="home-menu-item__media" href="{{ route('catalog.show', $product) }}" tabindex="-1" aria-hidden="true">
                            @if($product->image_path)<img src="{{ Storage::url($product->image_path) }}" alt="" width="480" height="360" loading="lazy">@else<span>{{ mb_substr($product->name, 0, 1) }}</span><small>KN</small>@endif
                        </a>
                        <div class="home-menu-item__copy">@if($product->is_featured)<span class="home-badge">Favori</span>@endif<h3><a href="{{ route('catalog.show', $product) }}">{{ $product->name }}</a></h3><p>{{ Str::limit($product->description ?: 'Une recette généreuse préparée à la commande dans notre cuisine à Bambey.', 110) }}</p></div>
                        <strong class="home-price">{{ number_format($product->price_xof, 0, ',', ' ') }}<small>F CFA</small></strong>
                        <a class="home-menu-item__arrow" href="{{ route('catalog.show', $product) }}" aria-label="Voir {{ $product->name }}">↗</a>
                    </article>
                @endforeach
            </div>
        </div></section>
    @endforeach

    <section class="home-story" aria-labelledby="order-steps-title"><div class="container home-story__grid">
        <figure class="home-story__poster home-reveal"><img src="{{ asset('brand/posters/affiche-partage-famille.webp') }}" alt="Affiche Kaay Niam Food célébrant le partage autour d'un repas" width="1024" height="1536" loading="lazy"><figcaption>Bon goût • Bonheur • Partage</figcaption></figure>
        <div class="home-story__copy"><p class="home-eyebrow">Simple comme bonjour</p><h2 id="order-steps-title">De votre envie<br>à votre assiette.</h2>
            <ol class="home-steps"><li class="home-reveal"><span>01</span><div><h3>Choisissez</h3><p>Parcourez les catégories et personnalisez votre plat sur sa fiche.</p></div></li><li class="home-reveal"><span>02</span><div><h3>Confirmez</h3><p>Envoyez votre panier. Notre équipe vous appelle pour tout vérifier.</p></div></li><li class="home-reveal"><span>03</span><div><h3>Savourez</h3><p>Votre commande est préparée avec soin, juste pour vous.</p></div></li></ol>
        </div>
    </div></section>

    <section class="home-contact-card" aria-labelledby="home-contact-title"><div class="container home-contact-card__grid">
        <div class="home-contact-card__copy home-reveal"><p class="home-eyebrow">Le comptoir vous répond</p><h2 id="home-contact-title">Une question ?<br><em>Parlons gourmand.</em></h2><address>{{ config('business.address') }}</address><a class="home-button home-button--primary" href="{{ route('contact') }}">Tous nos contacts <span aria-hidden="true">→</span></a></div>
        <div class="home-contact-ticket home-reveal home-reveal--late"><header><span>APPEL DIRECT</span><span>N° 221—BNY</span></header><div class="home-contact-ticket__phones">@foreach(config('business.phones') as $phone)<a href="tel:{{ $phone['href'] }}" aria-label="Appeler Kaay Niam Food au {{ $phone['display'] }}"><small>{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</small><strong>{{ $phone['display'] }}</strong><span aria-hidden="true">↗</span></a>@endforeach</div><div class="home-contact-ticket__seal" aria-hidden="true">Bambey</div></div>
    </div></section>

    <section class="home-final-cta"><div class="container home-reveal"><p class="home-eyebrow">Alors, on mange quoi ?</p><h2>Votre prochain coup de cœur est au menu.</h2><div class="home-actions"><a class="home-button home-button--primary" href="{{ route('catalog.index') }}">Découvrir tout le menu <span aria-hidden="true">→</span></a>@guest<a class="home-button home-button--light" href="{{ route('register') }}">Créer mon compte</a>@endguest @auth<a class="home-button home-button--light" href="{{ route('dashboard') }}">Accéder à mon espace</a>@endauth</div></div></section>

    <footer class="home-footer"><div class="container"><img src="{{ asset('brand/kaay-niam-logo.svg') }}" alt="{{ config('business.name') }}" width="210" height="85" loading="lazy"><p>{{ config('business.slogan') }}</p><address>{{ config('business.address') }}</address><div><a href="{{ route('contact') }}">Contact</a><a href="#home-title">Retour en haut ↑</a></div></div></footer>
</div>
@endsection
