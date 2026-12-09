<?php

namespace App\Http\Controllers;

use App\EtatEnvoi;
use App\Http\Requests\RefuserDemandeRequest;
use App\Models\Demande;
use App\Models\Inscription;
use App\Models\Note;
use App\Models\Notification;
use App\Models\Reussite;
use App\Services\GestionDocument;
use App\StatutDemande;
use App\TypeDocument;
use App\TypeNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminDemandeController extends Controller
{
    public function index(Request $request): View
    {
        $filtres = $request->validate([
            'recherche' => ['nullable', 'string', 'max:64'],
            'type' => ['nullable', Rule::enum(TypeDocument::class)],
            'statut' => ['nullable', Rule::enum(StatutDemande::class)],
            'date_debut' => ['nullable', 'date_format:Y-m-d'],
            'date_fin' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('date_debut'), ['after_or_equal:date_debut'])],
        ], [
            'recherche.string' => 'La recherche est invalide.',
            'recherche.max' => 'La recherche est trop longue.',
            'type.Illuminate\\Validation\\Rules\\Enum' => 'Veuillez sélectionner un type de document valide.',
            'statut.Illuminate\\Validation\\Rules\\Enum' => 'Veuillez sélectionner un statut valide.',
            'date_debut.date_format' => 'La date de début doit être une date valide.',
            'date_fin.date_format' => 'La date de fin doit être une date valide.',
            'date_fin.after_or_equal' => 'La date de fin doit être égale ou postérieure à la date de début.',
        ]);

        $compteurs = ['SCOLARITE' => 0, 'REUSSITE' => 0, 'RELEVE' => 0, 'CONVENTION' => 0];

        foreach (Demande::query()->where('statut', StatutDemande::EnAttente)->selectRaw('type, count(*) as nombre')->groupBy('type')->get() as $groupe) {
            $compteurs[$groupe->type->value] = (int) $groupe->nombre;
        }

        $demandes = Demande::query()->select(['id', 'reference', 'apogee', 'type', 'statut', 'date_depot'])
            ->when(isset($filtres['recherche']), fn (Builder $query) => $query->where(fn (Builder $query) => $query->where('reference', $filtres['recherche'])->orWhere('apogee', $filtres['recherche'])))
            ->when($filtres['type'] ?? null, fn (Builder $query, string $type) => $query->where('type', $type))
            ->when($filtres['statut'] ?? null, fn (Builder $query, string $statut) => $query->where('statut', $statut))
            ->when($filtres['date_debut'] ?? null, fn (Builder $query, string $date) => $query->where('date_depot', '>=', Carbon::parse($date)->startOfDay()))
            ->when($filtres['date_fin'] ?? null, fn (Builder $query, string $date) => $query->where('date_depot', '<', Carbon::parse($date)->addDay()->startOfDay()))
            ->orderByRaw('CASE WHEN statut = ? THEN 0 ELSE 1 END', [StatutDemande::EnAttente->value])
            ->orderBy('date_depot')->orderBy('id')->paginate(15)->withQueryString();

        return view('admin.demandes.index', compact('demandes', 'filtres', 'compteurs'));
    }

    public function show(Request $request, Demande $demande, GestionDocument $gestion): View
    {
        $demande->load([
            'etudiant:apogee,nom,prenom,email,filiere,niveau',
            'decideur:id,login',
            'document:id,demande_id,chemin_prive,version,date_generation,date_verification,empreinte_sha256,empreinte_verifiee,version_verifiee',
        ]);

        $donneesAcademiques = match ($demande->type) {
            TypeDocument::Scolarite => Inscription::query()->where('apogee', $demande->apogee)->where('annee_universitaire', $demande->annee_universitaire)->get(['annee_universitaire', 'filiere', 'niveau', 'statut']),
            TypeDocument::Reussite => Reussite::query()->where('apogee', $demande->apogee)->where('annee_reussite', $demande->annee_reussite)->where('diplome_formation', $demande->diplome_formation)->get(['annee_reussite', 'diplome_formation']),
            TypeDocument::Releve => Note::query()->where('apogee', $demande->apogee)->where('annee_universitaire', $demande->annee_universitaire)->where('semestre', $demande->periode_semestre)->orderBy('module')->get(['module', 'note', 'bareme']),
            TypeDocument::Convention => collect(),
        };

        $document = $demande->document;
        $documentDisponible = $gestion->estDisponible($document);
        $documentVerifie = $documentDisponible && $document->date_verification !== null && $document->version_verifiee === $document->version
            && is_string($document->empreinte_verifiee) && hash_equals($document->empreinte_sha256, $document->empreinte_verifiee);
        $telechargement = $request->session()->get('telechargements_pdf.'.$demande->id, []);
        $documentTelecharge = $documentDisponible && is_array($telechargement) && ($telechargement['version'] ?? null) === $document->version
            && is_string($telechargement['empreinte'] ?? null) && hash_equals($document->empreinte_sha256, $telechargement['empreinte']);

        return view('admin.demandes.show', compact('demande', 'donneesAcademiques', 'documentDisponible', 'documentVerifie', 'documentTelecharge'));
    }

    public function refuser(RefuserDemandeRequest $request, Demande $demande): RedirectResponse
    {
        try {
            $refusee = DB::transaction(function () use ($demande, $request): bool {
                $demandeVerrouillee = Demande::query()->whereKey($demande->id)->lockForUpdate()->firstOrFail();

                $modifiee = Demande::query()->whereKey($demandeVerrouillee->id)->where('statut', StatutDemande::EnAttente)->update([
                    'statut' => StatutDemande::Refusee->value,
                    'motif_refus' => trim($request->validated('motif_refus')),
                    'decideur_id' => $request->user('admin')->getAuthIdentifier(),
                    'date_decision' => now(),
                ]);

                if ($modifiee !== 1) {
                    return false;
                }

                Notification::create([
                    'demande_id' => $demandeVerrouillee->id,
                    'type' => TypeNotification::Refus,
                    'destinataire' => $demandeVerrouillee->etudiant()->value('email'),
                    'etat' => EtatEnvoi::AEnvoyer,
                    'tentatives' => 0,
                    'date_creation' => now(),
                ]);

                return true;
            }, attempts: 3);
        } catch (QueryException $exception) {
            return redirect()->route('admin.demandes.show', $demande)->withErrors(['decision' => 'Le refus n’a pas pu être enregistré. Veuillez réessayer.']);
        }

        if (! $refusee) {
            return redirect()->route('admin.demandes.show', $demande)->withErrors(['decision' => 'Cette demande a déjà été traitée. Aucune nouvelle décision n’a été enregistrée.']);
        }

        return redirect()->route('admin.demandes.show', $demande)->with('success', 'La demande a été refusée. La notification est en attente d’envoi.');
    }
}
