@extends('layouts.app')
@section('title', 'Modifier '.$category->name.' — Administration')
@section('admin-title', 'Modifier la catégorie')
@section('content')<div class="admin-shell">@include('admin.partials.header')<div class="container py-4"><form method="POST" action="{{ route('admin.categories.update', $category) }}">@csrf @method('PUT') @include('admin.categories._form', ['submitLabel' => 'Enregistrer'])</form></div></div>@endsection
