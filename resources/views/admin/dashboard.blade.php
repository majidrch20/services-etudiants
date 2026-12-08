@extends('layouts.admin')

@section('title', 'Tableau de bord')
@section('breadcrumb', 'Tableau de bord')

@section('content')
    @php
        $libellesTypes = ['SCOLARITE' => 'Attestation de scolarité', 'REUSSITE' => 'Attestation de réussite', 'RELEVE' => 'Relevé de notes', 'CONVENTION' => 'Convention de stage'];
        $libellesStatuts = ['EN_ATTENTE' => 'En attente', 'ACCEPTEE' => 'Acceptée', 'REFUSEE' => 'Refusée'];
    @endphp
    <div class="dashboard-heading">
        <div><p class="eyebrow">ESPACE ADMINISTRATION</p><h1>Tableau de bord<span>.</span></h1><p>Une vue d’ensemble des demandes étudiantes.</p></div>
        <span class="dashboard-context"><span aria-hidden="true">◷</span> Données actualisées</span>
    </div>

    <section class="dashboard-filter" aria-labelledby="titre-filtres">
        <div class="filter-title"><div><p class="eyebrow">AFFINER LA VUE</p><h2 id="titre-filtres">Filtres</h2></div><p>Selon la date de dépôt de la demande</p></div>
        @if ($errors->any())
            <div class="alert alert-danger dashboard-error" role="alert"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <form method="GET" action="{{ route('admin.dashboard') }}" class="filter-form">
            <div class="filter-field"><label for="date_debut">Du</label><input class="form-control" type="date" id="date_debut" name="date_debut" value="{{ $filtres['date_debut'] ?? '' }}"></div>
            <div class="filter-field"><label for="date_fin">Au</label><input class="form-control" type="date" id="date_fin" name="date_fin" value="{{ $filtres['date_fin'] ?? '' }}"></div>
            <div class="filter-field filter-type"><label for="type">Type de document</label><select class="form-select" id="type" name="type"><option value="">Tous les documents</option>@foreach ($libellesTypes as $valeur => $libelle)<option value="{{ $valeur }}" @selected(($filtres['type'] ?? '') === $valeur)>{{ $libelle }}</option>@endforeach</select></div>
            <div class="filter-actions"><button class="btn filter-button" type="submit">Appliquer</button><a class="reset-filter" href="{{ route('admin.dashboard') }}">Réinitialiser</a></div>
        </form>
    </section>

    <section class="dashboard-section" aria-labelledby="titre-demandes">
        <div class="dashboard-section-title"><div><p class="eyebrow">EN UN COUP D’ŒIL</p><h2 id="titre-demandes">Vue d’ensemble</h2></div><p>Demandes sur le périmètre sélectionné</p></div>
        <div class="row g-3">
            @foreach ([['Total des demandes', $total, '▤', 'blue'], ['En attente', $statuts['EN_ATTENTE'], '◷', 'amber'], ['Acceptées', $statuts['ACCEPTEE'], '✓', 'green'], ['Refusées', $statuts['REFUSEE'], '×', 'red']] as [$titre, $nombre, $icone, $couleur])
                <div class="col-sm-6 col-xl-3"><article class="metric-card"><div class="metric-card-top"><span class="metric-icon {{ $couleur }}" aria-hidden="true">{{ $icone }}</span><span class="metric-decoration" aria-hidden="true">···</span></div><p>{{ $titre }}</p><strong>{{ $nombre }}</strong></article></div>
            @endforeach
        </div>
    </section>

    <div class="row g-3 dashboard-charts">
        <div class="col-lg-5"><section class="dashboard-panel chart-panel"><div class="panel-heading"><div><p class="eyebrow">RÉPARTITION</p><h2>Statut des demandes</h2></div><span class="panel-marker" aria-hidden="true">◔</span></div>
            @if ($total === 0)<div class="chart-empty"><span aria-hidden="true">◌</span><p>Aucune demande pour cette sélection.</p></div>@else
                <div class="status-chart-layout"><div class="chart-donut"><canvas id="statusChart" data-values="{{ json_encode(array_values($statuts)) }}" role="img" aria-label="Répartition des demandes par statut, détaillée ci-contre."></canvas><div class="donut-total"><strong>{{ $total }}</strong><small>TOTAL</small></div></div><ul class="chart-legend"><li><span class="legend-dot pending"></span><span>En attente</span><strong>{{ $statuts['EN_ATTENTE'] }}</strong></li><li><span class="legend-dot accepted"></span><span>Acceptées</span><strong>{{ $statuts['ACCEPTEE'] }}</strong></li><li><span class="legend-dot refused"></span><span>Refusées</span><strong>{{ $statuts['REFUSEE'] }}</strong></li></ul></div>
            @endif
        </section></div>
        <div class="col-lg-7"><section class="dashboard-panel chart-panel"><div class="panel-heading"><div><p class="eyebrow">PAR DOCUMENT</p><h2>Types de demandes</h2></div><span class="panel-marker" aria-hidden="true">▥</span></div>
            @if ($total === 0)<div class="chart-empty"><span aria-hidden="true">▥</span><p>Aucune demande pour cette sélection.</p></div>@else
                <div class="chart-bars"><canvas id="typesChart" data-values="{{ json_encode(array_values($types)) }}" role="img" aria-label="Répartition des demandes par type, détaillée ci-dessous."></canvas></div>
                <ul class="type-summary">@foreach ($libellesTypes as $valeur => $libelle)<li><span>{{ $libelle }}</span><strong>{{ $types[$valeur] }}</strong></li>@endforeach</ul>
            @endif
        </section></div>
    </div>

    <div class="row g-3 dashboard-lower">
        <div class="col-xl-8"><section class="dashboard-panel recent-panel"><div class="panel-heading"><div><p class="eyebrow">DERNIÈRE ACTIVITÉ</p><h2>Demandes récentes</h2></div><span class="panel-caption">5 dernières demandes</span></div>
            @if ($demandesRecentes->isEmpty())<div class="recent-empty"><span aria-hidden="true">▤</span><p>Aucune demande pour cette sélection.</p></div>@else
                <div class="table-responsive"><table class="table recent-table"><thead><tr><th>Référence</th><th>Document</th><th>Déposée le</th><th>Statut</th></tr></thead><tbody>
                    @foreach ($demandesRecentes as $demande)<tr><td class="reference-cell"><a href="{{ route('admin.demandes.show', $demande) }}">{{ $demande->reference }}</a></td><td>{{ $libellesTypes[$demande->type->value] }}</td><td>{{ $demande->date_depot->format('d/m/Y') }}</td><td><span class="status-badge status-{{ strtolower($demande->statut->value) }}">{{ $libellesStatuts[$demande->statut->value] }}</span></td></tr>@endforeach
                </tbody></table></div>
            @endif
        </section></div>
        <div class="col-xl-4"><section class="dashboard-panel complaints-panel"><div class="panel-heading"><div><p class="eyebrow">SUIVI</p><h2>Réclamations</h2></div><span class="panel-marker" aria-hidden="true">▧</span></div><p class="complaint-caption">Associées aux demandes sélectionnées.</p><div class="complaint-metric"><span class="complaint-icon amber" aria-hidden="true">◷</span><div><span>À traiter</span><strong>{{ $reclamations['A_TRAITER'] }}</strong></div></div><div class="complaint-metric"><span class="complaint-icon green" aria-hidden="true">✓</span><div><span>Répondues</span><strong>{{ $reclamations['REPONDUE'] }}</strong></div></div></section></div>
    </div>
@endsection
