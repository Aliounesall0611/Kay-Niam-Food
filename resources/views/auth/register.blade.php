@extends('layouts.app')
@section('title', 'Créer un compte — Kaay Niam Food')
@section('content')
<section class="auth-page auth-page--register" aria-labelledby="register-title">
    <div class="auth-layout">
        <aside class="auth-invitation" aria-label="Bienvenue chez Kaay Niam Food">
            <a class="auth-brand" href="{{ route('home') }}" aria-label="Retour à l’accueil de Kaay Niam Food"><img src="{{ asset('brand/kaay-niam-logo.svg') }}" alt="Kaay Niam Food"></a>
            <div class="auth-poster auth-poster--register home-reveal" aria-hidden="true"><img src="{{ asset('brand/posters/affiche-partage-famille.webp') }}" alt=""><span class="auth-poster__label">Bambey · Fait avec plaisir</span></div>
            <div class="auth-invitation__copy home-reveal"><p class="auth-kicker">Simple, rapide, gourmand</p><h2>Votre menu préféré, toujours à portée de main.</h2><p>Un compte suffit pour commander, retrouver vos achats et recevoir les nouvelles de votre commande.</p></div>
            <ol class="auth-mini-steps home-reveal home-reveal--late"><li><span>01</span>Créez votre compte</li><li><span>02</span>Composez votre panier</li><li><span>03</span>Confirmez par téléphone</li></ol>
        </aside>

        <div class="auth-form-panel">
            <div class="auth-ticket">
                <header class="auth-ticket__head">
                    <a class="auth-home-link" href="{{ route('home') }}">← Retour à l’accueil</a><span class="auth-ticket__number">NOUVEAU CLIENT · 02</span>
                    <p class="auth-kicker">Bienvenue à table</p><h1 id="register-title">Votre prochaine commande commence ici.</h1><p>Créez gratuitement votre espace client en moins d’une minute.</p>
                </header>
                @if ($errors->any())<div class="auth-error-summary" role="alert">Vérifiez les champs indiqués ci-dessous.</div>@endif
                <form class="auth-form" method="POST" action="{{ route('register') }}">@csrf
                    <div class="auth-field"><label for="name">Nom complet</label><input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" required autocomplete="name" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>@error('name')<p class="auth-field__error" id="name-error">{{ $message }}</p>@enderror</div>
                    <div class="auth-field"><label for="phone">Numéro de téléphone</label><input class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" value="{{ old('phone') }}" required autocomplete="tel" @error('phone') aria-invalid="true" aria-describedby="phone-help phone-error" @else aria-describedby="phone-help" @enderror><p class="auth-field__help" id="phone-help">Notre équipe l’utilise uniquement pour confirmer votre commande.</p>@error('phone')<p class="auth-field__error" id="phone-error">{{ $message }}</p>@enderror</div>
                    <div class="auth-field"><label for="email">Courriel <small>facultatif</small></label><input class="form-control @error('email') is-invalid @enderror" type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>@error('email')<p class="auth-field__error" id="email-error">{{ $message }}</p>@enderror</div>
                    <div class="auth-field-grid">
                        <div class="auth-field"><label for="password">Mot de passe</label><input class="form-control @error('password') is-invalid @enderror" type="password" id="password" name="password" required autocomplete="new-password" aria-describedby="password-help @error('password') password-error @enderror" @error('password') aria-invalid="true" @enderror><p class="auth-field__help" id="password-help">8 caractères minimum, avec lettres et chiffres.</p>@error('password')<p class="auth-field__error" id="password-error">{{ $message }}</p>@enderror</div>
                        <div class="auth-field"><label for="password_confirmation">Confirmation</label><input class="form-control" type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"></div>
                    </div>
                    <button class="auth-submit" type="submit"><span>Créer mon compte</span><span aria-hidden="true">→</span></button>
                </form>
                <p class="auth-switch">Vous avez déjà un compte ? <a href="{{ route('login') }}">Se connecter</a></p>
                <div class="auth-reassurance" aria-label="Informations de confiance"><span>Compte gratuit</span><span>Données réservées à vos commandes</span><span>Aucun paiement maintenant</span></div>
                <p class="auth-seal">Bon goût <i>•</i> Bonheur <i>•</i> Partage</p>
            </div>
        </div>
    </div>
</section>
@endsection
