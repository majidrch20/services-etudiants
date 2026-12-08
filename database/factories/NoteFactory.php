<?php

namespace Database\Factories;

use App\Models\Etudiant;
use App\Models\Note;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Note> */
class NoteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'apogee' => Etudiant::factory(),
            'annee_universitaire' => '2026-2027',
            'semestre' => 'S1',
            'module' => 'Algorithmique',
            'note' => '14.00',
            'bareme' => '20.00',
        ];
    }
}
