@extends('layouts.etudiant')
@section('title', 'Service temporairement indisponible')
@section('content')
<section class="form-page"><div class="container confirmation-wrap"><div class="confirmation-card"><span class="success-icon" aria-hidden="true">!</span><p class="eyebrow">INFORMATION</p><h1>Service temporairement indisponible<span>.</span></h1><p>Votre demande n’a pas pu être traitée. Veuillez réessayer dans quelques instants.</p><a class="btn primary-button" href="{{ route('demandes.create') }}">Réessayer <span aria-hidden="true">→</span></a></div></div></section>
@endsection
