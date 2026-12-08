<?php

namespace Database\Factories;

use App\Models\Etudiant;
use App\Models\Inscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Inscription> */
class InscriptionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'apogee' => Etudiant::factory(),
            'annee_universitaire' => '2026-2027',
            'filiere' => 'Informatique',
            'niveau' => 'Licence 1',
            'statut' => 'VALIDE',
        ];
    }
}
