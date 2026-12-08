<?php

namespace Database\Factories;

use App\Models\Administrateur;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Administrateur> */
class AdministrateurFactory extends Factory
{
    public function definition(): array
    {
        return [
            'login' => fake()->unique()->userName(),
            'mot_de_passe_hash' => fake()->sha256(),
        ];
    }
}
