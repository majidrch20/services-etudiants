@extends('layouts.etudiant')
@section('title', 'Demande enregistrée')
@section('content')
<section class="form-page"><div class="container confirmation-wrap"><div class="confirmation-card"><span class="success-icon" aria-hidden="true">✓</span><p class="eyebrow">DEMANDE ENREGISTRÉE</p><h1>Votre demande a bien été reçue<span>.</span></h1><p>Conservez votre référence : elle vous permettra de retrouver votre demande lorsque le suivi sera disponible.</p><div class="reference-box"><span>VOTRE RÉFÉRENCE</span><strong>{{ $reference }}</strong><small>Statut au dépôt : En attente</small></div><p class="confirmation-note">Une confirmation par e-mail est prévue. L’envoi sera disponible prochainement.</p><a class="btn primary-button" href="{{ route('accueil') }}">Retour à l’accueil <span aria-hidden="true">→</span></a></div></div></section>
@endsection
