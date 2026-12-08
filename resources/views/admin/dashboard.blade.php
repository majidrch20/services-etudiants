@extends('layouts.admin')

@section('title', 'Dashboard')
@section('breadcrumb', 'Dashboard')

@section('content')
    <div class="content-heading"><div><p class="eyebrow">ESPACE ADMINISTRATION</p><h1>Tableau de bord<span>.</span></h1><p>Bienvenue dans votre espace de travail.</p></div><span class="access-badge"><span></span> Session active</span></div>
    <section class="welcome-card" aria-labelledby="welcome-title">
        <div class="welcome-card-content"><span class="welcome-tag">BIENVENUE</span><h2 id="welcome-title">Bonjour, {{ auth('admin')->user()->login }}.</h2><p>Votre espace est prêt. Vous pourrez bientôt y retrouver et suivre les demandes des étudiants.</p></div>
        <div class="welcome-decoration" aria-hidden="true"><span>&middot;</span></div>
    </section>
    <div class="section-heading"><div><p class="eyebrow">VOTRE ESPACE</p><h2>Les services à venir</h2></div><span class="section-note">Accès prochainement disponible</span></div>
    <div class="row g-3">
        <div class="col-md-4"><section class="service-card"><span class="service-icon" aria-hidden="true">&#9671;</span><h3>Demandes</h3><p>Consultez et traitez les demandes de documents.</p><span class="service-status">Bientôt disponible <span aria-hidden="true">&rarr;</span></span></section></div>
        <div class="col-md-4"><section class="service-card"><span class="service-icon" aria-hidden="true">&#9671;</span><h3>Historique</h3><p>Retrouvez les décisions et les dossiers traités.</p><span class="service-status">Bientôt disponible <span aria-hidden="true">&rarr;</span></span></section></div>
        <div class="col-md-4"><section class="service-card"><span class="service-icon" aria-hidden="true">&#9671;</span><h3>Réclamations</h3><p>Suivez les réclamations et apportez vos réponses.</p><span class="service-status">Bientôt disponible <span aria-hidden="true">&rarr;</span></span></section></div>
    </div>
@endsection
