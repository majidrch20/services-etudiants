<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Connexion | Services étudiants</title>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="login-body">
    <main class="login-shell">
        <section class="login-intro" aria-labelledby="intro-title">
            <div class="brand brand-light">
                <span class="brand-mark" aria-hidden="true">S<span>.</span></span>
                <span><strong>Services étudiants</strong><small>PORTAIL UNIVERSITAIRE</small></span>
            </div>
            <div class="intro-copy">
                <span class="eyebrow eyebrow-light"><span></span> ESPACE ADMINISTRATION</span>
                <h1 id="intro-title">Au service<br>de leur <em>parcours.</em></h1>
                <p>Un espace dédié à la gestion des demandes administratives et à l’accompagnement des étudiants.</p>
                <div class="intro-divider"></div>
                <div class="intro-note"><span class="intro-note-icon" aria-hidden="true">&#10022;</span><span>Un suivi simple et sécurisé<br><strong>pour chaque demande.</strong></span></div>
            </div>
            <p class="intro-footer">SERVICES ÉTUDIANTS <span>&middot;</span> ESPACE SÉCURISÉ</p>
            <div class="intro-orbit orbit-one" aria-hidden="true"></div>
            <div class="intro-orbit orbit-two" aria-hidden="true"></div>
        </section>
        <section class="login-panel" aria-labelledby="login-title">
            <div class="login-panel-top"><span>PORTAIL UNIVERSITAIRE</span><span class="secure-label"><span aria-hidden="true">&rarr;</span> ESPACE SÉCURISÉ</span></div>
            <div class="login-content">
                <div class="login-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="4.5" y="10" width="15" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v2.5"/></svg></div>
                <p class="eyebrow">BIENVENUE</p>
                <h2 id="login-title">Connexion</h2>
                <p class="login-description">Accédez à votre espace d’administration.</p>
                @if ($errors->any())
                    <div class="alert alert-danger login-alert" role="alert">{{ $errors->first() }}</div>
                @endif
                <form method="POST" action="{{ route('admin.login.store') }}">
                    @csrf
                    <div class="mb-4">
                        <label class="form-label" for="login">Identifiant</label>
                        <input class="form-control @error('login') is-invalid @enderror" id="login" name="login" type="text" value="{{ old('login') }}" placeholder="Votre identifiant" autocomplete="username" maxlength="100" required autofocus>
                    </div>
                    <div class="mb-4">
                        <label class="form-label" for="password">Mot de passe</label>
                        <input class="form-control @error('password') is-invalid @enderror" id="password" name="password" type="password" placeholder="Votre mot de passe" autocomplete="current-password" maxlength="255" required>
                    </div>
                    <button class="btn login-submit w-100" type="submit">Se connecter <span aria-hidden="true">&rarr;</span></button>
                </form>
                <div class="login-help"><span aria-hidden="true">&#9432;</span><p>Cet espace est réservé à l’administration.<br>Pour toute difficulté, contactez votre établissement.</p></div>
            </div>
            <p class="login-panel-footer">&copy; {{ date('Y') }} Services étudiants <span>&middot;</span> Accès réservé</p>
        </section>
    </main>
</body>
</html>
