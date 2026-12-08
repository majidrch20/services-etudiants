<?php

namespace Tests\Feature;

use App\EtatReclamation;
use App\Models\Administrateur;
use App\Models\Demande;
use App\Models\Document;
use App\Models\Etudiant;
use App\Models\Reclamation;
use App\StatutDemande;
use App\TypeDocument;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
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

    public function test_dashboard_exige_une_session_administrateur(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }

    public function test_dashboard_vide_affiche_zero_et_un_message_clair(): void
    {
        $admin = Administrateur::factory()->create();

        $response = $this->actingAs($admin, 'admin')->get(route('admin.dashboard'));

        $response->assertOk()->assertSee('Aucune demande pour cette sélection.')
            ->assertViewHas('total', 0)
            ->assertViewHas('statuts', ['EN_ATTENTE' => 0, 'ACCEPTEE' => 0, 'REFUSEE' => 0])
            ->assertViewHas('types', ['SCOLARITE' => 0, 'REUSSITE' => 0, 'RELEVE' => 0, 'CONVENTION' => 0])
            ->assertViewHas('reclamations', ['A_TRAITER' => 0, 'REPONDUE' => 0]);
    }

    public function test_dashboard_calcule_les_statistiques_et_ne_revele_pas_de_donnees_personnelles(): void
    {
        $admin = Administrateur::factory()->create();
        $etudiant = Etudiant::factory()->create(['cin' => 'SECRET-CIN-UNIQUE', 'email' => 'secret@example.test']);
        $attente = $this->creerDemande($etudiant, $admin, TypeDocument::Scolarite, StatutDemande::EnAttente, '2026-01-01 09:00:00');
        $this->creerDemande($etudiant, $admin, TypeDocument::Reussite, StatutDemande::Acceptee, '2026-01-02 09:00:00');
        $this->creerDemande($etudiant, $admin, TypeDocument::Releve, StatutDemande::Refusee, '2026-01-03 09:00:00');
        $this->creerDemande($etudiant, $admin, TypeDocument::Convention, StatutDemande::EnAttente, '2026-01-04 09:00:00');
        Reclamation::factory()->for($attente)->create();
        Reclamation::factory()->for($attente)->create(['etat' => EtatReclamation::Repondue, 'repondant_id' => $admin->id, 'reponse' => 'Réponse fictive', 'date_reponse' => now()]);

        $response = $this->actingAs($admin, 'admin')->get(route('admin.dashboard'));

        $response->assertOk()->assertViewHas('total', 4)
            ->assertViewHas('statuts', ['EN_ATTENTE' => 2, 'ACCEPTEE' => 1, 'REFUSEE' => 1])
            ->assertViewHas('types', ['SCOLARITE' => 1, 'REUSSITE' => 1, 'RELEVE' => 1, 'CONVENTION' => 1])
            ->assertViewHas('reclamations', ['A_TRAITER' => 1, 'REPONDUE' => 1])
            ->assertDontSee('SECRET-CIN-UNIQUE')->assertDontSee('secret@example.test')->assertDontSee($admin->mot_de_passe_hash);
    }

    public function test_filtres_cumulent_type_et_periode_sur_demandes_et_reclamations(): void
    {
        $admin = Administrateur::factory()->create();
        $etudiant = Etudiant::factory()->create();
        $incluse = $this->creerDemande($etudiant, $admin, TypeDocument::Scolarite, StatutDemande::EnAttente, '2026-03-31 23:59:59');
        $ancienne = $this->creerDemande($etudiant, $admin, TypeDocument::Scolarite, StatutDemande::Refusee, '2026-02-28 23:59:59');
        $autreType = $this->creerDemande($etudiant, $admin, TypeDocument::Convention, StatutDemande::EnAttente, '2026-03-12 12:00:00');
        Reclamation::factory()->for($incluse)->create();
        Reclamation::factory()->for($ancienne)->create();
        Reclamation::factory()->for($autreType)->create();

        $response = $this->actingAs($admin, 'admin')->get(route('admin.dashboard', ['type' => 'SCOLARITE', 'date_debut' => '2026-03-01', 'date_fin' => '2026-03-31']));

        $response->assertOk()->assertViewHas('total', 1)
            ->assertViewHas('statuts', ['EN_ATTENTE' => 1, 'ACCEPTEE' => 0, 'REFUSEE' => 0])
            ->assertViewHas('types', ['SCOLARITE' => 1, 'REUSSITE' => 0, 'RELEVE' => 0, 'CONVENTION' => 0])
            ->assertViewHas('reclamations', ['A_TRAITER' => 1, 'REPONDUE' => 0])
            ->assertSee($incluse->reference)->assertDontSee($ancienne->reference)->assertDontSee($autreType->reference);
    }

    public function test_cinq_demandes_les_plus_recentes_sont_triees_par_date(): void
    {
        $admin = Administrateur::factory()->create();
        $etudiant = Etudiant::factory()->create();
        $demandes = [];
        for ($jour = 1; $jour <= 6; $jour++) {
            $demandes[] = $this->creerDemande($etudiant, $admin, TypeDocument::Scolarite, StatutDemande::EnAttente, sprintf('2026-03-%02d 12:00:00', $jour));
        }

        $response = $this->actingAs($admin, 'admin')->get(route('admin.dashboard'));

        $response->assertOk()->assertDontSee($demandes[0]->reference)
            ->assertSeeInOrder(array_map(fn (Demande $demande): string => $demande->reference, array_reverse(array_slice($demandes, 1))));
    }

    public function test_les_filtres_de_debut_et_de_fin_peuvent_etre_utilises_separement(): void
    {
        $admin = Administrateur::factory()->create();
        $etudiant = Etudiant::factory()->create();
        $avant = $this->creerDemande($etudiant, $admin, TypeDocument::Scolarite, StatutDemande::EnAttente, '2026-03-01 00:00:00');
        $apres = $this->creerDemande($etudiant, $admin, TypeDocument::Releve, StatutDemande::EnAttente, '2026-03-02 23:59:59');

        $this->actingAs($admin, 'admin')->get(route('admin.dashboard', ['date_debut' => '2026-03-02']))
            ->assertOk()->assertViewHas('total', 1)->assertSee($apres->reference)->assertDontSee($avant->reference);
        $this->get(route('admin.dashboard', ['date_fin' => '2026-03-01']))
            ->assertOk()->assertViewHas('total', 1)->assertSee($avant->reference)->assertDontSee($apres->reference);
    }

    public function test_filtre_de_type_seul_conserve_toutes_les_dates(): void
    {
        $admin = Administrateur::factory()->create();
        $etudiant = Etudiant::factory()->create();
        $this->creerDemande($etudiant, $admin, TypeDocument::Releve, StatutDemande::EnAttente, '2025-01-01 00:00:00');
        $this->creerDemande($etudiant, $admin, TypeDocument::Releve, StatutDemande::Refusee, '2026-12-31 23:59:59');
        $this->creerDemande($etudiant, $admin, TypeDocument::Scolarite, StatutDemande::EnAttente, '2026-03-01 00:00:00');

        $this->actingAs($admin, 'admin')->get(route('admin.dashboard', ['type' => 'RELEVE']))
            ->assertOk()->assertViewHas('total', 2)
            ->assertViewHas('statuts', ['EN_ATTENTE' => 1, 'ACCEPTEE' => 0, 'REFUSEE' => 1]);
    }

    public function test_filtres_invalides_sont_refuses(): void
    {
        $admin = Administrateur::factory()->create();

        $this->actingAs($admin, 'admin')->from(route('admin.dashboard'))->get(route('admin.dashboard', ['type' => 'INCONNU', 'date_debut' => '2026-04-10', 'date_fin' => '2026-04-01']))
            ->assertRedirect(route('admin.dashboard'))->assertSessionHasErrors(['type', 'date_fin']);
    }

    private function creerDemande(Etudiant $etudiant, Administrateur $admin, TypeDocument $type, StatutDemande $statut, string $date): Demande
    {
        $champs = match ($type) {
            TypeDocument::Scolarite => ['annee_universitaire' => '2026-2027'],
            TypeDocument::Reussite => ['annee_universitaire' => null, 'annee_reussite' => '2025-2026', 'diplome_formation' => 'Licence fictive'],
            TypeDocument::Releve => ['annee_universitaire' => '2026-2027', 'periode_semestre' => 'S1'],
            TypeDocument::Convention => ['annee_universitaire' => null, 'organisme_accueil' => 'Entreprise fictive', 'adresse_organisme' => 'Adresse fictive', 'sujet_stage' => 'Stage fictif', 'date_debut' => '2026-07-01', 'date_fin' => '2026-08-01', 'encadrant_organisme' => 'Encadrant fictif', 'contact_organisme' => 'contact@example.test'],
        };

        $demande = Demande::factory()->for($etudiant, 'etudiant')->create($champs + [
            'type' => $type,
            'statut' => $statut,
            'date_depot' => $date,
            'decideur_id' => $statut === StatutDemande::EnAttente ? null : $admin->id,
            'date_decision' => $statut === StatutDemande::EnAttente ? null : Carbon::parse($date)->addDay(),
            'motif_refus' => $statut === StatutDemande::Refusee ? 'Motif fictif' : null,
        ]);

        if ($statut === StatutDemande::Acceptee) {
            Document::factory()->for($demande)->create(['date_verification' => $demande->date_decision]);
        }

        return $demande;
    }
}
