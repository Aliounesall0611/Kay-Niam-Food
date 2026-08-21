@extends('layouts.app')
@section('title', 'Mon espace — Kaay Niam Food')
@section('content')
<section class="client-hub"><header class="client-hub__hero"><div class="container"><div class="client-hub__hero-grid">
<div class="client-hub__copy app-reveal"><p class="catalog-kicker">Votre comptoir personnel</p><h1>Bonjour,<br><span>{{ auth()->user()->name }}</span></h1><p>Votre prochaine pause gourmande commence ici. Composez votre panier, puis suivez chaque étape jusqu’au retrait.</p><div class="d-flex flex-wrap gap-2"><a class="btn btn-kn btn-lg" href="{{ route('catalog.index') }}">Choisir mon repas <span aria-hidden="true">→</span></a><a class="btn btn-outline-light btn-lg" href="{{ route('client.orders.index') }}">Suivre mes commandes</a></div></div>
<figure class="client-hub__poster app-reveal"><img src="{{ asset('brand/posters/affiche-burger-signature.webp') }}" alt="Burger signature Kaay Niam Food" width="500" height="625"><figcaption>Préparé avec générosité à Bambey</figcaption></figure>
</div></div></header><div class="container py-5"><div class="client-hub__heading app-reveal"><div><p class="catalog-kicker mb-1">Votre espace</p><h2>Que voulez-vous faire ?</h2></div><span class="client-hub__number">COMPTOIR № {{ str_pad((string) auth()->id(), 4, '0', STR_PAD_LEFT) }}</span></div>
<div class="client-hub__actions">
@foreach([
['01','À la carte','Explorer le menu','Parcourez les recettes disponibles par catégorie.','catalog.index','primary'],
['02','Votre sélection','Ouvrir le panier',collect(session('cart', []))->sum('quantity').' article(s) attendent actuellement.','cart.index',''],
['03','Historique','Mes commandes','Retrouvez les statuts et les détails de vos tickets.','client.orders.index',''],
['04','Fil de préparation','Mes notifications',(($clientUnreadNotifications ?? 0) > 0 ? $clientUnreadNotifications.' nouvelle(s) étape(s) à découvrir.' : 'Votre fil est à jour.'),'client.notifications.index',''],
['05','Compte','Mes coordonnées','Gardez votre téléphone à jour pour l’appel de validation.','profile.edit','quiet'],
] as [$number,$eyebrow,$title,$copy,$route,$tone])
<a class="hub-action {{ $tone ? 'hub-action--'.$tone : '' }} app-reveal" href="{{ route($route) }}"><span class="hub-action__index">{{ $number }}</span><div><small>{{ $eyebrow }}</small><h3>{{ $title }}</h3><p>{{ $copy }}</p></div><b aria-hidden="true">→</b></a>
@endforeach
</div><aside class="client-hub__callout app-reveal"><span aria-hidden="true">☎</span><div><strong>Une validation vraiment humaine</strong><p>Après votre confirmation, le comptoir vous appelle au numéro enregistré avant toute préparation.</p></div><a href="{{ route('profile.edit') }}">Vérifier mon numéro</a></aside></div></section>
@endsection
