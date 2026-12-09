<?php

namespace Tests\Feature;

use App\EtatEnvoi;
use App\Models\Administrateur;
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
use Tests\TestCase;

class AdminDemandeTest extends TestCase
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

    public function test_les_routes_administratives_sont_protegees(): void
    {
        $demande = Demande::factory()->create();

        $this->get(route('admin.demandes.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.demandes.show', $demande))->assertRedirect(route('admin.login'));
        $this->post(route('admin.demandes.refuser', $demande), ['motif_refus' => 'Motif'])->assertRedirect(route('admin.login'));
        $this->assertSame(StatutDemande::EnAttente, $demande->fresh()->statut);
    }

    public function test_liste_priorise_les_demandes_en_attente_les_plus_anciennes(): void
    {
        $admin = Administrateur::factory()->create();
        $ancienne = Demande::factory()->create(['reference' => 'ATTENTE-ANCIENNE', 'date_depot' => '2026-01-01 10:00:00']);
        $recente = Demande::factory()->create(['reference' => 'ATTENTE-RECENTE', 'date_depot' => '2026-03-01 10:00:00']);
        $refusee = Demande::factory()->create(['reference' => 'REFUSEE-ANCIENNE', 'date_depot' => '2025-01-01 10:00:00', 'statut' => StatutDemande::Refusee, 'decideur_id' => $admin->id, 'date_decision' => '2025-01-02', 'motif_refus' => 'Motif']);

        $this->actingAs($admin, 'admin')->get(route('admin.demandes.index'))->assertOk()
            ->assertSeeInOrder([$ancienne->reference, $recente->reference, $refusee->reference])
            ->assertViewHas('compteurs', fn (array $compteurs): bool => $compteurs['SCOLARITE'] === 2);
    }

    public function test_recherche_exacte_par_reference_et_apogee_et_filtres_cumules(): void
    {
        $admin = Administrateur::factory()->create();
        $etudiant = Etudiant::factory()->create(['apogee' => '001234']);
        $demande = Demande::factory()->for($etudiant, 'etudiant')->create(['reference' => 'REF-TEST-EXACTE', 'date_depot' => '2026-03-31 23:59:59']);
        $autre = Demande::factory()->create(['reference' => 'REF-AUTRE', 'date_depot' => '2026-03-15 10:00:00']);

        $this->actingAs($admin, 'admin')->get(route('admin.demandes.index', ['recherche' => 'REF-TEST-EXACTE', 'type' => 'SCOLARITE', 'statut' => 'EN_ATTENTE', 'date_debut' => '2026-03-01', 'date_fin' => '2026-03-31']))
            ->assertOk()->assertSee($demande->reference)->assertDontSee($autre->reference);
        $this->get(route('admin.demandes.index', ['recherche' => '001234']))->assertOk()->assertSee($demande->reference)->assertDontSee($autre->reference);
        $this->get(route('admin.demandes.index', ['recherche' => 'REF-TEST']))->assertOk()->assertDontSee($demande->reference);
    }

    public function test_filtres_invalides_sont_refuses(): void
    {
        $admin = Administrateur::factory()->create();

        $this->actingAs($admin, 'admin')->from(route('admin.demandes.index'))->get(route('admin.demandes.index', ['type' => 'INCONNU', 'statut' => 'INCONNU', 'date_debut' => '2026-04-10', 'date_fin' => '2026-04-01']))
            ->assertRedirect(route('admin.demandes.index'))->assertSessionHasErrors(['type', 'statut', 'date_fin']);
    }

    public function test_filtres_type_statut_et_dates_excluent_les_dossiers_hors_perimetre(): void
    {
        $admin = Administrateur::factory()->create();
        $incluse = Demande::factory()->create(['reference' => 'INCLUSE', 'date_depot' => '2026-03-31 23:59:59']);
        $horsPeriode = Demande::factory()->create(['reference' => 'HORS-PERIODE', 'date_depot' => '2026-04-01 00:00:00']);
        $autreStatut = Demande::factory()->create(['reference' => 'AUTRE-STATUT', 'date_depot' => '2026-03-15 12:00:00', 'statut' => StatutDemande::Refusee, 'decideur_id' => $admin->id, 'date_decision' => '2026-03-16', 'motif_refus' => 'Motif']);
        $autreType = Demande::factory()->create(['reference' => 'AUTRE-TYPE', 'date_depot' => '2026-03-15 12:00:00', 'type' => TypeDocument::Releve, 'periode_semestre' => 'S1']);

        $this->actingAs($admin, 'admin')->get(route('admin.demandes.index', ['type' => 'SCOLARITE', 'statut' => 'EN_ATTENTE', 'date_debut' => '2026-03-01', 'date_fin' => '2026-03-31']))
            ->assertOk()->assertSee($incluse->reference)->assertDontSee($horsPeriode->reference)->assertDontSee($autreStatut->reference)->assertDontSee($autreType->reference);
    }

    public function test_pagination_conserve_les_filtres(): void
    {
        $admin = Administrateur::factory()->create();
        Demande::factory()->count(16)->create(['type' => TypeDocument::Scolarite]);

        $this->actingAs($admin, 'admin')->get(route('admin.demandes.index', ['type' => 'SCOLARITE', 'page' => 2]))
            ->assertOk()->assertViewHas('demandes', fn ($demandes): bool => $demandes->total() === 16 && $demandes->currentPage() === 2 && $demandes->count() === 1)
            ->assertSee('type=SCOLARITE', false);
    }

    public function test_detail_affiche_le_dossier_utile_sans_cin_et_les_actions_sont_desactivees(): void
    {
        $admin = Administrateur::factory()->create();
        $etudiant = Etudiant::factory()->create(['cin' => 'CIN-PRIVEE-TEST', 'nom' => 'NomEtudiant']);
        $demande = Demande::factory()->for($etudiant, 'etudiant')->create(['reference' => 'REF-DETAIL', 'type' => TypeDocument::Releve, 'annee_universitaire' => '2026-2027', 'periode_semestre' => 'S1']);
        Note::factory()->for($etudiant)->create(['module' => 'Algorithmique', 'semestre' => 'S1']);
        Note::factory()->for($etudiant)->create(['module' => 'SECRET-AUTRE-PERIODE', 'semestre' => 'S2']);

        $this->actingAs($admin, 'admin')->get(route('admin.demandes.show', $demande))->assertOk()
            ->assertSee('REF-DETAIL')->assertSee('NomEtudiant')->assertSee('Algorithmique')->assertSee('14.00')
            ->assertDontSee('CIN-PRIVEE-TEST')->assertDontSee('SECRET-AUTRE-PERIODE')
            ->assertSee('Générer le PDF')->assertSee('Télécharger le document')->assertSee('Confirmer la vérification')->assertSee('Accepter')
            ->assertSee('disabled', false);
    }

    public function test_detail_selectionne_les_inscriptions_et_reussites_de_la_periode_demandee(): void
    {
        $admin = Administrateur::factory()->create();
        $etudiant = Etudiant::factory()->create();
        $scolarite = Demande::factory()->for($etudiant, 'etudiant')->create(['annee_universitaire' => '2026-2027']);
        Inscription::factory()->for($etudiant)->create(['filiere' => 'Informatique', 'annee_universitaire' => '2026-2027']);
        Inscription::factory()->for($etudiant)->create(['filiere' => 'SECRET-ANCIEN', 'annee_universitaire' => '2020-2021']);
        $reussite = Demande::factory()->for($etudiant, 'etudiant')->create(['type' => TypeDocument::Reussite, 'annee_universitaire' => null, 'annee_reussite' => '2025-2026', 'diplome_formation' => 'Licence fictive']);
        Reussite::factory()->for($etudiant)->create(['annee_reussite' => '2025-2026', 'diplome_formation' => 'Licence fictive']);
        Reussite::factory()->for($etudiant)->create(['annee_reussite' => '2020-2021', 'diplome_formation' => 'SECRET-AUTRE-DIPLOME']);

        $this->actingAs($admin, 'admin')->get(route('admin.demandes.show', $scolarite))->assertOk()->assertSee('Informatique')->assertDontSee('SECRET-ANCIEN');
        $this->get(route('admin.demandes.show', $reussite))->assertOk()->assertSee('Licence fictive')->assertDontSee('SECRET-AUTRE-DIPLOME');
    }

    public function test_detail_convention_affiche_les_champs_et_echappe_les_donnees_saisies(): void
    {
        $admin = Administrateur::factory()->create();
        $demande = Demande::factory()->create([
            'type' => TypeDocument::Convention, 'annee_universitaire' => null,
            'organisme_accueil' => 'Organisme fictif', 'adresse_organisme' => 'Adresse fictive',
            'sujet_stage' => '<script>alert(1)</script>', 'date_debut' => '2026-06-01', 'date_fin' => '2026-08-01',
            'encadrant_organisme' => 'Encadrant fictif', 'contact_organisme' => 'contact@example.test',
        ]);

        $this->actingAs($admin, 'admin')->get(route('admin.demandes.show', $demande))->assertOk()
            ->assertSee('Organisme fictif')->assertSee('Adresse fictive')->assertSee('01/06/2026')->assertSee('01/08/2026')
            ->assertSee('Encadrant fictif')->assertSee('contact@example.test')->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_refus_enregistre_decision_et_notification_destinee_a_l_etudiant(): void
    {
        $admin = Administrateur::factory()->create();
        $demande = Demande::factory()->create();
        $this->freezeTime();

        $this->actingAs($admin, 'admin')->post(route('admin.demandes.refuser', $demande), ['motif_refus' => 'Document indisponible'])
            ->assertRedirect(route('admin.demandes.show', $demande))->assertSessionHas('success');

        $demande->refresh();
        $this->assertSame(StatutDemande::Refusee, $demande->statut);
        $this->assertSame($admin->id, $demande->decideur_id);
        $this->assertSame('Document indisponible', $demande->motif_refus);
        $this->assertSame(now()->toDateTimeString(), $demande->date_decision->toDateTimeString());
        $notification = Notification::firstOrFail();
        $this->assertSame(TypeNotification::Refus, $notification->type);
        $this->assertSame(EtatEnvoi::AEnvoyer, $notification->etat);
        $this->assertSame($demande->etudiant->email, $notification->destinataire);
        $this->get(route('admin.demandes.show', $demande))->assertOk()->assertSee('Document indisponible')->assertSee($admin->login);
    }

    public function test_refus_sans_motif_est_refuse_sans_modification(): void
    {
        $admin = Administrateur::factory()->create();
        $demande = Demande::factory()->create();

        $this->actingAs($admin, 'admin')->from(route('admin.demandes.show', $demande))->post(route('admin.demandes.refuser', $demande), ['motif_refus' => '   '])
            ->assertSessionHasErrors('motif_refus');
        $this->assertSame(StatutDemande::EnAttente, $demande->fresh()->statut);
        $this->assertSame(0, Notification::count());
    }

    public function test_second_refus_ne_modifie_pas_la_decision(): void
    {
        $admin = Administrateur::factory()->create();
        $demande = Demande::factory()->create();

        $this->actingAs($admin, 'admin')->post(route('admin.demandes.refuser', $demande), ['motif_refus' => 'Première décision']);
        $this->from(route('admin.demandes.show', $demande))->post(route('admin.demandes.refuser', $demande), ['motif_refus' => 'Autre décision'])->assertSessionHasErrors('decision');
        $this->assertSame('Première décision', $demande->fresh()->motif_refus);
        $this->assertSame(1, Notification::count());
    }

    public function test_demande_deja_acceptee_ne_peut_pas_etre_refusee(): void
    {
        $admin = Administrateur::factory()->create();
        $demande = Demande::factory()->create(['statut' => StatutDemande::Acceptee, 'decideur_id' => $admin->id, 'date_decision' => '2026-04-01 10:00:00']);

        $this->actingAs($admin, 'admin')->post(route('admin.demandes.refuser', $demande), ['motif_refus' => 'Autre décision'])->assertSessionHasErrors('decision');

        $this->assertSame(StatutDemande::Acceptee, $demande->fresh()->statut);
        $this->assertNull($demande->fresh()->motif_refus);
        $this->assertSame(0, Notification::count());
        $this->get(route('admin.demandes.show', $demande))->assertDontSee('Confirmer le refus');
    }

    public function test_recherche_apogee_zero_ne_ignore_pas_le_filtre(): void
    {
        $admin = Administrateur::factory()->create();
        $etudiant = Etudiant::factory()->create(['apogee' => '0']);
        $resultat = Demande::factory()->for($etudiant, 'etudiant')->create();
        $autre = Demande::factory()->create();

        $this->actingAs($admin, 'admin')->get(route('admin.demandes.index', ['recherche' => '0']))
            ->assertOk()->assertSee($resultat->reference)->assertDontSee($autre->reference);
    }

    public function test_dashboard_lie_les_demandes_recentes_a_leur_detail(): void
    {
        $admin = Administrateur::factory()->create();
        $demande = Demande::factory()->create();

        $this->actingAs($admin, 'admin')->get(route('admin.dashboard'))->assertOk()
            ->assertSee(route('admin.demandes.show', $demande));
    }

    public function test_echec_notification_annule_le_refus(): void
    {
        $admin = Administrateur::factory()->create();
        $demande = Demande::factory()->create();
        DB::statement("CREATE TRIGGER erreur_notification_refus BEFORE INSERT ON notifications BEGIN SELECT RAISE(ABORT, 'erreur'); END");

        $this->actingAs($admin, 'admin')->from(route('admin.demandes.show', $demande))->post(route('admin.demandes.refuser', $demande), ['motif_refus' => 'Motif'])
            ->assertSessionHasErrors('decision');
        $this->assertSame(StatutDemande::EnAttente, $demande->fresh()->statut);
        $this->assertNull($demande->fresh()->date_decision);
        $this->assertSame(0, Notification::count());
    }

    public function test_une_acceptation_ne_peut_pas_etre_soumise_sans_pdf(): void
    {
        $admin = Administrateur::factory()->create();
        $demande = Demande::factory()->create();

        $this->actingAs($admin, 'admin')->from(route('admin.demandes.show', $demande))->post(route('admin.demandes.accepter', $demande), ['version' => 1])->assertSessionHasErrors('document');
        $this->assertSame(StatutDemande::EnAttente, $demande->fresh()->statut);
        $this->assertSame(0, Notification::count());
    }
}
