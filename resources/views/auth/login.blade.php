@extends('layouts.app')
@section('title', 'Connexion — Kaay Niam Food')
@section('content')
<section class="auth-page auth-page--login" aria-labelledby="login-title">
    <div class="auth-layout">
        <aside class="auth-invitation" aria-label="Bienvenue chez Kaay Niam Food">
            <a class="auth-brand" href="{{ route('home') }}" aria-label="Retour à l’accueil de Kaay Niam Food"><img src="{{ asset('brand/kaay-niam-logo.svg') }}" alt="Kaay Niam Food"></a>
            <div class="auth-poster auth-poster--login home-reveal" aria-hidden="true"><img src="{{ asset('brand/posters/affiche-menu-et-prix.webp') }}" alt=""><span class="auth-poster__label">Le menu vous attend</span></div>
            <div class="auth-invitation__copy home-reveal"><p class="auth-kicker">Votre table est presque prête</p><h2>Retrouvez vos envies gourmandes.</h2><p>Connectez-vous, composez votre panier et suivez chaque étape de votre commande.</p></div>
            <div class="auth-phone-proof home-reveal home-reveal--late"><span aria-hidden="true">01</span><p><strong>Une vraie confirmation.</strong> Après votre commande, notre équipe vous appelle avant de la préparer.</p></div>
        </aside>

        <div class="auth-form-panel">
            <div class="auth-ticket auth-ticket--compact">
                <header class="auth-ticket__head">
                    <a class="auth-home-link" href="{{ route('home') }}" aria-label="Retour à la page d’accueil">
                        <svg class="auth-home-link__icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false">
                            <path d="M3 11.25 12 4l9 7.25M5.5 9.75V20h13V9.75M9.5 20v-6h5v6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span>Accueil</span>
                    </a><span class="auth-ticket__number">COMPTOIR · 01</span>
                    <p class="auth-kicker">Espace client</p><h1 id="login-title">Heureux de vous revoir.</h1><p>Votre prochaine commande n’est plus qu’à quelques gestes.</p>
                </header>
                @if ($errors->any())<div class="auth-error-summary" role="alert">Vérifiez les champs indiqués ci-dessous.</div>@endif
                <form class="auth-form" method="POST" action="{{ route('login') }}">@csrf
                    <div class="auth-field">
                        <label for="login">Téléphone ou courriel</label>
                        <input class="form-control @error('login') is-invalid @enderror" id="login" name="login" value="{{ old('login') }}" required autofocus autocomplete="username" @error('login') aria-invalid="true" aria-describedby="login-error" @enderror>
                        @error('login')<p class="auth-field__error" id="login-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="auth-field">
                        <div class="auth-label-row"><label for="password">Mot de passe</label><a href="{{ route('password.request') }}">Mot de passe oublié ?</a></div>
                        <input class="form-control @error('password') is-invalid @enderror" type="password" id="password" name="password" required autocomplete="current-password" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                        @error('password')<p class="auth-field__error" id="password-error">{{ $message }}</p>@enderror
                    </div>
                    <label class="auth-check" for="remember"><input type="checkbox" id="remember" name="remember"><span>Garder ma session ouverte sur cet appareil</span></label>
                    <button class="auth-submit" type="submit"><span>Se connecter</span><span aria-hidden="true">→</span></button>
                </form>
                <p class="auth-switch">Première visite ? <a href="{{ route('register') }}">Créer mon compte gratuit</a></p>
                <div class="auth-reassurance" aria-label="Informations de confiance"><span>Compte gratuit</span><span>Aucun paiement demandé</span></div>
                <p class="auth-seal">Bon goût <i>•</i> Bonheur <i>•</i> Partage</p>
            </div>
        </div>
    </div>
</section>
@endsection
