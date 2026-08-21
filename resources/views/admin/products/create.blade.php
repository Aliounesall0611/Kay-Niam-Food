@extends('layouts.app')
@section('title', 'Nouveau produit — Administration')
@section('admin-title', 'Nouveau produit')
@section('content')<div class="admin-shell">@include('admin.partials.header')<div class="container py-4"><form method="POST" enctype="multipart/form-data" action="{{ route('admin.products.store') }}">@csrf @include('admin.products._form', ['submitLabel' => 'Créer le produit'])</form></div></div>@endsection
