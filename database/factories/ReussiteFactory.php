<?php

namespace Database\Factories;

use App\Models\Etudiant;
use App\Models\Reussite;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Reussite> */
class ReussiteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'apogee' => Etudiant::factory(),
            'annee_reussite' => '2025-2026',
            'diplome_formation' => 'Licence Informatique',
        ];
    }
}
