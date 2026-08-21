@include('partials.errors')
<section class="promotion-editor" aria-labelledby="promotion-editor-title">
    <div class="promotion-editor__stub" aria-hidden="true">
        <span>Aperçu du code</span>
        <strong>{{ old('code', $promotion->code ?? 'MIAM20') }}</strong>
        <small>Bon goût • Bonheur • Partage</small>
    </div>
    <div class="promotion-editor__fields">
        <div class="row g-4">
            <div class="col-md-7"><label class="form-label" for="name">Nom interne</label><input class="form-control form-control-lg" id="name" name="name" value="{{ old('name', $promotion->name ?? '') }}" maxlength="160" required><div class="form-text">Visible uniquement par l’équipe.</div></div>
            <div class="col-md-5"><label class="form-label" for="code">Code client</label><input class="form-control form-control-lg promotion-code-input" id="code" name="code" value="{{ old('code', $promotion->code ?? '') }}" maxlength="32" autocomplete="off" autocapitalize="characters" spellcheck="false" required><div class="form-text">Lettres et chiffres, sans espace.</div></div>
            @php($discountType = isset($promotion) ? ($promotion->discount_type->value ?? $promotion->discount_type) : '')
            <div class="col-md-5"><label class="form-label" for="discount_type">Type de remise</label><select class="form-select" id="discount_type" name="discount_type" required><option value="percentage" @selected(old('discount_type', $discountType) === 'percentage')>Pourcentage (%)</option><option value="fixed_amount" @selected(old('discount_type', $discountType) === 'fixed_amount')>Montant fixe (F CFA)</option></select></div>
            <div class="col-md-3"><label class="form-label" for="value">Valeur</label><input class="form-control" type="number" min="1" step="1" id="value" name="value" value="{{ old('value', $promotion->value ?? '') }}" required></div>
            <div class="col-md-4"><label class="form-label" for="minimum_order_xof">Commande minimale</label><div class="input-group"><input class="form-control" type="number" min="0" step="1" id="minimum_order_xof" name="minimum_order_xof" value="{{ old('minimum_order_xof', $promotion->minimum_order_xof ?? 0) }}"><span class="input-group-text">F CFA</span></div></div>
            <div class="col-md-6"><label class="form-label" for="starts_at">Début de validité</label><input class="form-control" type="datetime-local" id="starts_at" name="starts_at" value="{{ old('starts_at', isset($promotion) ? $promotion->starts_at?->format('Y-m-d\\TH:i') : '') }}" required></div>
            <div class="col-md-6"><label class="form-label" for="ends_at">Fin de validité</label><input class="form-control" type="datetime-local" id="ends_at" name="ends_at" value="{{ old('ends_at', isset($promotion) ? $promotion->ends_at?->format('Y-m-d\\TH:i') : '') }}" required></div>
            <div class="col-md-6"><label class="form-label" for="maximum_discount_xof">Plafond de remise</label><div class="input-group"><input class="form-control" type="number" min="1" step="1" id="maximum_discount_xof" name="maximum_discount_xof" value="{{ old('maximum_discount_xof', $promotion->maximum_discount_xof ?? '') }}" placeholder="Sans plafond"><span class="input-group-text">F CFA</span></div><div class="form-text">Utile pour limiter une remise en pourcentage.</div></div>
            <div class="col-md-6"><label class="form-label" for="usage_limit">Nombre total d’utilisations</label><input class="form-control" type="number" min="1" step="1" id="usage_limit" name="usage_limit" value="{{ old('usage_limit', $promotion->usage_limit ?? '') }}" placeholder="Illimité"><div class="form-text">Laissez vide pour ne pas limiter.</div></div>
            <div class="col-12"><div class="form-check form-switch promotion-active-switch"><input type="hidden" name="is_active" value="0"><input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $promotion->is_active ?? true))><label class="form-check-label" for="is_active"><strong>Code activé</strong><span>Il sera utilisable uniquement pendant la période définie et dans la limite des quotas.</span></label></div></div>
        </div>
    </div>
</section>
<div class="d-flex flex-column flex-sm-row gap-2 mt-4"><button class="btn btn-kn btn-lg" type="submit">{{ $submitLabel }}</button><a class="btn btn-outline-secondary btn-lg" href="{{ route('admin.promotions.index') }}">Annuler</a></div>
