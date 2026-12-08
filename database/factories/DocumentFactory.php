<?php

namespace Database\Factories;

use App\Models\Demande;
use App\Models\Document;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Document> */
class DocumentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'demande_id' => Demande::factory(),
            'chemin_prive' => 'demo/'.Str::uuid().'.pdf',
            'version' => 1,
            'date_generation' => now(),
        ];
    }
}
