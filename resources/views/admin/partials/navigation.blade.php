<div class="brand brand-light sidebar-brand">
    <span class="brand-mark" aria-hidden="true">S<span>.</span></span>
    <span><strong>Services étudiants</strong><small>ADMINISTRATION</small></span>
</div>
<p class="nav-heading">ESPACE DE TRAVAIL</p>
<nav class="admin-nav" aria-label="Navigation administrative">
    <a class="admin-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif><span class="nav-icon" aria-hidden="true">&#9671;</span> Tableau de bord</a>
    <a class="admin-nav-link {{ request()->routeIs('admin.demandes.*') ? 'active' : '' }}" href="{{ route('admin.demandes.index') }}" @if(request()->routeIs('admin.demandes.*')) aria-current="page" @endif><span class="nav-icon" aria-hidden="true">&#9671;</span> Demandes</a>
    <span class="admin-nav-link nav-unavailable" aria-disabled="true"><span class="nav-icon" aria-hidden="true">&#9671;</span> Historique</span>
    <span class="admin-nav-link nav-unavailable" aria-disabled="true"><span class="nav-icon" aria-hidden="true">&#9671;</span> Réclamations</span>
</nav>
<div class="sidebar-bottom"><span class="sidebar-bottom-icon" aria-hidden="true">&#10022;</span><div><strong>Services étudiants</strong><small>Un accompagnement au quotidien.</small></div></div>
