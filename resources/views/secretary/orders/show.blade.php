@extends('layouts.app')
@section('title', 'Commande '.$order->reference.' — Secrétariat')
@section('content')
@php
    $currentStatus = $order->status->value;
    $fallbackLabels = ['pending_validation' => 'En attente de validation', 'customer_unreachable' => 'Client injoignable', 'validated' => 'Validée', 'preparing' => 'En préparation', 'ready' => 'Prête', 'handed_over' => 'Remise', 'delivered' => 'Livrée', 'rejected' => 'Rejetée', 'cancelled' => 'Annulée'];
    $labelFor = fn ($value) => data_get($statusLabels, $value, $fallbackLabels[$value] ?? str_replace('_', ' ', $value));
    $money = static fn ($amount) => number_format((int) $amount, 0, ',', ' ').' F CFA';
    $summary = $paymentSummary ?? [];
    $paymentStatus = data_get($summary, 'status', $order->payment_status?->value ?? 'unpaid');
    $paidAmount = (int) data_get($summary, 'paid_xof', 0);
    $remainingAmount = (int) data_get($summary, 'remaining_xof', max(0, (int) $order->total_xof - $paidAmount));
    $latestPayment = data_get($summary, 'latest');
@endphp
<section class="secretary-shell">
    <header class="secretary-header secretary-header--compact"><div class="container py-4"><a class="secretary-back" href="{{ route('secretary.orders.index') }}">← Retour à la file</a><div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mt-3"><div><p class="secretary-eyebrow mb-1">Ticket {{ $order->reference }}</p><h1 class="secretary-title h2 mb-1">{{ $order->customer_name }}</h1><span class="order-status order-status--{{ $currentStatus }}">{{ $labelFor($currentStatus) }}</span></div><a class="btn btn-kn btn-lg" href="tel:{{ preg_replace('/[^0-9+]/', '', $order->customer_phone) }}">Appeler {{ $order->customer_phone }}</a></div></div></header>
    <div class="container py-4 py-lg-5"><div class="row g-4">
        <div class="col-xl-7">
            <section class="kitchen-ticket mb-4" aria-labelledby="basket-title"><div class="kitchen-ticket__head"><div><p class="catalog-kicker mb-1">Bon de commande</p><h2 class="h4 fw-bold mb-0" id="basket-title">Détail du panier</h2></div><time datetime="{{ $order->created_at->toIso8601String() }}">{{ $order->created_at->translatedFormat('d M Y à H:i') }}</time></div>
                @foreach($order->items as $item)<article class="ticket-line"><strong class="ticket-line__quantity">{{ $item->quantity }}×</strong><div><h3 class="h6 fw-bold mb-1">{{ $item->product_name }}</h3>@if($item->options->isNotEmpty())<ul class="ticket-options">@foreach($item->options as $option)<li>{{ $option->option_name }}</li>@endforeach</ul>@endif @if($item->instructions)<p class="ticket-instruction mb-0">Instruction : {{ $item->instructions }}</p>@endif</div><strong class="text-nowrap">{{ number_format($item->total_xof, 0, ',', ' ') }} F</strong></article>@endforeach
                <div class="ticket-total"><span>Total à encaisser</span><strong>{{ number_format($order->total_xof, 0, ',', ' ') }} F CFA</strong></div>
            </section>
            <section class="cash-register mb-4" aria-labelledby="payment-title">
                <header class="cash-register__head">
                    <div><p class="catalog-kicker mb-1">Caisse</p><h2 class="h4 fw-bold mb-0" id="payment-title">Contrôle du paiement</h2></div>
                    <span class="payment-state payment-state--{{ $paymentStatus }}">{{ data_get(['unpaid' => 'Non payé', 'pending' => 'En attente', 'paid' => 'Payé', 'failed' => 'Échec', 'cancelled' => 'Annulé', 'refunded' => 'Remboursé'], $paymentStatus, ucfirst($paymentStatus)) }}</span>
                </header>
                <div class="cash-figures" aria-label="Récapitulatif des montants">
                    <div><span>Total commande</span><strong>{{ $money(data_get($summary, 'total_xof', $order->total_xof)) }}</strong></div>
                    <div><span>Déjà encaissé</span><strong>{{ $money($paidAmount) }}</strong></div>
                    <div class="cash-figures__balance"><span>Reste à payer</span><strong>{{ $money($remainingAmount) }}</strong></div>
                </div>

                @if($paymentStatus === 'paid')
                    <div class="payment-proof" role="status">
                        <span class="payment-proof__mark" aria-hidden="true">✓</span>
                        <div><strong>Paiement encaissé et enregistré</strong><p class="mb-0">Référence {{ data_get($latestPayment, 'transaction_reference', '—') }}@if(data_get($latestPayment, 'recorder.name')) · par {{ data_get($latestPayment, 'recorder.name') }}@endif @if(data_get($latestPayment, 'paid_at')) · {{ data_get($latestPayment, 'paid_at')->translatedFormat('d M Y à H:i') }}@endif</p></div>
                    </div>
                @elseif($canRecordCashPayment ?? false)
                    <form class="cash-confirmation" method="POST" action="{{ route('secretary.orders.payments.cash', $order) }}">
                        @csrf
                        <input type="hidden" name="idempotency_key" value="{{ $cashPaymentToken }}">
                        <div class="cash-confirmation__notice"><strong>Encaissement en espèces</strong><p class="mb-0">Vérifiez que vous avez physiquement reçu <strong>{{ $money($remainingAmount) }}</strong>. Cette action financière est définitive.</p></div>
                        <div class="form-check cash-confirmation__check">
                            <input class="form-check-input" type="checkbox" value="1" id="cash-confirmed" name="cash_confirmed" required>
                            <label class="form-check-label" for="cash-confirmed">Je confirme avoir compté et reçu la totalité des espèces.</label>
                        </div>
                        <button class="btn btn-kn btn-lg w-100" type="submit" data-confirm="Deuxième confirmation : enregistrer définitivement ce paiement en espèces ?">Enregistrer {{ $money($remainingAmount) }} reçus</button>
                    </form>
                @else
                    <div class="cash-unavailable"><strong>Encaissement indisponible</strong><p class="mb-0">La commande doit être validée et prête à être encaissée avant cette action.</p></div>
                @endif
            </section>
            <section class="operator-panel mb-4"><h2 class="h5 fw-bold">Client et retrait</h2><dl class="operator-details"><dt>Nom</dt><dd>{{ $order->customer_name }}</dd><dt>Téléphone</dt><dd><a class="phone-link" href="tel:{{ preg_replace('/[^0-9+]/', '', $order->customer_phone) }}">{{ $order->customer_phone }}</a></dd><dt>Mode</dt><dd>{{ $order->order_type->value === 'pickup' ? 'Retrait au fast-food' : 'Livraison' }}</dd>@if($order->delivery_address)<dt>Adresse</dt><dd>{{ $order->delivery_address }}</dd>@endif @if($order->customer_notes)<dt>Note client</dt><dd class="customer-note">{{ $order->customer_notes }}</dd>@endif</dl></section>
            <section class="operator-panel"><h2 class="h5 fw-bold mb-3">Chronologie</h2><ol class="order-timeline mb-0">@forelse($order->statusHistory->sortBy('created_at') as $history)<li><strong>{{ $labelFor($history->new_status->value) }}</strong><div class="small text-secondary">{{ $history->created_at->translatedFormat('d M à H:i') }}@if($history->changedBy) · {{ $history->changedBy->name }}@endif</div>@if($history->reason)<p class="small mb-0 mt-1">{{ $history->reason }}</p>@endif</li>@empty<li><strong>Commande enregistrée</strong></li>@endforelse</ol></section>
        </div>
        <aside class="col-xl-5"><section class="action-console"><p class="catalog-kicker mb-1">Action suivante</p><h2 class="h4 fw-bold mb-2">Faire avancer la commande</h2><p class="text-secondary small">Le client doit être joint avant validation. Chaque changement est conservé dans l'historique.</p>
            @if(count($allowedTransitions))
                <form method="POST" action="{{ route('secretary.orders.transition', $order) }}">@csrf @method('PATCH')<input type="hidden" name="expected_status" value="{{ $currentStatus }}">
                    <fieldset class="transition-list"><legend class="visually-hidden">Choisir le nouveau statut</legend>@foreach($allowedTransitions as $transition)@php $value = $transition instanceof \BackedEnum ? $transition->value : (is_array($transition) ? ($transition['value'] ?? '') : (string) $transition); @endphp<label class="transition-choice"><input type="radio" name="status" value="{{ $value }}" @checked(old('status') === $value) required><span><strong>{{ $labelFor($value) }}</strong><small>{{ in_array($value, ['rejected', 'customer_unreachable', 'cancelled'], true) ? 'Motif obligatoire' : 'Progression immédiate' }}</small></span></label>@endforeach</fieldset>
                    @error('status')<p class="invalid-feedback d-block">{{ $message }}</p>@enderror
                    <div class="mt-3"><label class="form-label" for="reason">Motif <span class="text-secondary fw-normal">(requis pour rejet ou client injoignable)</span></label><textarea class="form-control @error('reason') is-invalid @enderror" id="reason" name="reason" rows="3" maxlength="500">{{ old('reason') }}</textarea>@error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="mt-3"><label class="form-label" for="notes">Notes internes</label><textarea class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes" rows="3" maxlength="1000" placeholder="Visible uniquement par l'équipe">{{ old('notes', $order->secretary_notes) }}</textarea>@error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <button class="btn btn-kn btn-lg w-100 mt-4" type="submit" data-confirm-values="rejected,cancelled" data-confirm-field="status" data-confirm="Confirmer cette action définitive ?">Enregistrer l'action</button>
                </form>
            @else
                <div class="action-complete"><span aria-hidden="true">✓</span><strong>Aucune action requise</strong><p class="mb-0">Cette commande est arrivée à son état final.</p></div>
            @endif
        </section></aside>
    </div></div>
</section>
@endsection
