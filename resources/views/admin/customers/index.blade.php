@extends('layouts.app')
@section('title', 'Registre des clients — Administration')
@section('content')
@php $money = static fn ($amount) => number_format((int) $amount, 0, ',', ' ').' F'; @endphp
<section class="trust-register">
    <header class="trust-register__header"><div class="container py-4 py-lg-5">
        <p class="trust-kicker mb-2">Registre clients • Accès administrateur</p>
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-4">
            <div><h1 class="trust-title mb-2">Chaque client.<br><span>Un lien de confiance.</span></h1><p class="trust-intro mb-0">Consultez l’activité des comptes et intervenez avec une trace claire de chaque décision.</p></div>
            <div class="trust-seal" aria-label="{{ data_get($metrics, 'active', 0) }} comptes actifs"><strong>{{ number_format((int) data_get($metrics, 'active', 0), 0, ',', ' ') }}</strong><span>comptes actifs</span><small>{{ now()->format('d.m.Y') }}</small></div>
        </div>
        <div class="mt-4">@include('admin.partials.nav')</div>
    </div></header>

    <div class="container py-4 py-lg-5">
        <section class="trust-metrics mb-4" aria-label="Indicateurs clients">
            <article><span>Clients inscrits</span><strong>{{ number_format((int) data_get($metrics, 'total', 0), 0, ',', ' ') }}</strong><small>Total au registre</small></article>
            <article><span>Comptes actifs</span><strong>{{ number_format((int) data_get($metrics, 'active', 0), 0, ',', ' ') }}</strong><small>Peuvent commander</small></article>
            <article class="is-alert"><span>Comptes suspendus</span><strong>{{ number_format((int) data_get($metrics, 'inactive', 0), 0, ',', ' ') }}</strong><small>Accès temporairement bloqué</small></article>
        </section>

        <form class="trust-filters mb-4" method="GET" action="{{ route('admin.customers.index') }}">
            <div><p class="trust-kicker mb-1">Recherche prudente</p><h2 class="h5 fw-bold mb-0">Retrouver un compte</h2></div>
            <div class="row g-3 align-items-end mt-1">
                <div class="col-lg-7"><label class="form-label" for="search">Nom, téléphone ou e-mail</label><input class="form-control" id="search" name="search" type="search" maxlength="100" value="{{ data_get($filters, 'search') }}" placeholder="Ex. Awa, 77 000 00 00…"></div>
                <div class="col-sm-7 col-lg-3"><label class="form-label" for="active">État du compte</label><select class="form-select" id="active" name="active"><option value="">Tous les comptes</option><option value="1" @selected(data_get($filters, 'active') === '1')>Actifs</option><option value="0" @selected(data_get($filters, 'active') === '0')>Suspendus</option></select></div>
                <div class="col-sm-5 col-lg-2 d-grid"><button class="btn btn-kn" type="submit">Appliquer</button></div>
            </div>
            @if(data_get($filters, 'search') || data_get($filters, 'active') !== null)<a class="trust-reset" href="{{ route('admin.customers.index') }}">Effacer les filtres</a>@endif
        </form>

        <section class="trust-ledger" aria-labelledby="customers-title">
            <header><div><p class="trust-kicker mb-1">Fiches enregistrées</p><h2 class="h4 fw-bold mb-0" id="customers-title">Répertoire clients</h2></div><span>{{ number_format((int) $customers->total(), 0, ',', ' ') }} résultat(s)</span></header>
            <div class="trust-ledger__labels" aria-hidden="true"><span>Client</span><span>Coordonnées</span><span>Commandes</span><span>Dépenses</span><span>État</span><span>Dossier</span></div>
            @forelse($customers as $customer)
                <article class="customer-ledger-row {{ $customer->is_active ? '' : 'is-inactive' }}">
                    <div data-label="Client"><span class="customer-monogram" aria-hidden="true">{{ Illuminate\Support\Str::upper(Illuminate\Support\Str::substr($customer->name, 0, 1)) }}</span><div><strong>{{ $customer->name }}</strong><small>Inscrit le {{ $customer->created_at->format('d/m/Y') }}</small></div></div>
                    <div data-label="Coordonnées"><a href="tel:{{ $customer->phone }}">{{ $customer->phone }}</a><small>{{ $customer->email ?: 'E-mail non renseigné' }}</small></div>
                    <div data-label="Commandes"><strong>{{ number_format((int) ($customer->orders_count ?? 0), 0, ',', ' ') }}</strong><small>commande(s)</small></div>
                    <div data-label="Dépenses">@if(isset($customer->spent_xof))<strong>{{ $money($customer->spent_xof) }}</strong><small>montant encaissé</small>@else<strong>—</strong><small>Donnée indisponible</small>@endif</div>
                    <div data-label="État"><span class="trust-state trust-state--{{ $customer->is_active ? 'active' : 'inactive' }}">{{ $customer->is_active ? 'Actif' : 'Suspendu' }}</span></div>
                    <div data-label="Dossier"><a class="btn btn-sm btn-outline-kn" href="{{ route('admin.customers.show', $customer) }}">Ouvrir la fiche</a></div>
                </article>
            @empty
                <div class="trust-empty"><span aria-hidden="true">0</span><h3>Aucun client trouvé</h3><p>Modifiez les filtres pour retrouver un compte dans le registre.</p><a class="btn btn-outline-kn" href="{{ route('admin.customers.index') }}">Réinitialiser</a></div>
            @endforelse
        </section>
        @if($customers->hasPages())<nav class="mt-4" aria-label="Pagination des clients">{{ $customers->withQueryString()->links() }}</nav>@endif
    </div>
</section>
@endsection
