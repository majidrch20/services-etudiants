<?php

namespace App\Http\Controllers;

use App\Models\Demande;
use App\Models\Reclamation;
use App\TypeDocument;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filtres = $request->validate([
            'type' => ['nullable', Rule::enum(TypeDocument::class)],
            'date_debut' => ['nullable', 'date_format:Y-m-d'],
            'date_fin' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('date_debut'), ['after_or_equal:date_debut'])],
        ], [
            'type.Illuminate\\Validation\\Rules\\Enum' => 'Veuillez sélectionner un type de document valide.',
            'date_debut.date_format' => 'La date de début doit être une date valide.',
            'date_fin.date_format' => 'La date de fin doit être une date valide.',
            'date_fin.after_or_equal' => 'La date de fin doit être égale ou postérieure à la date de début.',
        ]);

        $appliquerFiltres = function (Builder $query) use ($filtres): void {
            $query->when($filtres['type'] ?? null, fn (Builder $query, string $type) => $query->where('type', $type))
                ->when($filtres['date_debut'] ?? null, fn (Builder $query, string $date) => $query->where('date_depot', '>=', Carbon::parse($date)->startOfDay()))
                ->when($filtres['date_fin'] ?? null, fn (Builder $query, string $date) => $query->where('date_depot', '<', Carbon::parse($date)->addDay()->startOfDay()));
        };

        $demandes = Demande::query();
        $appliquerFiltres($demandes);

        $statuts = ['EN_ATTENTE' => 0, 'ACCEPTEE' => 0, 'REFUSEE' => 0];
        $types = ['SCOLARITE' => 0, 'REUSSITE' => 0, 'RELEVE' => 0, 'CONVENTION' => 0];
        $reclamations = ['A_TRAITER' => 0, 'REPONDUE' => 0];

        foreach ((clone $demandes)->selectRaw('type, statut, count(*) as nombre')->groupBy('type', 'statut')->get() as $groupe) {
            $nombre = (int) $groupe->nombre;
            $statuts[$groupe->statut->value] += $nombre;
            $types[$groupe->type->value] += $nombre;
        }

        foreach (Reclamation::query()->whereHas('demande', $appliquerFiltres)->selectRaw('etat, count(*) as nombre')->groupBy('etat')->get() as $groupe) {
            $reclamations[$groupe->etat->value] = (int) $groupe->nombre;
        }

        $demandesRecentes = (clone $demandes)->select(['id', 'reference', 'type', 'statut', 'date_depot'])
            ->orderByDesc('date_depot')->orderByDesc('id')->limit(5)->get();

        return view('admin.dashboard', [
            'filtres' => $filtres,
            'statuts' => $statuts,
            'types' => $types,
            'reclamations' => $reclamations,
            'total' => array_sum($statuts),
            'demandesRecentes' => $demandesRecentes,
        ]);
    }
}
