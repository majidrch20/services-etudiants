<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Services étudiants') | Portail universitaire</title>
    @vite(['resources/css/etudiant.css', 'resources/js/etudiant.js'])
</head>
<body>
    <header class="site-header">
        <nav class="navbar navbar-expand-lg container site-nav" aria-label="Navigation principale">
            <a class="student-brand" href="{{ route('accueil') }}"><span class="student-mark" aria-hidden="true">S<span>.</span></span><span><strong>Services étudiants</strong><small>PORTAIL UNIVERSITAIRE</small></span></a>
            <button class="navbar-toggler menu-button" type="button" data-bs-toggle="collapse" data-bs-target="#studentNavigation" aria-controls="studentNavigation" aria-expanded="false" aria-label="Ouvrir la navigation"><span aria-hidden="true">☰</span></button>
            <div class="collapse navbar-collapse" id="studentNavigation">
                <div class="navbar-nav ms-auto align-items-lg-center nav-links">
                    <a class="nav-link" href="{{ route('accueil') }}">Accueil</a>
                    <a class="nav-link" href="{{ route('accueil') }}#documents">Documents</a>
                    <a class="nav-link" href="{{ route('accueil') }}#services">Suivi & réclamations</a>
                    <a class="nav-link admin-link" href="{{ route('admin.login') }}">Espace administration <span aria-hidden="true">↗</span></a>
                </div>
            </div>
        </nav>
    </header>
    <main>@yield('content')</main>
    <footer class="site-footer"><div class="container footer-inner"><div class="student-brand footer-brand"><span class="student-mark" aria-hidden="true">S<span>.</span></span><span><strong>Services étudiants</strong><small>PORTAIL UNIVERSITAIRE</small></span></div><p>Un service pensé pour votre parcours universitaire.</p><span>© {{ date('Y') }} Services étudiants</span></div></footer>
</body>
</html>
