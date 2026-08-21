@extends('layouts.app')
@section('title', 'Nouvelle catégorie — Administration')
@section('admin-title', 'Nouvelle catégorie')
@section('content')<div class="admin-shell">@include('admin.partials.header')<div class="container py-4"><form method="POST" action="{{ route('admin.categories.store') }}">@csrf @include('admin.categories._form', ['submitLabel' => 'Créer la catégorie'])</form></div></div>@endsection
