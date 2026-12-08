<?php

namespace Tests\Feature;

use App\EtatReclamation;
use App\Models\Administrateur;
use App\Models\Demande;
use App\Models\Document;
use App\Models\Etudiant;
use App\Models\Inscription;
use App\Models\Note;
use App\Models\Notification;
use App\Models\Reclamation;
use App\Models\Reussite;
use App\StatutDemande;
use App\TypeNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SocleMetierTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:' || config('database.connections.sqlite.url')) {
            throw new \RuntimeException('Les tests du socle exigent exclusivement SQLite en memoire.');
        }

        Artisan::call('migrate', ['--no-interaction' => true]);
    }

    public function test_relations_et_casts_retrouvent_le_dossier_etudiant(): void
    {
        $etudiant = Etudiant::factory()->create();
        $demande = Demande::factory()->for($etudiant, 'etudiant')->create();
        $document = Document::factory()->for($demande)->create();
        $reclamation = Reclamation::factory()->for($demande)->create();
        $notification = Notification::factory()->for($demande)->create();
        $inscription = Inscription::factory()->for($etudiant)->create();
        $reussite = Reussite::factory()->for($etudiant)->create();
        $note = Note::factory()->for($etudiant)->create();

        $this->assertSame($etudiant->apogee, $demande->etudiant->apogee);
        $this->assertSame($document->id, $demande->document->id);
        $this->assertSame($reclamation->id, $demande->reclamations->first()->id);
        $this->assertSame($notification->id, $demande->notifications->first()->id);
        $this->assertSame($inscription->id, $etudiant->inscriptions->first()->id);
        $this->assertSame($reussite->id, $etudiant->reussites->first()->id);
        $this->assertSame($note->id, $etudiant->notes->first()->id);
        $this->assertSame(StatutDemande::EnAttente, $demande->refresh()->statut);
        $this->assertSame('14.00', $note->refresh()->note);
    }

    #[DataProvider('identifiantsUniques')]
    public function test_identifiant_etudiant_duplique_est_refuse(string $champ): void
    {
        $etudiant = Etudiant::factory()->create();

        $this->expectException(QueryException::class);
        Etudiant::factory()->create([$champ => $etudiant->{$champ}]);
    }

    public static function identifiantsUniques(): array
    {
        return ['apogee' => ['apogee'], 'cin' => ['cin'], 'email' => ['email']];
    }

    public function test_cle_de_soumission_ne_peut_pas_etre_reutilisee_pour_le_meme_etudiant(): void
    {
        $demande = Demande::factory()->create();

        $this->expectException(QueryException::class);
        Demande::factory()->create(['apogee' => $demande->apogee, 'cle_soumission' => $demande->cle_soumission]);
    }

    public function test_une_seule_reclamation_ouverte_par_demande_et_motif(): void
    {
        $reclamation = Reclamation::factory()->create();

        $this->expectException(QueryException::class);
        Reclamation::factory()->create(['demande_id' => $reclamation->demande_id, 'motif' => $reclamation->motif]);
    }

    public function test_une_reclamation_repondue_permet_une_nouvelle_reclamation_du_meme_motif(): void
    {
        $administrateur = Administrateur::factory()->create();
        $reclamation = Reclamation::factory()->create(['etat' => EtatReclamation::Repondue, 'repondant_id' => $administrateur->id, 'reponse' => 'Reponse', 'date_reponse' => now()]);

        $nouvelle = Reclamation::factory()->create(['demande_id' => $reclamation->demande_id, 'motif' => $reclamation->motif]);

        $this->assertModelExists($nouvelle);
    }

    public function test_notification_metier_unique_par_demande_et_type(): void
    {
        $notification = Notification::factory()->create();

        $this->expectException(QueryException::class);
        Notification::factory()->create(['demande_id' => $notification->demande_id, 'type' => TypeNotification::Depot]);
    }

    public function test_un_seul_document_courant_par_demande(): void
    {
        $document = Document::factory()->create();

        $this->expectException(QueryException::class);
        Document::factory()->create(['demande_id' => $document->demande_id]);
    }

    #[DataProvider('modelesAcademiques')]
    public function test_donnee_academique_dupliquee_est_refusee(string $modele, array $cles): void
    {
        $existant = $modele::factory()->create();
        $attributs = [];
        foreach ($cles as $cle) {
            $attributs[$cle] = $existant->{$cle};
        }

        $this->expectException(QueryException::class);
        $modele::factory()->create($attributs);
    }

    public static function modelesAcademiques(): array
    {
        return [
            'inscription' => [Inscription::class, ['apogee', 'annee_universitaire', 'filiere']],
            'reussite' => [Reussite::class, ['apogee', 'annee_reussite', 'diplome_formation']],
            'note' => [Note::class, ['apogee', 'annee_universitaire', 'semestre', 'module']],
        ];
    }

    public function test_les_cles_etrangeres_empechent_une_demande_orpheline(): void
    {
        $this->assertSame(1, (int) DB::selectOne('PRAGMA foreign_keys')->foreign_keys);

        $this->expectException(QueryException::class);
        Demande::factory()->create(['apogee' => 'INEXISTANT']);
    }

    public function test_les_donnees_de_demo_sont_coherentes_et_reproductibles(): void
    {
        config(['services.demo_admin.password' => 'mot-de-passe-fictif-test']);

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(15, Etudiant::count());
        $this->assertSame(15, Inscription::count());
        $this->assertSame(15, Reussite::count());
        $this->assertSame(30, Note::count());
        $this->assertSame(1, Administrateur::count());
        $this->assertTrue(Hash::check('mot-de-passe-fictif-test', Administrateur::firstOrFail()->mot_de_passe_hash));
        $this->assertSame(0, Note::whereColumn('note', '>', 'bareme')->count());
    }

    public function test_administrateur_demo_non_cree_sans_mot_de_passe(): void
    {
        config(['services.demo_admin.password' => null]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, Administrateur::count());
    }
}
