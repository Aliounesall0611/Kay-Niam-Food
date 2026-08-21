@extends('layouts.app')

@section('title', 'Notifications — Kaay Niam Food')

@section('content')
<div class="notification-centre">
    <header class="notification-header">
        <div class="container py-4 py-lg-5">
            @if(auth()->user()->role->value === 'admin')
                @include('admin.partials.nav')
            @else
                @include('secretary.partials.nav')
            @endif

            <div class="row align-items-end g-4 mt-2">
                <div class="col-lg-8">
                    <p class="notification-kicker mb-2">Centre d’alertes · comptoir</p>
                    <h1 class="notification-title mb-3">Les commandes<br><span>qui attendent.</span></h1>
                    <p class="notification-intro mb-0">Consultez les nouvelles commandes et ouvrez directement le ticket à traiter.</p>
                </div>
                <div class="col-lg-4 d-flex justify-content-lg-end">
                    <div class="counter-bell" aria-label="{{ $staffUnreadNotifications }} notification(s) non lue(s)">
                        <span>Non lues</span>
                        <strong>{{ $staffUnreadNotifications }}</strong>
                        <small>à vérifier au comptoir</small>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="container py-4 py-lg-5">
        <div class="notification-toolbar mb-4">
            <div>
                <p class="notification-kicker mb-1">Fil opérationnel</p>
                <h2 class="h4 mb-1 fw-bold">Alertes de commande</h2>
                <p class="mb-0 text-secondary">Les plus récentes apparaissent en premier.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-outline-kn" href="{{ route('staff.notifications.index') }}">Actualiser</a>
                @if($staffUnreadNotifications > 0)
                    <form method="POST" action="{{ route('staff.notifications.read-all') }}">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-kn" type="submit">Tout marquer comme lu</button>
                    </form>
                @endif
            </div>
        </div>

        @if($notifications->isEmpty())
            <section class="notification-empty" aria-labelledby="empty-notifications-title">
                <span class="notification-empty__bell" aria-hidden="true">✓</span>
                <h2 id="empty-notifications-title">Le comptoir est à jour</h2>
                <p>Aucune alerte de commande pour le moment. Vous pouvez actualiser cette page quand une nouvelle commande arrive.</p>
                <a class="btn btn-outline-kn" href="{{ route('staff.notifications.index') }}">Actualiser les alertes</a>
            </section>
        @else
            <div class="notification-stack" aria-label="Liste des notifications">
                @foreach($notifications as $notification)
                    @php
                        $data = is_array($notification->data) ? $notification->data : [];
                        $isUnread = is_null($notification->read_at);
                        $reference = $data['reference'] ?? 'Commande archivée';
                        $title = $data['title'] ?? 'Mise à jour de commande';
                        $message = $data['message'] ?? 'Une commande nécessite votre attention.';
                        $customerName = $data['customer_name'] ?? 'Client non renseigné';
                        $customerPhone = $data['customer_phone'] ?? null;
                        $totalXof = isset($data['total_xof']) && is_numeric($data['total_xof']) ? (int) $data['total_xof'] : null;
                    @endphp
                    <article class="notification-ticket {{ $isUnread ? 'is-unread' : 'is-read' }}">
                        <div class="notification-ticket__rail" aria-hidden="true"></div>
                        <div class="notification-ticket__body">
                            <div class="notification-ticket__head">
                                <div>
                                    <span class="notification-read-state">{{ $isUnread ? 'Non lue · action requise' : 'Déjà consultée' }}</span>
                                    <h2>{{ $title }}</h2>
                                </div>
                                <time datetime="{{ $notification->created_at?->toIso8601String() }}">{{ $notification->created_at?->diffForHumans() ?? 'Date indisponible' }}</time>
                            </div>

                            <p class="notification-ticket__message">{{ $message }}</p>

                            <dl class="notification-ticket__facts">
                                <div><dt>Référence</dt><dd>{{ $reference }}</dd></div>
                                <div><dt>Client</dt><dd>{{ $customerName }}</dd></div>
                                <div><dt>Téléphone</dt><dd>{{ $customerPhone ?: 'Non renseigné' }}</dd></div>
                                <div><dt>Montant</dt><dd>{{ $totalXof !== null ? number_format($totalXof, 0, ',', ' ').' F CFA' : 'Non renseigné' }}</dd></div>
                            </dl>
                        </div>
                        <div class="notification-ticket__action">
                            <form method="POST" action="{{ route('staff.notifications.open', $notification) }}">
                                @csrf
                                @method('PATCH')
                                <button class="btn btn-kn w-100" type="submit">
                                    {{ $isUnread ? 'Ouvrir et marquer lue' : 'Ouvrir la commande' }}
                                    <span aria-hidden="true">→</span>
                                </button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>

            @if(method_exists($notifications, 'links'))
                <div class="mt-4" aria-label="Pagination des notifications">{{ $notifications->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection
