@extends('layouts.app')
@section('title', 'Nouvelle promotion — Administration')
@section('admin-title', 'Nouveau code promotionnel')
@section('content')
<div class="admin-shell promotion-admin">@include('admin.partials.header')<div class="container py-4 py-lg-5"><div class="mb-4"><p class="catalog-kicker mb-1">Offre maîtrisée</p><h2 class="h4 fw-bold mb-1">Composez votre coupon gourmand</h2><p class="text-secondary mb-0">Les dates et limites protègent votre marge sans compliquer l’expérience client.</p></div><form method="POST" action="{{ route('admin.promotions.store') }}">@csrf @include('admin.promotions._form', ['submitLabel' => 'Créer la promotion'])</form></div></div>
@endsection
