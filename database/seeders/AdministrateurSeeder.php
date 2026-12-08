<?php

namespace Database\Seeders;

use App\Models\Administrateur;
use Illuminate\Database\Seeder;

class AdministrateurSeeder extends Seeder
{
    public function run(): void
    {
        $motDePasse = config('services.demo_admin.password');

        if (! is_string($motDePasse) || $motDePasse === '') {
            $this->command?->warn('Administrateur de demonstration ignore : DEMO_ADMIN_PASSWORD est absent.');

            return;
        }

        Administrateur::firstOrCreate(
            ['login' => 'admin.demo'],
            ['mot_de_passe_hash' => $motDePasse],
        );
    }
}
