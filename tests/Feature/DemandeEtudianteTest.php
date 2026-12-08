<?php

namespace Tests\Feature;

use App\EtatEnvoi;
use App\Models\Demande;
use App\Models\Etudiant;
use App\Models\Inscription;
use App\Models\Note;
use App\Models\Notification;
use App\Models\Reussite;
use App\StatutDemande;
use App\TypeDocument;
use App\TypeNotification;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DemandeEtudianteTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:' || config('database.connections.sqlite.url')) {
            throw new \RuntimeException('Les tests exigent exclusivement SQLite en mémoire.');
        }

        Artisan::call('migrate', ['--no-interaction' => true]);
        $this->withoutVite();
    }

    #[DataProvider('documentsValides')]
    public function test_un_triplet_valide_depose_chacun_des_quatre_documents(string $type, array $champs): void
    {
        $etudiant = Etudiant::factory()->create(['apogee' => '000012345']);
        Inscription::factory()->for($etudiant)->create();
        Reussite::factory()->for($etudiant)->create();
        Note::factory()->for($etudiant)->create();

        $reponse = $this->post(route('demandes.store'), $this->identification($etudiant) + ['type' => $type] + $champs);

        $reponse->assertRedirect(route('demandes.confirmation'));
        $demande = Demande::firstOrFail();
        $this->assertSame('000012345', $demande->apogee);
        $this->assertSame(TypeDocument::from($type), $demande->type);
        $this->assertSame(StatutDemande::EnAttente, $demande->statut);
        $this->assertNotEmpty($demande->reference);
        $this->assertSame(1, Notification::count());
        $notification = Notification::firstOrFail();
        $this->assertSame($demande->id, $notification->demande_id);
        $this->assertSame(TypeNotification::Depot, $notification->type);
        $this->assertSame(EtatEnvoi::AEnvoyer, $notification->etat);
        $this->assertSame($etudiant->email, $notification->destinataire);
        $this->get(route('demandes.confirmation'))->assertOk()->assertSee($demande->reference)->assertSee('En attente');
    }

    public static function documentsValides(): array
    {
        return [
            'scolarité' => ['SCOLARITE', ['annee_universitaire' => '2026-2027']],
            'réussite' => ['REUSSITE', ['annee_reussite' => '2025-2026', 'diplome_formation' => 'Licence Informatique']],
            'relevé' => ['RELEVE', ['annee_universitaire' => '2026-2027', 'periode_semestre' => 'S1']],
            'convention' => ['CONVENTION', self::stage()],
        ];
    }

    public function test_identite_incorrecte_ne_cree_rien_et_ne_conserve_pas_les_donnees(): void
    {
        $etudiant = Etudiant::factory()->create();
        $donnees = $this->identification($etudiant) + ['type' => 'CONVENTION'] + self::stage();
        $donnees['cin'] = 'CIN-INCORRECTE';

        $this->from(route('demandes.create'))->post(route('demandes.store'), $donnees)
            ->assertRedirect(route('demandes.create'))
            ->assertSessionHasErrors(['identification' => 'Les informations d’identification ne correspondent pas. Veuillez les vérifier.']);

        $this->assertSame(0, Demande::count());
        $this->assertSame(0, Notification::count());
        $this->assertArrayNotHasKey('cin', session()->getOldInput());
        $this->assertArrayNotHasKey('apogee', session()->getOldInput());
        $this->assertArrayNotHasKey('email', session()->getOldInput());
        $this->assertArrayNotHasKey('contact_organisme', session()->getOldInput());
    }

    public function test_triplet_provenant_de_plusieurs_etudiants_est_refuse(): void
    {
        $premier = Etudiant::factory()->create();
        $second = Etudiant::factory()->create();
        $donnees = $this->identification($premier) + ['type' => 'CONVENTION'] + self::stage();
        $donnees['cin'] = $second->cin;

        $this->from(route('demandes.create'))->post(route('demandes.store'), $donnees)->assertSessionHasErrors('identification');

        $this->assertSame(0, Demande::count());
        $this->assertSame(0, Notification::count());
    }

    #[DataProvider('champsManquants')]
    public function test_champ_requis_manquant_est_refuse(string $type, array $champs, string $champManquant): void
    {
        $etudiant = Etudiant::factory()->create();
        unset($champs[$champManquant]);

        $this->from(route('demandes.create'))->post(route('demandes.store'), $this->identification($etudiant) + ['type' => $type] + $champs)
            ->assertSessionHasErrors($champManquant);

        $this->assertSame(0, Demande::count());
        $this->assertSame(0, Notification::count());
        $this->assertArrayNotHasKey('cin', session()->getOldInput());
    }

    public static function champsManquants(): array
    {
        return [
            'année scolarité' => ['SCOLARITE', ['annee_universitaire' => '2026-2027'], 'annee_universitaire'],
            'année réussite' => ['REUSSITE', ['annee_reussite' => '2025-2026', 'diplome_formation' => 'Licence'], 'annee_reussite'],
            'diplôme' => ['REUSSITE', ['annee_reussite' => '2025-2026', 'diplome_formation' => 'Licence'], 'diplome_formation'],
            'année relevé' => ['RELEVE', ['annee_universitaire' => '2026-2027', 'periode_semestre' => 'S1'], 'annee_universitaire'],
            'semestre' => ['RELEVE', ['annee_universitaire' => '2026-2027', 'periode_semestre' => 'S1'], 'periode_semestre'],
            ...array_combine(array_map(fn (string $champ): string => 'stage '.$champ, array_keys(self::stage())), array_map(fn (string $champ): array => ['CONVENTION', self::stage(), $champ], array_keys(self::stage()))),
        ];
    }

    public function test_dates_de_stage_incoherentes_sont_refusees(): void
    {
        $etudiant = Etudiant::factory()->create();
        $stage = self::stage();
        $stage['date_fin'] = '2026-01-01';

        $this->from(route('demandes.create'))->post(route('demandes.store'), $this->identification($etudiant) + ['type' => 'CONVENTION'] + $stage)
            ->assertSessionHasErrors('date_fin');
        $this->assertSame(0, Demande::count());
    }

    public function test_une_adresse_email_invalide_est_refusee_en_francais(): void
    {
        $etudiant = Etudiant::factory()->create();
        $donnees = $this->identification($etudiant) + ['type' => 'CONVENTION'] + self::stage();
        $donnees['email'] = 'adresse-invalide';

        $this->from(route('demandes.create'))->post(route('demandes.store'), $donnees)
            ->assertSessionHasErrors(['email' => 'Veuillez saisir une adresse e-mail valide.']);
        $this->assertSame(0, Demande::count());
    }

    public function test_un_type_invalide_est_refuse_en_francais(): void
    {
        $etudiant = Etudiant::factory()->create();

        $this->from(route('demandes.create'))->post(route('demandes.store'), $this->identification($etudiant) + ['type' => 'INCONNU'])
            ->assertSessionHasErrors(['type' => 'Veuillez choisir un type de document valide.']);
        $this->assertSame(0, Demande::count());
    }

    public function test_un_formulaire_malforme_ne_casse_pas_la_page_de_validation(): void
    {
        $this->from(route('demandes.create'))->post(route('demandes.store'), ['type' => ['invalide'], 'cle_soumission' => ['invalide']])
            ->assertSessionHasErrors(['type', 'cle_soumission']);

        $this->get(route('demandes.create'))->assertOk();
    }

    public function test_champs_non_applicables_sont_ignores(): void
    {
        $etudiant = Etudiant::factory()->create();
        Inscription::factory()->for($etudiant)->create();

        $this->post(route('demandes.store'), $this->identification($etudiant) + ['type' => 'SCOLARITE', 'annee_universitaire' => '2026-2027', 'organisme_accueil' => 'Ne doit pas être enregistré'])
            ->assertRedirect(route('demandes.confirmation'));

        $this->assertNull(Demande::firstOrFail()->organisme_accueil);
    }

    public function test_deux_soumissions_distinctes_sont_autorisees(): void
    {
        $etudiant = Etudiant::factory()->create();

        $this->post(route('demandes.store'), $this->identification($etudiant) + ['type' => 'CONVENTION'] + self::stage())->assertRedirect(route('demandes.confirmation'));
        $this->post(route('demandes.store'), $this->identification($etudiant) + ['type' => 'CONVENTION'] + self::stage())->assertRedirect(route('demandes.confirmation'));

        $this->assertSame(2, Demande::count());
        $this->assertSame(2, Notification::count());
    }

    public function test_periode_absente_des_donnees_academiques_est_refusee(): void
    {
        $etudiant = Etudiant::factory()->create();

        $this->from(route('demandes.create'))->post(route('demandes.store'), $this->identification($etudiant) + ['type' => 'RELEVE', 'annee_universitaire' => '2099-2100', 'periode_semestre' => 'S99'])
            ->assertSessionHasErrors('identification');
        $this->assertSame(0, Demande::count());
    }

    public function test_double_soumission_conserve_une_seule_demande_et_notification(): void
    {
        $etudiant = Etudiant::factory()->create();
        $donnees = $this->identification($etudiant) + ['type' => 'CONVENTION'] + self::stage();

        $this->post(route('demandes.store'), $donnees)->assertRedirect(route('demandes.confirmation'));
        $reference = Demande::firstOrFail()->reference;
        $this->post(route('demandes.store'), $donnees)->assertRedirect(route('demandes.confirmation'));

        $this->assertSame(1, Demande::count());
        $this->assertSame(1, Notification::count());
        $this->get(route('demandes.confirmation'))->assertSee($reference);
    }

    public function test_echec_de_creation_de_notification_annule_la_demande(): void
    {
        $etudiant = Etudiant::factory()->create();
        DB::statement("CREATE TRIGGER empecher_notification BEFORE INSERT ON notifications BEGIN SELECT RAISE(ABORT, 'erreur'); END");

        $this->post(route('demandes.store'), $this->identification($etudiant) + ['type' => 'CONVENTION'] + self::stage())->assertStatus(503);

        $this->assertSame(0, Demande::count());
        $this->assertSame(0, Notification::count());
    }

    public function test_formulaire_ne_divulgue_aucune_identite_et_confirmation_exige_la_session(): void
    {
        $etudiant = Etudiant::factory()->create(['nom' => 'NomConfidentielUnique', 'cin' => 'CINSECRETUNIQUE', 'email' => 'confidentiel@example.test']);
        Inscription::factory()->for($etudiant)->create();

        $this->get(route('demandes.create'))->assertOk()->assertDontSee('NomConfidentielUnique')->assertDontSee('CINSECRETUNIQUE')->assertDontSee('confidentiel@example.test')->assertSee('2026-2027');
        $this->get(route('demandes.confirmation'))->assertRedirect(route('demandes.create'));
    }

    public function test_limitation_des_tentatives_de_depot(): void
    {
        for ($tentative = 0; $tentative < 10; $tentative++) {
            $this->post(route('demandes.store'), [])->assertSessionHasErrors();
        }

        $this->post(route('demandes.store'), [])->assertStatus(429)->assertSee('Trop de tentatives');
    }

    private function identification(Etudiant $etudiant): array
    {
        return ['email' => $etudiant->email, 'apogee' => $etudiant->apogee, 'cin' => $etudiant->cin, 'cle_soumission' => (string) Str::uuid()];
    }

    private static function stage(): array
    {
        return ['organisme_accueil' => 'Entreprise fictive', 'adresse_organisme' => 'Adresse fictive', 'sujet_stage' => 'Sujet fictif', 'date_debut' => '2026-07-01', 'date_fin' => '2026-08-31', 'encadrant_organisme' => 'Encadrant fictif', 'contact_organisme' => 'contact@example.test'];
    }
}
