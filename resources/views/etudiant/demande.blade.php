@extends('layouts.etudiant')
@section('title', 'Nouvelle demande')
@section('content')
<section class="form-page"><div class="container form-container">
    <a class="back-link" href="{{ route('accueil') }}#documents"><span aria-hidden="true">←</span> Retour aux documents</a>
    <div class="form-heading"><p class="eyebrow">DEMANDE DE DOCUMENT</p><h1>Commençons votre démarche<span>.</span></h1><p>Renseignez les informations ci-dessous pour déposer votre demande.</p></div>
    <div class="form-grid"><div class="request-card">
        @if ($errors->any())
            <div class="alert alert-danger" role="alert"><strong>Veuillez vérifier les informations saisies.</strong><ul class="mb-0 mt-2">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <form method="POST" action="{{ route('demandes.store') }}" id="demande-form">
            @csrf
            <input type="hidden" name="cle_soumission" value="{{ old('cle_soumission', $cleSoumission) }}">
            <div class="form-section-title"><span>01</span><div><h2>Votre identité</h2><p>Ces informations doivent correspondre à votre dossier étudiant.</p></div></div>
            <div class="row g-3">
                <div class="col-12"><label class="form-label" for="email">Adresse e-mail <span>*</span></label><input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" maxlength="254" autocomplete="email" placeholder="vous@exemple.com" required>@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-md-6"><label class="form-label" for="apogee">Numéro Apogée <span>*</span></label><input class="form-control @error('apogee') is-invalid @enderror" id="apogee" name="apogee" type="text" maxlength="30" autocomplete="off" placeholder="Votre numéro Apogée" required>@error('apogee')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-md-6"><label class="form-label" for="cin">CIN <span>*</span></label><input class="form-control @error('cin') is-invalid @enderror" id="cin" name="cin" type="text" maxlength="30" autocomplete="off" placeholder="Votre numéro de CIN" required>@error('cin')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            </div>
            <div class="form-divider"></div>
            <div class="form-section-title"><span>02</span><div><h2>Votre document</h2><p>Choisissez le document et précisez votre demande.</p></div></div>
            <label class="form-label" for="type">Type de document <span>*</span></label>
            <select class="form-select @error('type') is-invalid @enderror" id="type" name="type" required>
                <option value="">Sélectionnez un document</option>
                @foreach (['SCOLARITE' => 'Attestation de scolarité', 'REUSSITE' => 'Attestation de réussite', 'RELEVE' => 'Relevé de notes', 'CONVENTION' => 'Convention de stage'] as $valeur => $libelle)
                    <option value="{{ $valeur }}" @selected(old('type', $typeInitial) === $valeur)>{{ $libelle }}</option>
                @endforeach
            </select>
            @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <div class="specific-fields" data-types="SCOLARITE RELEVE">
                <label class="form-label" for="annee_universitaire">Année universitaire <span>*</span></label>
                <select class="form-select @error('annee_universitaire') is-invalid @enderror" id="annee_universitaire" name="annee_universitaire" data-required><option value="">Sélectionnez une année</option>@foreach ($annees as $annee)<option value="{{ $annee }}">{{ $annee }}</option>@endforeach</select>
                @error('annee_universitaire')<div class="invalid-feedback">{{ $message }}</div>@enderror
                @if ($annees->isEmpty())<small class="field-help">Aucune période académique n’est actuellement disponible.</small>@endif
            </div>
            <div class="specific-fields" data-types="REUSSITE">
                <label class="form-label" for="annee_reussite">Année de réussite <span>*</span></label><select class="form-select @error('annee_reussite') is-invalid @enderror" id="annee_reussite" name="annee_reussite" data-required><option value="">Sélectionnez une année</option>@foreach ($anneesReussite as $annee)<option value="{{ $annee }}">{{ $annee }}</option>@endforeach</select>@error('annee_reussite')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <label class="form-label field-spaced" for="diplome_formation">Diplôme ou formation <span>*</span></label><input class="form-control @error('diplome_formation') is-invalid @enderror" id="diplome_formation" name="diplome_formation" type="text" maxlength="150" data-required>@error('diplome_formation')<div class="invalid-feedback">{{ $message }}</div>@enderror
                @if ($anneesReussite->isEmpty())<small class="field-help">Aucune année de réussite n’est actuellement disponible.</small>@endif
            </div>
            <div class="specific-fields" data-types="RELEVE">
                <label class="form-label" for="periode_semestre">Semestre ou période <span>*</span></label><select class="form-select @error('periode_semestre') is-invalid @enderror" id="periode_semestre" name="periode_semestre" data-required><option value="">Sélectionnez une période</option>@foreach ($semestres as $semestre)<option value="{{ $semestre }}">{{ $semestre }}</option>@endforeach</select>@error('periode_semestre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                @if ($semestres->isEmpty())<small class="field-help">Aucune période de notes n’est actuellement disponible.</small>@endif
            </div>
            <div class="specific-fields" data-types="CONVENTION"><div class="row g-3">
                <div class="col-12"><label class="form-label" for="organisme_accueil">Organisme d’accueil <span>*</span></label><input class="form-control @error('organisme_accueil') is-invalid @enderror" id="organisme_accueil" name="organisme_accueil" maxlength="150" data-required>@error('organisme_accueil')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-12"><label class="form-label" for="adresse_organisme">Adresse de l’organisme <span>*</span></label><textarea class="form-control @error('adresse_organisme') is-invalid @enderror" id="adresse_organisme" name="adresse_organisme" maxlength="5000" rows="2" data-required></textarea>@error('adresse_organisme')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-12"><label class="form-label" for="sujet_stage">Sujet du stage <span>*</span></label><textarea class="form-control @error('sujet_stage') is-invalid @enderror" id="sujet_stage" name="sujet_stage" maxlength="5000" rows="2" data-required></textarea>@error('sujet_stage')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-md-6"><label class="form-label" for="date_debut">Date de début <span>*</span></label><input class="form-control @error('date_debut') is-invalid @enderror" id="date_debut" name="date_debut" type="date" data-required>@error('date_debut')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-md-6"><label class="form-label" for="date_fin">Date de fin <span>*</span></label><input class="form-control @error('date_fin') is-invalid @enderror" id="date_fin" name="date_fin" type="date" data-required>@error('date_fin')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-md-6"><label class="form-label" for="encadrant_organisme">Encadrant de l’organisme <span>*</span></label><input class="form-control @error('encadrant_organisme') is-invalid @enderror" id="encadrant_organisme" name="encadrant_organisme" maxlength="150" data-required>@error('encadrant_organisme')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-md-6"><label class="form-label" for="contact_organisme">Coordonnées de contact <span>*</span></label><input class="form-control @error('contact_organisme') is-invalid @enderror" id="contact_organisme" name="contact_organisme" maxlength="254" data-required>@error('contact_organisme')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            </div></div>
            <div class="form-actions"><p><span>*</span> Champs obligatoires</p><button class="btn primary-button" type="submit">Envoyer ma demande <span aria-hidden="true">→</span></button></div>
        </form>
    </div><aside class="form-aside"><div class="aside-icon" aria-hidden="true">✦</div><h2>Avant de commencer</h2><p>Munissez-vous de vos informations d’identification et vérifiez qu’elles correspondent à votre dossier.</p><div class="aside-divider"></div><strong>Vos données sont protégées</strong><p>Les informations saisies servent uniquement au traitement de votre demande.</p></aside></div>
</div></section>
@endsection
