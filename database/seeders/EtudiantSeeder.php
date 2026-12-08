<?php

namespace Database\Seeders;

use App\Models\Etudiant;
use App\Models\Inscription;
use App\Models\Note;
use App\Models\Reussite;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EtudiantSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            for ($numero = 1; $numero <= 15; $numero++) {
                $suffixe = str_pad((string) $numero, 3, '0', STR_PAD_LEFT);
                $apogee = 'DEMO'.$suffixe;

                $etudiant = Etudiant::firstOrCreate(['apogee' => $apogee], [
                    'cin' => 'DEMO'.$suffixe,
                    'email' => 'etudiant'.$suffixe.'@example.test',
                    'nom' => 'Fictif'.$suffixe,
                    'prenom' => 'Etudiant'.$suffixe,
                    'filiere' => 'Informatique',
                    'niveau' => 'Licence 1',
                ]);

                if ($etudiant->cin !== 'DEMO'.$suffixe || $etudiant->email !== 'etudiant'.$suffixe.'@example.test') {
                    throw new \RuntimeException('Un identifiant de demonstration appartient deja a un autre etudiant.');
                }

                Inscription::firstOrCreate([
                    'apogee' => $apogee,
                    'annee_universitaire' => '2026-2027',
                    'filiere' => 'Informatique',
                ], ['niveau' => 'Licence 1', 'statut' => 'VALIDE']);

                Reussite::firstOrCreate([
                    'apogee' => $apogee,
                    'annee_reussite' => '2025-2026',
                    'diplome_formation' => 'Baccalaureat fictif',
                ]);

                foreach (['Algorithmique', 'Mathematiques'] as $module) {
                    Note::firstOrCreate([
                        'apogee' => $apogee,
                        'annee_universitaire' => '2026-2027',
                        'semestre' => 'S1',
                        'module' => $module,
                    ], ['note' => '14.00', 'bareme' => '20.00']);
                }
            }
        });
    }
}
