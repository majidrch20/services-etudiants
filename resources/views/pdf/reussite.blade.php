@extends('pdf.layout')
@section('titre', 'Attestation de réussite')
@section('contenu')
    <p>Informations correspondant à la réussite enregistrée dans le dossier de l’étudiant :</p>
    <p class="line"><span class="label">Année de réussite :</span> {{ $donneesAcademiques->annee_reussite }}</p>
    <p class="line"><span class="label">Diplôme ou formation :</span> {{ $donneesAcademiques->diplome_formation }}</p>
@endsection
