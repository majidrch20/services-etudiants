@extends('pdf.layout')
@section('titre', 'Relevé de notes')
@section('contenu')
    <p class="line"><span class="label">Année universitaire :</span> {{ $demande->annee_universitaire }}</p>
    <p class="line"><span class="label">Semestre ou période :</span> {{ $demande->periode_semestre }}</p>
    <h2>Résultats enregistrés</h2>
    <table><thead><tr><th>Module</th><th class="numeric">Note</th><th class="numeric">Barème</th></tr></thead><tbody>
        @foreach ($donneesAcademiques as $note)<tr><td>{{ $note->module }}</td><td class="numeric">{{ $note->note }}</td><td class="numeric">{{ $note->bareme }}</td></tr>@endforeach
    </tbody></table>
@endsection
