@extends('pdf.layout')
@section('titre', 'Attestation de scolarité')
@section('contenu')
    <p>Informations relatives à l’inscription de l’étudiant pour la période demandée :</p>
    <p class="line"><span class="label">Année universitaire :</span> {{ $donneesAcademiques->annee_universitaire }}</p>
    <p class="line"><span class="label">Filière :</span> {{ $donneesAcademiques->filiere }}</p>
    <p class="line"><span class="label">Niveau :</span> {{ $donneesAcademiques->niveau }}</p>
    <p class="line"><span class="label">Statut de l’inscription :</span> {{ $donneesAcademiques->statut }}</p>
@endsection
