@extends('layouts.app')
@section('title', 'Promotions — Administration')
@section('admin-title', 'Promotions')
@section('content')
<div class="admin-shell promotion-admin">
    @include('admin.partials.header')
    <div class="container py-4 py-lg-5">
        <div class="promotion-intro mb-4">
            <div>
                <p class="catalog-kicker mb-1">Coupons gourmands</p>
                <h2 class="h3 fw-black mb-2">Créez une bonne raison de revenir.</h2>
                <p class="text-secondary mb-0">Planifiez les remises, maîtrisez leurs limites et suivez leur disponibilité en un coup d’œil.</p>
            </div>
            <a class="btn btn-kn btn-lg" href="{{ route('admin.promotions.create') }}">Créer un code</a>
        </div>

        @if($promotions->isEmpty())
            <section class="promotion-empty" aria-labelledby="promotion-empty-title">
                <span class="promotion-empty__percent" aria-hidden="true">%</span>
                <h2 class="h4 fw-bold" id="promotion-empty-title">Aucun coupon en circulation</h2>
                <p class="text-secondary">Lancez votre première offre avec une période et des limites bien définies.</p>
                <a class="btn btn-kn" href="{{ route('admin.promotions.create') }}">Créer la première promotion</a>
            </section>
        @else
            <div class="promotion-stack">
                @foreach($promotions as $promotion)
                    @php
                        $now = now();
                        $isExhausted = $promotion->usage_limit !== null && $promotion->usage_count >= $promotion->usage_limit;
                        $state = !$promotion->is_active ? 'inactive' : ($isExhausted ? 'exhausted' : ($promotion->starts_at->isFuture() ? 'scheduled' : ($promotion->ends_at->isPast() ? 'expired' : 'active')));
                        $stateLabel = ['inactive' => 'Désactivée', 'exhausted' => 'Épuisée', 'scheduled' => 'Programmée', 'expired' => 'Expirée', 'active' => 'Active'][$state];
                    @endphp
                    <article class="promotion-coupon promotion-coupon--{{ $state }}">
                        <div class="promotion-coupon__value">
                            <span>{{ ($promotion->discount_type->value ?? $promotion->discount_type) === 'percentage' ? $promotion->value.' %' : number_format($promotion->value, 0, ',', ' ').' F' }}</span>
                            <small>de remise</small>
                        </div>
                        <div class="promotion-coupon__body">
                            <div class="d-flex flex-wrap justify-content-between gap-2 align-items-start">
                                <div>
                                    <span class="promotion-state promotion-state--{{ $state }}">{{ $stateLabel }}</span>
                                    <h2 class="h5 fw-bold mt-2 mb-1">{{ $promotion->name }}</h2>
                                </div>
                                <code class="promotion-code">{{ $promotion->code }}</code>
                            </div>
                            <dl class="promotion-facts">
                                <div><dt>Période</dt><dd>{{ $promotion->starts_at->format('d/m/Y H:i') }} → {{ $promotion->ends_at->format('d/m/Y H:i') }}</dd></div>
                                <div><dt>Minimum</dt><dd>{{ $promotion->minimum_order_xof ? number_format($promotion->minimum_order_xof, 0, ',', ' ').' F CFA' : 'Aucun' }}</dd></div>
                                <div><dt>Utilisations</dt><dd>{{ $promotion->usage_count }}{{ $promotion->usage_limit !== null ? ' / '.$promotion->usage_limit : ' / illimité' }}</dd></div>
                            </dl>
                        </div>
                        <div class="promotion-coupon__actions">
                            <a class="btn btn-outline-kn" href="{{ route('admin.promotions.edit', $promotion) }}">Modifier</a>
                            <form method="POST" action="{{ route('admin.promotions.destroy', $promotion) }}" data-confirm="Supprimer définitivement ce code promotionnel ?">
                                @csrf @method('DELETE')
                                <button class="btn btn-link text-danger" type="submit">Supprimer</button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>
            @if(method_exists($promotions, 'links'))<div class="mt-4">{{ $promotions->links() }}</div>@endif
        @endif
    </div>
</div>
@endsection
