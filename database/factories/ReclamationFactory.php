<?php

namespace Database\Factories;

use App\EtatReclamation;
use App\Models\Demande;
use App\Models\Reclamation;
use App\MotifReclamation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Reclamation> */
class ReclamationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reference' => (string) Str::uuid(),
            'demande_id' => Demande::factory(),
            'motif' => MotifReclamation::Retard,
            'message' => 'Demande de demonstration.',
            'etat' => EtatReclamation::ATraiter,
            'date_depot' => now(),
        ];
    }
}
