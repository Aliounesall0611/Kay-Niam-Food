@extends('layouts.app')
@section('title', 'Modifier '.$product->name.' — Administration')
@section('admin-title', 'Modifier le produit')
@section('content')<div class="admin-shell">@include('admin.partials.header')<div class="container py-4"><form method="POST" enctype="multipart/form-data" action="{{ route('admin.products.update', $product) }}">@csrf @method('PUT') @include('admin.products._form', ['submitLabel' => 'Enregistrer'])</form></div></div>@endsection
