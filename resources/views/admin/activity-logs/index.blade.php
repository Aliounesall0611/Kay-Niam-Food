@extends('layouts.app')
@section('title', 'Journal de sécurité — Administration')
@section('content')
<section class="trust-register security-ledger-page">
    <header class="trust-register__header"><div class="container py-4 py-lg-5">
        <p class="trust-kicker mb-2">Traçabilité • Registre immuable</p>
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-4"><div><h1 class="trust-title mb-2">Les faits.<br><span>Sans réécriture.</span></h1><p class="trust-intro mb-0">Chaque action sensible reste datée, attribuée et consultable par l’administrateur.</p></div><div class="immutable-stamp"><span>Journal</span><strong>Immuable</strong><small>lecture seule</small></div></div>
        <div class="mt-4">@include('admin.partials.nav')</div>
    </div></header>
    <div class="container py-4 py-lg-5">
        <form class="trust-filters mb-4" method="GET" action="{{ route('admin.activity-logs.index') }}">
            <div><p class="trust-kicker mb-1">Inspection ciblée</p><h2 class="h5 fw-bold mb-0">Filtrer les événements</h2></div>
            <div class="row g-3 align-items-end mt-1">
                <div class="col-lg-4"><label class="form-label" for="search">Acteur, cible ou adresse IP</label><input class="form-control" id="search" name="search" type="search" maxlength="100" value="{{ data_get($filters, 'search') }}" placeholder="Nom, e-mail, identifiant…"></div>
                <div class="col-sm-6 col-lg-3"><label class="form-label" for="action">Action</label><select class="form-select" id="action" name="action"><option value="">Toutes les actions</option>@foreach($actions as $action)<option value="{{ $action }}" @selected(data_get($filters, 'action') === $action)>{{ str_replace(['.', '_'], ' ', ucfirst($action)) }}</option>@endforeach</select></div>
                <div class="col-sm-6 col-lg-2"><label class="form-label" for="from">Du</label><input class="form-control" id="from" name="from" type="date" value="{{ data_get($filters, 'from') }}"></div>
                <div class="col-sm-6 col-lg-2"><label class="form-label" for="to">Au</label><input class="form-control" id="to" name="to" type="date" value="{{ data_get($filters, 'to') }}"></div>
                <div class="col-sm-6 col-lg-1 d-grid"><button class="btn btn-kn" type="submit" aria-label="Appliquer les filtres">Filtrer</button></div>
            </div>
            @if(array_filter((array) $filters))<a class="trust-reset" href="{{ route('admin.activity-logs.index') }}">Effacer les filtres</a>@endif
        </form>
        <section class="security-ledger" aria-labelledby="logs-title">
            <header><div><p class="trust-kicker mb-1">Entrées scellées</p><h2 class="h4 fw-bold mb-0" id="logs-title">Journal des actions</h2></div><span>{{ number_format((int) $logs->total(), 0, ',', ' ') }} événement(s)</span></header>
            <div class="security-ledger__labels" aria-hidden="true"><span>Date</span><span>Action</span><span>Acteur</span><span>Cible</span><span>Adresse IP</span><span>Détail</span></div>
            @forelse($logs as $log)
                <article class="security-ledger-row"><div data-label="Date"><time datetime="{{ $log->created_at->toIso8601String() }}"><strong>{{ $log->created_at->format('d/m/Y') }}</strong><small>{{ $log->created_at->format('H:i:s') }}</small></time></div><div data-label="Action"><span class="security-action">{{ str_replace(['.', '_'], ' ', ucfirst($log->action)) }}</span></div><div data-label="Acteur"><strong>{{ $log->user?->name ?? 'Système' }}</strong><small>{{ $log->user?->email ?? '—' }}</small></div><div data-label="Cible"><strong>{{ $log->subject_type ? class_basename($log->subject_type) : '—' }}</strong><small class="font-monospace">{{ $log->subject_id ? \Illuminate\Support\Str::limit($log->subject_id, 13) : 'Sans cible' }}</small></div><div data-label="Adresse IP"><code>{{ $log->ip_address ?: '—' }}</code></div><div data-label="Détail"><a class="btn btn-sm btn-outline-kn" href="{{ route('admin.activity-logs.show', $log) }}">Inspecter</a></div></article>
            @empty<div class="trust-empty"><span aria-hidden="true">✓</span><h3>Aucun événement trouvé</h3><p>Aucune entrée ne correspond aux critères sélectionnés.</p><a class="btn btn-outline-kn" href="{{ route('admin.activity-logs.index') }}">Réinitialiser</a></div>@endforelse
        </section>
        @if($logs->hasPages())<nav class="mt-4" aria-label="Pagination du journal">{{ $logs->withQueryString()->links() }}</nav>@endif
    </div>
</section>
@endsection
