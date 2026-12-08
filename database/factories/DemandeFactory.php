<?php

namespace Database\Factories;

use App\Models\Demande;
use App\Models\Etudiant;
use App\StatutDemande;
use App\TypeDocument;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Demande> */
class DemandeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reference' => (string) Str::uuid(),
            'apogee' => Etudiant::factory(),
            'cle_soumission' => (string) Str::uuid(),
            'type' => TypeDocument::Scolarite,
            'statut' => StatutDemande::EnAttente,
            'date_depot' => now(),
            'annee_universitaire' => '2026-2027',
        ];
    }
}
