@extends('layouts.admin')
@section('title', 'Demandes')
@section('breadcrumb', 'Demandes')

@section('content')
    @php
        $libellesTypes = ['SCOLARITE' => 'Attestation de scolarité', 'REUSSITE' => 'Attestation de réussite', 'RELEVE' => 'Relevé de notes', 'CONVENTION' => 'Convention de stage'];
        $libellesStatuts = ['EN_ATTENTE' => 'En attente', 'ACCEPTEE' => 'Acceptée', 'REFUSEE' => 'Refusée'];
    @endphp
    <div class="dashboard-heading"><div><p class="eyebrow">ESPACE ADMINISTRATION</p><h1>Demandes<span>.</span></h1><p>Consultez les dossiers étudiants et suivez leur traitement.</p></div></div>

    <section aria-labelledby="categories-titre"><div class="dashboard-section-title"><div><p class="eyebrow">PAR TYPE DE DOCUMENT</p><h2 id="categories-titre">Demandes en attente</h2></div><p>Toutes périodes confondues</p></div><div class="row g-3">
        @foreach ($libellesTypes as $valeur => $libelle)
            <div class="col-sm-6 col-xl-3"><a class="request-category {{ ($filtres['type'] ?? '') === $valeur ? 'selected' : '' }}" href="{{ route('admin.demandes.index', ['type' => $valeur]) }}"><span class="request-category-icon" aria-hidden="true">▤</span><span class="request-category-label">{{ $libelle }}</span><strong>{{ $compteurs[$valeur] }}</strong><small>en attente <span aria-hidden="true">→</span></small></a></div>
        @endforeach
    </div></section>

    <section class="dashboard-filter requests-filter" aria-labelledby="filtres-titre"><div class="filter-title"><div><p class="eyebrow">RECHERCHER UN DOSSIER</p><h2 id="filtres-titre">Recherche et filtres</h2></div><p>Selon la date de dépôt</p></div>
        @if ($errors->any())<div class="alert alert-danger dashboard-error" role="alert"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <form method="GET" action="{{ route('admin.demandes.index') }}" class="requests-filter-grid">
            <div class="filter-field search-field"><label for="recherche">Référence ou numéro Apogée</label><input class="form-control" id="recherche" name="recherche" maxlength="64" value="{{ $filtres['recherche'] ?? '' }}" placeholder="Recherche exacte"></div>
            <div class="filter-field"><label for="type">Document</label><select class="form-select" id="type" name="type"><option value="">Tous les documents</option>@foreach ($libellesTypes as $valeur => $libelle)<option value="{{ $valeur }}" @selected(($filtres['type'] ?? '') === $valeur)>{{ $libelle }}</option>@endforeach</select></div>
            <div class="filter-field"><label for="statut">Statut</label><select class="form-select" id="statut" name="statut"><option value="">Tous les statuts</option>@foreach ($libellesStatuts as $valeur => $libelle)<option value="{{ $valeur }}" @selected(($filtres['statut'] ?? '') === $valeur)>{{ $libelle }}</option>@endforeach</select></div>
            <div class="filter-field"><label for="date_debut">Du</label><input class="form-control" type="date" id="date_debut" name="date_debut" value="{{ $filtres['date_debut'] ?? '' }}"></div>
            <div class="filter-field"><label for="date_fin">Au</label><input class="form-control" type="date" id="date_fin" name="date_fin" value="{{ $filtres['date_fin'] ?? '' }}"></div>
            <div class="filter-actions"><button class="btn filter-button" type="submit">Rechercher</button><a class="reset-filter" href="{{ route('admin.demandes.index') }}">Réinitialiser</a></div>
        </form>
    </section>

    <section class="dashboard-panel requests-list" aria-labelledby="liste-titre"><div class="panel-heading"><div><p class="eyebrow">DOSSIERS ÉTUDIANTS</p><h2 id="liste-titre">Liste des demandes</h2></div><span class="panel-caption">{{ $demandes->total() }} résultat{{ $demandes->total() > 1 ? 's' : '' }}</span></div>
        @if ($demandes->isEmpty())<div class="recent-empty"><span aria-hidden="true">▤</span><p>Aucune demande trouvée pour cette recherche.</p></div>@else
            <p class="list-hint">Les demandes en attente sont affichées en premier, de la plus ancienne à la plus récente.</p>
            <div class="table-responsive"><table class="table recent-table requests-table"><thead><tr><th>Référence</th><th>Apogée</th><th>Document</th><th>Déposée le</th><th>Statut</th><th aria-label="Détail"></th></tr></thead><tbody>
                @foreach ($demandes as $demande)<tr><td class="reference-cell"><a href="{{ route('admin.demandes.show', $demande) }}">{{ $demande->reference }}</a></td><td>{{ $demande->apogee }}</td><td>{{ $libellesTypes[$demande->type->value] }}</td><td>{{ $demande->date_depot->format('d/m/Y à H:i') }}</td><td><span class="status-badge status-{{ strtolower($demande->statut->value) }}">{{ $libellesStatuts[$demande->statut->value] }}</span></td><td><a class="view-request" href="{{ route('admin.demandes.show', $demande) }}" aria-label="Voir la demande {{ $demande->reference }}">Voir <span aria-hidden="true">→</span></a></td></tr>@endforeach
            </tbody></table></div>
            @if ($demandes->hasPages())<div class="requests-pagination">{{ $demandes->links('admin.demandes.pagination') }}</div>@endif
        @endif
    </section>
@endsection
