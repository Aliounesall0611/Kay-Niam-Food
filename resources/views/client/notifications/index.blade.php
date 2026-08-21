@extends('layouts.app')

@section('title', 'Mes notifications — Kaay Niam Food')

@section('content')
<div class="client-notification-centre">
    <header class="client-notification-hero">
        <div class="container py-4 py-lg-5">
            <div class="row align-items-center g-4">
                <div class="col-lg-9">
                    <p class="client-notification-kicker mb-2">Votre fil de préparation</p>
                    <h1 class="client-notification-title mb-3">Ça mijote.<br><span>Suivez votre commande.</span></h1>
                    <p class="client-notification-intro mb-0">Chaque étape importante apparaît ici, de la validation jusqu’à la remise de votre commande.</p>
                </div>
                <div class="col-lg-3">
                    <div class="client-progress-seal" aria-label="{{ $clientUnreadNotifications }} notification(s) non lue(s)">
                        <strong>{{ $clientUnreadNotifications }}</strong>
                        <span>{{ $clientUnreadNotifications > 1 ? 'étapes à découvrir' : 'étape à découvrir' }}</span>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="container py-4 py-lg-5">
        <section class="client-feed-intro mb-4" aria-labelledby="client-feed-title">
            <div class="client-feed-intro__copy">
                <p class="client-notification-kicker mb-1">Actualités de vos commandes</p>
                <h2 id="client-feed-title" class="h4 mb-1 fw-bold">Vos dernières étapes</h2>
                <p class="mb-0 text-secondary">Les nouvelles informations sont affichées en premier.</p>
            </div>
            <div class="client-feed-intro__actions">
                <a class="btn btn-outline-kn" href="{{ route('client.notifications.index') }}">Actualiser</a>
                @if($clientUnreadNotifications > 0)
                    <form method="POST" action="{{ route('client.notifications.read-all') }}">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-kn" type="submit">Tout marquer comme lu</button>
                    </form>
                @endif
            </div>
        </section>

        @if($notifications->isEmpty())
            <section class="client-notification-empty" aria-labelledby="client-empty-notifications-title">
                <span class="client-notification-empty__mark" aria-hidden="true">✓</span>
                <h2 id="client-empty-notifications-title">Tout est calme pour le moment</h2>
                <p>Dès que votre commande avance, son actualité apparaîtra ici. Vous pouvez aussi consulter directement vos commandes.</p>
                <a class="btn btn-kn" href="{{ route('client.orders.index') }}">Voir mes commandes</a>
            </section>
        @else
            <ol class="client-preparation-timeline" aria-label="Historique de préparation de vos commandes">
                @foreach($notifications as $notification)
                    @php
                        $data = is_array($notification->data) ? $notification->data : [];
                        $isUnread = is_null($notification->read_at);
                        $reference = $data['reference'] ?? 'Référence indisponible';
                        $status = $data['status'] ?? null;
                        $statusLabel = $status ? ($statusLabels[$status] ?? str_replace('_', ' ', $status)) : 'Suivi en cours';
                        $title = $data['title'] ?? 'Mise à jour de votre commande';
                        $message = $data['message'] ?? 'Une nouvelle information est disponible pour votre commande.';
                    @endphp
                    <li class="client-preparation-step {{ $isUnread ? 'is-unread' : 'is-read' }}">
                        <div class="client-preparation-step__marker" aria-hidden="true"><span>{{ $loop->iteration }}</span></div>
                        <article class="client-update-slip">
                            @if($isUnread)<span class="client-new-stamp">Nouveau</span>@endif
                            <div class="client-update-ticket__content">
                            <div class="client-update-ticket__head">
                                <div>
                                    <span class="client-read-state">{{ $isUnread ? 'Non lue · nouvelle étape' : 'Déjà consultée' }}</span>
                                    <h2>{{ $title }}</h2>
                                </div>
                                <time datetime="{{ $notification->created_at?->toIso8601String() }}">{{ $notification->created_at?->translatedFormat('d M Y à H:i') ?? 'Date indisponible' }}</time>
                            </div>
                            <p class="client-update-ticket__message">{{ $message }}</p>
                            <dl class="client-update-ticket__facts">
                                <div><dt>Commande</dt><dd>{{ $reference }}</dd></div>
                                <div><dt>Étape actuelle</dt><dd><span class="client-order-status">{{ $statusLabel }}</span></dd></div>
                            </dl>
                            <form class="client-update-ticket__action" method="POST" action="{{ route('client.notifications.open', $notification) }}">
                                @csrf
                                @method('PATCH')
                                <button class="{{ $isUnread ? 'btn btn-kn' : 'client-text-action' }}" type="submit">{{ $isUnread ? 'Lire et voir le suivi' : 'Revoir le suivi' }} <span aria-hidden="true">→</span></button>
                            </form>
                            </div>
                        </article>
                    </li>
                @endforeach
            </ol>

            @if(method_exists($notifications, 'links'))
                <div class="mt-4" aria-label="Pagination des notifications">{{ $notifications->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection
