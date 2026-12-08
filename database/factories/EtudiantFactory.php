<?php

namespace Database\Factories;

use App\Models\Etudiant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Etudiant> */
class EtudiantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'apogee' => 'F'.fake()->unique()->numerify('#########'),
            'cin' => 'F'.fake()->unique()->numerify('#########'),
            'email' => fake()->unique()->safeEmail(),
            'nom' => fake()->lastName(),
            'prenom' => fake()->firstName(),
            'filiere' => 'Informatique',
            'niveau' => 'Licence 1',
        ];
    }
}
