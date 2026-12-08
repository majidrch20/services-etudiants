<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Administration') | Services étudiants</title>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="admin-body">
    <div class="admin-shell">
        <aside class="admin-sidebar d-none d-lg-flex">@include('admin.partials.navigation')</aside>
        <div class="offcanvas offcanvas-start admin-sidebar mobile-sidebar" tabindex="-1" id="adminNavigation" aria-labelledby="navigationLabel">
            <div class="mobile-nav-header"><span id="navigationLabel" class="visually-hidden">Navigation administrative</span><button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Fermer la navigation"></button></div>
            @include('admin.partials.navigation')
        </div>
        <div class="admin-main">
            <header class="admin-topbar">
                <div class="topbar-start"><button class="menu-toggle d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminNavigation" aria-controls="adminNavigation" aria-label="Ouvrir la navigation">&#9776;</button><span class="topbar-breadcrumb">Espace administration <span>/</span> <strong>@yield('breadcrumb', 'Dashboard')</strong></span></div>
                <div class="topbar-actions"><span class="admin-identity"><span class="avatar" aria-hidden="true">A</span><span class="identity-text"><strong>{{ auth('admin')->user()->login }}</strong><small>Administrateur</small></span></span><form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="logout-button" type="submit"><span aria-hidden="true">&rarr;</span> <span class="logout-text">Déconnexion</span></button></form></div>
            </header>
            <main class="admin-content">@yield('content')</main>
            <footer class="admin-footer">Services étudiants <span>&middot;</span> Espace administration</footer>
        </div>
    </div>
</body>
</html>
