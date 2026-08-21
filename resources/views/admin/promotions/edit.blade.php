@extends('layouts.app')
@section('title', 'Modifier '.$promotion->code.' — Administration')
@section('admin-title', 'Modifier la promotion')
@section('content')
<div class="admin-shell promotion-admin">@include('admin.partials.header')<div class="container py-4 py-lg-5"><div class="mb-4"><p class="catalog-kicker mb-1">Coupon {{ $promotion->code }}</p><h2 class="h4 fw-bold mb-1">Ajustez l’offre sans ambiguïté</h2><p class="text-secondary mb-0">Les commandes déjà enregistrées conservent leur remise d’origine.</p></div><form method="POST" action="{{ route('admin.promotions.update', $promotion) }}">@csrf @method('PUT') @include('admin.promotions._form', ['submitLabel' => 'Enregistrer les modifications'])</form></div></div>
@endsection
