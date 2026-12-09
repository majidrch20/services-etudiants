@extends('layouts.admin')
@section('title', 'Détail de la demande')
@section('breadcrumb', 'Demandes')

@section('content')
    @php
        $libellesTypes = ['SCOLARITE' => 'Attestation de scolarité', 'REUSSITE' => 'Attestation de réussite', 'RELEVE' => 'Relevé de notes', 'CONVENTION' => 'Convention de stage'];
        $libellesStatuts = ['EN_ATTENTE' => 'En attente', 'ACCEPTEE' => 'Acceptée', 'REFUSEE' => 'Refusée'];
    @endphp
    <a class="request-back" href="{{ route('admin.demandes.index') }}"><span aria-hidden="true">←</span> Retour aux demandes</a>
    <div class="dashboard-heading detail-heading"><div><p class="eyebrow">DOSSIER ÉTUDIANT</p><h1>Détail de la demande<span>.</span></h1><p class="detail-reference">{{ $demande->reference }}</p></div><span class="status-badge status-{{ strtolower($demande->statut->value) }}">{{ $libellesStatuts[$demande->statut->value] }}</span></div>
    @if (session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <div class="row g-3"><div class="col-xl-8">
        <section class="dashboard-panel detail-panel"><div class="panel-heading"><div><p class="eyebrow">INFORMATIONS GÉNÉRALES</p><h2>La demande</h2></div><span class="panel-marker" aria-hidden="true">▤</span></div><dl class="details-grid"><div><dt>Référence</dt><dd class="detail-break">{{ $demande->reference }}</dd></div><div><dt>Date de dépôt</dt><dd>{{ $demande->date_depot->format('d/m/Y à H:i') }}</dd></div><div><dt>Document demandé</dt><dd>{{ $libellesTypes[$demande->type->value] }}</dd></div><div><dt>Statut</dt><dd><span class="status-badge status-{{ strtolower($demande->statut->value) }}">{{ $libellesStatuts[$demande->statut->value] }}</span></dd></div></dl></section>

        <section class="dashboard-panel detail-panel"><div class="panel-heading"><div><p class="eyebrow">DOSSIER</p><h2>Informations de l’étudiant</h2></div><span class="panel-marker" aria-hidden="true">◉</span></div><dl class="details-grid"><div><dt>Nom et prénom</dt><dd>{{ $demande->etudiant->nom }} {{ $demande->etudiant->prenom }}</dd></div><div><dt>Numéro Apogée</dt><dd>{{ $demande->etudiant->apogee }}</dd></div><div><dt>Adresse e-mail</dt><dd class="detail-break">{{ $demande->etudiant->email }}</dd></div><div><dt>Filière / niveau du dossier</dt><dd>{{ $demande->etudiant->filiere ?: 'Non renseigné' }} / {{ $demande->etudiant->niveau ?: 'Non renseigné' }}</dd></div></dl></section>

        <section class="dashboard-panel detail-panel"><div class="panel-heading"><div><p class="eyebrow">DOCUMENT DEMANDÉ</p><h2>Informations complémentaires</h2></div></div><dl class="details-grid">
            @if ($demande->type === \App\TypeDocument::Scolarite || $demande->type === \App\TypeDocument::Releve)<div><dt>Année universitaire</dt><dd>{{ $demande->annee_universitaire }}</dd></div>@endif
            @if ($demande->type === \App\TypeDocument::Reussite)<div><dt>Année de réussite</dt><dd>{{ $demande->annee_reussite }}</dd></div><div><dt>Diplôme ou formation</dt><dd>{{ $demande->diplome_formation }}</dd></div>@endif
            @if ($demande->type === \App\TypeDocument::Releve)<div><dt>Semestre ou période</dt><dd>{{ $demande->periode_semestre }}</dd></div>@endif
            @if ($demande->type === \App\TypeDocument::Convention)<div><dt>Organisme d’accueil</dt><dd>{{ $demande->organisme_accueil }}</dd></div><div><dt>Adresse de l’organisme</dt><dd class="detail-break">{{ $demande->adresse_organisme }}</dd></div><div class="detail-full"><dt>Sujet du stage</dt><dd class="detail-break">{{ $demande->sujet_stage }}</dd></div><div><dt>Dates du stage</dt><dd>{{ $demande->date_debut->format('d/m/Y') }} au {{ $demande->date_fin->format('d/m/Y') }}</dd></div><div><dt>Encadrant</dt><dd>{{ $demande->encadrant_organisme }}</dd></div><div><dt>Coordonnées de contact</dt><dd class="detail-break">{{ $demande->contact_organisme }}</dd></div>@endif
        </dl></section>

        @if ($demande->type !== \App\TypeDocument::Convention)
            <section class="dashboard-panel detail-panel"><div class="panel-heading"><div><p class="eyebrow">DONNÉES OFFICIELLES</p><h2>Données académiques correspondantes</h2></div><span class="panel-caption">Lecture seule</span></div>
                @if ($donneesAcademiques->isEmpty())<p class="detail-empty">Aucune donnée académique correspondante n’est disponible pour ce dossier.</p>
                @elseif ($demande->type === \App\TypeDocument::Scolarite)<div class="table-responsive"><table class="table recent-table"><thead><tr><th>Année</th><th>Filière</th><th>Niveau</th><th>Statut</th></tr></thead><tbody>@foreach ($donneesAcademiques as $inscription)<tr><td>{{ $inscription->annee_universitaire }}</td><td>{{ $inscription->filiere }}</td><td>{{ $inscription->niveau }}</td><td>{{ $inscription->statut }}</td></tr>@endforeach</tbody></table></div>
                @elseif ($demande->type === \App\TypeDocument::Reussite)<div class="table-responsive"><table class="table recent-table"><thead><tr><th>Année de réussite</th><th>Diplôme ou formation</th></tr></thead><tbody>@foreach ($donneesAcademiques as $reussite)<tr><td>{{ $reussite->annee_reussite }}</td><td>{{ $reussite->diplome_formation }}</td></tr>@endforeach</tbody></table></div>
                @else<div class="table-responsive"><table class="table recent-table"><thead><tr><th>Module</th><th>Note</th><th>Barème</th></tr></thead><tbody>@foreach ($donneesAcademiques as $note)<tr><td>{{ $note->module }}</td><td>{{ $note->note }}</td><td>{{ $note->bareme }}</td></tr>@endforeach</tbody></table></div>@endif
            </section>
        @endif

        @if ($demande->statut !== \App\StatutDemande::EnAttente)<section class="dashboard-panel detail-panel"><div class="panel-heading"><div><p class="eyebrow">TRAÇABILITÉ</p><h2>Décision administrative</h2></div></div><dl class="details-grid"><div><dt>Décision</dt><dd>{{ $libellesStatuts[$demande->statut->value] }}</dd></div><div><dt>Date de décision</dt><dd>{{ $demande->date_decision?->format('d/m/Y à H:i') ?? 'Non renseignée' }}</dd></div><div><dt>Administrateur</dt><dd>{{ $demande->decideur?->login ?? 'Non renseigné' }}</dd></div>@if ($demande->motif_refus)<div class="detail-full"><dt>Motif du refus</dt><dd class="detail-break">{{ $demande->motif_refus }}</dd></div>@endif</dl></section>@endif
    </div><div class="col-xl-4">
        <section class="dashboard-panel detail-actions"><div class="panel-heading"><div><p class="eyebrow">TRAITEMENT</p><h2>Document PDF</h2></div></div>
            @if ($demande->document)
                <dl class="document-state"><div><dt>Version</dt><dd>{{ $demande->document->version }}</dd></div><div><dt>Généré le</dt><dd>{{ $demande->document->date_generation->format('d/m/Y à H:i') }}</dd></div><div><dt>État</dt><dd>{{ ! $documentDisponible ? 'Fichier indisponible ou invalide' : ($documentVerifie ? 'Vérifié' : 'À vérifier') }}</dd></div>@if ($documentVerifie)<div><dt>Vérifié le</dt><dd>{{ $demande->document->date_verification->format('d/m/Y à H:i') }}</dd></div>@endif</dl>
            @else<p>Aucun PDF n’a encore été généré pour cette demande.</p>@endif
            <div class="document-actions">
                @if ($demande->statut === \App\StatutDemande::EnAttente)<form method="POST" action="{{ route('admin.demandes.document.generer', $demande) }}">@csrf<input type="hidden" name="version" value="{{ $demande->document?->version ?? 0 }}"><button class="btn document-button" type="submit">{{ $demande->document ? 'Régénérer le PDF' : 'Générer le PDF' }}</button></form>@else<button class="btn action-disabled" type="button" disabled>Générer le PDF</button>@endif
                @if ($documentDisponible)<a class="btn document-button secondary" href="{{ route('admin.demandes.document.telecharger', $demande) }}">Télécharger le document</a>@else<button class="btn action-disabled" type="button" disabled>Télécharger le document</button>@endif
                @if ($demande->statut === \App\StatutDemande::EnAttente && $documentDisponible && $documentTelecharge && ! $documentVerifie)<form method="POST" action="{{ route('admin.demandes.document.verifier', $demande) }}">@csrf<input type="hidden" name="version" value="{{ $demande->document->version }}"><button class="btn document-button secondary" type="submit">Confirmer la vérification</button></form>@else<button class="btn action-disabled" type="button" disabled>Confirmer la vérification</button>@endif
                @if ($demande->statut === \App\StatutDemande::EnAttente && $documentVerifie)<form method="POST" action="{{ route('admin.demandes.accepter', $demande) }}" data-confirm-acceptation>@csrf<input type="hidden" name="version" value="{{ $demande->document->version }}"><button class="btn document-button accept" type="submit">Accepter la demande</button></form>@else<button class="btn action-disabled" type="button" disabled>Accepter la demande</button>@endif
            </div>
            @if ($demande->statut === \App\StatutDemande::EnAttente && $documentDisponible && ! $documentTelecharge && ! $documentVerifie)<small>Téléchargez et contrôlez la version actuelle avant de confirmer sa vérification.</small>@endif
            @if ($demande->document && ! $documentDisponible && $demande->statut === \App\StatutDemande::EnAttente)<small>Le fichier doit être régénéré avant de poursuivre.</small>@endif
        </section>
        @if ($demande->statut === \App\StatutDemande::EnAttente)<section class="dashboard-panel detail-refusal"><p class="eyebrow">DÉCISION ADMINISTRATIVE</p><h2>Refuser la demande</h2><p>Le motif sera conservé dans le dossier et communiqué à l’étudiant lors de la future phase de notification.</p><form method="POST" action="{{ route('admin.demandes.refuser', $demande) }}" data-confirm-refus>@csrf<label class="form-label" for="motif_refus">Motif du refus <span class="required-marker">*</span></label><textarea class="form-control @error('motif_refus') is-invalid @enderror" id="motif_refus" name="motif_refus" rows="4" maxlength="5000" required>{{ old('motif_refus') }}</textarea>@error('motif_refus')<div class="invalid-feedback">{{ $message }}</div>@enderror<button class="btn refuse-button" type="submit">Confirmer le refus</button></form></section>@endif
    </div></div>
@endsection
