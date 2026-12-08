<?php

namespace App\Http\Controllers;

use App\EtatEnvoi;
use App\Http\Requests\StoreDemandeEtudianteRequest;
use App\Models\Demande;
use App\Models\Etudiant;
use App\Models\Inscription;
use App\Models\Note;
use App\Models\Reussite;
use App\StatutDemande;
use App\TypeDocument;
use App\TypeNotification;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemandeEtudianteController extends Controller
{
    public function create(Request $request): Response
    {
        try {
            $anneesScolarite = Inscription::query()->distinct()->orderByDesc('annee_universitaire')->pluck('annee_universitaire');
            $anneesReleve = Note::query()->distinct()->orderByDesc('annee_universitaire')->pluck('annee_universitaire');
            $anneesReussite = Reussite::query()->distinct()->orderByDesc('annee_reussite')->pluck('annee_reussite');
            $semestres = Note::query()->distinct()->orderBy('semestre')->pluck('semestre');
        } catch (QueryException $exception) {
            return response()->view('etudiant.indisponible', [], 503)->header('Cache-Control', 'no-store');
        }

        $typeDemande = $request->query('type');
        $type = is_string($typeDemande) ? TypeDocument::tryFrom($typeDemande)?->value : null;

        return response()->view('etudiant.demande', [
            'annees' => $anneesScolarite->merge($anneesReleve)->unique()->sortDesc()->values(),
            'anneesReussite' => $anneesReussite,
            'semestres' => $semestres,
            'typeInitial' => $type,
            'cleSoumission' => (string) Str::uuid(),
        ])->header('Cache-Control', 'no-store');
    }

    public function store(StoreDemandeEtudianteRequest $request): RedirectResponse|Response
    {
        $donnees = $request->validated();

        try {
            $resultat = DB::transaction(function () use ($donnees): array {
                $etudiant = Etudiant::query()
                    ->where('apogee', $donnees['apogee'])
                    ->where('cin', $donnees['cin'])
                    ->where('email', $donnees['email'])
                    ->lockForUpdate()
                    ->first();

                if ($etudiant === null) {
                    return ['erreur' => 'Les informations d’identification ne correspondent pas. Veuillez les vérifier.'];
                }

                $existante = Demande::query()->where('apogee', $etudiant->apogee)
                    ->where('cle_soumission', $donnees['cle_soumission'])->first();

                if ($existante !== null) {
                    return ['demande' => $existante];
                }

                $periodeValide = match ($donnees['type']) {
                    TypeDocument::Scolarite->value => Inscription::query()->where('annee_universitaire', $donnees['annee_universitaire'])->exists(),
                    TypeDocument::Reussite->value => Reussite::query()->where('annee_reussite', $donnees['annee_reussite'])->exists(),
                    TypeDocument::Releve->value => Note::query()->where('annee_universitaire', $donnees['annee_universitaire'])->where('semestre', $donnees['periode_semestre'])->exists(),
                    TypeDocument::Convention->value => true,
                };

                if (! $periodeValide) {
                    return ['erreur' => 'La période choisie n’est pas disponible. Veuillez vérifier votre sélection.'];
                }

                $demande = Demande::create(Arr::except($donnees, ['email', 'cin', 'apogee']) + [
                    'apogee' => $etudiant->apogee,
                    'reference' => (string) Str::uuid(),
                    'statut' => StatutDemande::EnAttente,
                    'date_depot' => now(),
                ]);

                $demande->notifications()->create([
                    'type' => TypeNotification::Depot,
                    'destinataire' => $etudiant->email,
                    'etat' => EtatEnvoi::AEnvoyer,
                    'tentatives' => 0,
                    'date_creation' => now(),
                ]);

                return ['demande' => $demande];
            }, attempts: 3);
        } catch (QueryException $exception) {
            return response()->view('etudiant.indisponible', [], 503)->header('Cache-Control', 'no-store');
        }

        if (isset($resultat['erreur'])) {
            return back()->withErrors(['identification' => $resultat['erreur']])
                ->withInput($request->only(['type', 'cle_soumission']));
        }

        $request->session()->put('confirmation_demande', ['reference' => $resultat['demande']->reference]);

        return redirect()->route('demandes.confirmation');
    }

    public function confirmation(Request $request): RedirectResponse|Response
    {
        $confirmation = $request->session()->get('confirmation_demande');

        if (! is_array($confirmation) || ! isset($confirmation['reference'])) {
            return redirect()->route('demandes.create');
        }

        return response()->view('etudiant.confirmation', $confirmation)->header('Cache-Control', 'no-store');
    }
}
