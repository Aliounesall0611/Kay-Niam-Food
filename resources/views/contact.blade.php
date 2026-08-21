@extends('layouts.app')
@section('title', 'Contact — '.config('business.name'))
@section('body-class', 'contact-body')
@section('content')
<div class="contact-page">
    <header class="contact-hero" aria-labelledby="contact-title">
        <div class="container contact-hero__grid">
            <div class="contact-hero__copy home-reveal">
                <p class="contact-kicker">Le comptoir gourmand de {{ $business['city'] }}</p>
                <h1 id="contact-title">Parlons<br><em>gourmand.</em></h1>
                <p>Une envie, une question ou besoin d’être accompagné ? Notre équipe est à un appel de vous.</p>
                <div class="contact-hero__actions">
                    <a class="contact-button contact-button--orange" href="tel:{{ $business['phones'][0]['href'] }}" aria-label="Appeler Kaay Niam Food au {{ $business['phones'][0]['display'] }}">Appeler maintenant <span aria-hidden="true">↗</span></a>
                    <a class="contact-button contact-button--outline" href="{{ route('catalog.index') }}">Découvrir le menu</a>
                </div>
            </div>
            <aside class="contact-ticket home-reveal home-reveal--late" aria-label="Carte de contact Kaay Niam Food">
                <div class="contact-ticket__top"><span>CONTACT</span><span>N° 221—BNY</span></div>
                <img src="{{ asset('brand/kaay-niam-logo.svg') }}" alt="{{ $business['name'] }}" width="220" height="89">
                <p>{{ $business['slogan'] }}</p>
                <div class="contact-ticket__seal" aria-hidden="true"><strong>BAMBEY</strong><span>Au comptoir</span></div>
                <address>{{ $business['address'] }}</address>
            </aside>
        </div>
    </header>

    <section class="contact-lines" aria-labelledby="phone-title"><div class="container">
        <header class="contact-section-head home-reveal"><p class="contact-kicker">À portée de voix</p><h2 id="phone-title">Appelez-nous.</h2><p>Touchez simplement un numéro depuis votre téléphone.</p></header>
        <div class="contact-phone-list">
            @foreach($business['phones'] as $phone)
                <a class="contact-phone home-reveal" href="tel:{{ $phone['href'] }}" aria-label="Appeler Kaay Niam Food au {{ $phone['display'] }}"><span>{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><strong>{{ $phone['display'] }}</strong><b aria-hidden="true">↗</b></a>
            @endforeach
        </div>
    </div></section>

    <section class="contact-visit" aria-labelledby="visit-title"><div class="container contact-visit__grid">
        <figure class="contact-visit__poster home-reveal"><img src="{{ asset('brand/posters/affiche-partage-famille.webp') }}" alt="Ambiance gourmande et conviviale Kaay Niam Food" width="1024" height="1536" loading="lazy"><figcaption>{{ $business['slogan'] }}</figcaption></figure>
        <div class="contact-visit__copy">
            <p class="contact-kicker">Nous trouver</p><h2 id="visit-title">Le repère gourmand<br>de {{ $business['city'] }}.</h2>
            <address><span aria-hidden="true">⌖</span><div><strong>{{ $business['city'] }}</strong><p>{{ $business['address'] }}</p></div></address>
            <div class="contact-how"><span>Comment ça marche ?</span><p>Pour commander en ligne, confirmez votre panier : notre secrétaire vous appelle ensuite pour valider la commande. Pour toute question, appelez-nous directement.</p></div>
            <div class="contact-visit__actions"><a class="contact-button contact-button--orange" href="{{ route('catalog.index') }}">Voir notre menu <span aria-hidden="true">→</span></a>@auth @if(auth()->user()->role->value === 'client')<a class="contact-button contact-button--dark" href="{{ route('cart.index') }}">Voir mon panier</a>@endif @endauth</div>
        </div>
    </div></section>
</div>
@endsection
