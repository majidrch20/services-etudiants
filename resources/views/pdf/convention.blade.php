@extends('pdf.layout')
@section('titre', 'Convention de stage')
@section('contenu')
    <h2>Informations relatives au stage</h2>
    <p class="line"><span class="label">Organisme d’accueil :</span> {{ $demande->organisme_accueil }}</p>
    <p class="line preserve"><span class="label">Adresse :</span> {{ $demande->adresse_organisme }}</p>
    <p class="line preserve"><span class="label">Sujet :</span> {{ $demande->sujet_stage }}</p>
    <p class="line"><span class="label">Période :</span> du {{ $demande->date_debut->format('d/m/Y') }} au {{ $demande->date_fin->format('d/m/Y') }}</p>
    <p class="line"><span class="label">Encadrant de l’organisme :</span> {{ $demande->encadrant_organisme }}</p>
    <p class="line preserve"><span class="label">Coordonnées :</span> {{ $demande->contact_organisme }}</p>
@endsection
