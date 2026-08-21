@extends('layouts.app')
@section('title', 'Entrée du journal — Administration')
@section('content')
@php
    $humanKey = static fn ($key) => ucfirst(str_replace('_', ' ', (string) $key));
    $isSensitiveKey = static fn ($key) => (bool) preg_match('/(?:password|passwd|token|secret|api[_-]?key|private[_-]?key|otp|pin|remember[_-]?token|authorization|cookie)/i', (string) $key);
    $redact = static function ($value) use (&$redact, $isSensitiveKey) {
        if (! is_array($value)) return $value;
        $clean = [];
        foreach ($value as $key => $entry) $clean[$key] = $isSensitiveKey($key) ? '[MASQUÉ]' : $redact($entry);
        return $clean;
    };
    $safeValue = static function ($value) use ($redact) {
        if (is_bool($value)) return $value ? 'Oui' : 'Non';
        if (is_null($value)) return '—';
        if (is_array($value)) return json_encode($redact($value), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return (string) $value;
    };
@endphp
<section class="trust-register security-ledger-page">
    <header class="trust-register__header trust-register__header--compact"><div class="container py-4"><a class="trust-back" href="{{ route('admin.activity-logs.index') }}">← Retour au journal</a><div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mt-3"><div><p class="trust-kicker mb-1">Entrée scellée</p><h1 class="trust-detail-title mb-1">{{ data_get($actionLabels, $log->action, str_replace(['.', '_'], ' ', ucfirst($log->action))) }}</h1><p class="trust-intro mb-0">Enregistrée le {{ $log->created_at->format('d/m/Y à H:i:s') }}</p></div><span class="immutable-chip">Lecture seule</span></div><div class="mt-4">@include('admin.partials.nav')</div></div></header>
    <div class="container py-4 py-lg-5">
        <div class="row g-4">
            <div class="col-lg-4"><aside class="audit-identity"><p class="trust-kicker mb-3">Contexte de l’action</p><dl><div><dt>Acteur</dt><dd>{{ $log->user?->name ?? 'Système' }}</dd></div><div><dt>Compte</dt><dd>{{ $log->user?->email ?? '—' }}</dd></div><div><dt>Adresse IP</dt><dd><code>{{ $log->ip_address ?: '—' }}</code></dd></div><div><dt>Type de cible</dt><dd>{{ $log->subject_type ? class_basename($log->subject_type) : '—' }}</dd></div><div><dt>Identifiant cible</dt><dd class="font-monospace text-break">{{ $log->subject_id ?: '—' }}</dd></div><div><dt>Identifiant journal</dt><dd class="font-monospace text-break">{{ $log->id }}</dd></div></dl></aside></div>
            <div class="col-lg-8"><section class="audit-comparison" aria-labelledby="changes-title"><header><p class="trust-kicker mb-1">Comparaison lisible</p><h2 class="h4 fw-bold mb-0" id="changes-title">Valeurs enregistrées</h2></header>
                @php $keys = collect(array_keys($log->old_values ?? []))->merge(array_keys($log->new_values ?? []))->unique(); @endphp
                @if($keys->isNotEmpty())<div class="audit-comparison__labels" aria-hidden="true"><span>Champ</span><span>Avant</span><span>Après</span></div>@foreach($keys as $key)<div class="audit-change-row"><strong>{{ $humanKey($key) }}</strong><div data-label="Avant">{{ $isSensitiveKey($key) ? '[MASQUÉ]' : $safeValue(data_get($log->old_values, $key)) }}</div><div data-label="Après">{{ $isSensitiveKey($key) ? '[MASQUÉ]' : $safeValue(data_get($log->new_values, $key)) }}</div></div>@endforeach
                @else<div class="trust-empty trust-empty--small"><h3>Aucune valeur comparative</h3><p>Cette action atteste un événement sans modification de champs enregistrée.</p></div>@endif
            </section><p class="audit-note mt-3 mb-0"><strong>Intégrité :</strong> cette page restitue le journal en lecture seule. Les secrets, mots de passe et jetons ne doivent jamais y être stockés.</p></div>
        </div>
    </div>
</section>
@endsection
