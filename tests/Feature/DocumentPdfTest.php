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
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class DocumentPdfTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:' || config('database.connections.sqlite.url')) {
            throw new \RuntimeException('Les tests exigent exclusivement SQLite en mémoire.');
        }

        Artisan::call('migrate', ['--no-interaction' => true]);
        Storage::fake('documents_prives');
        Storage::fake('public');
        $this->withoutVite();
    }

    #[DataProvider('typesDeDocuments')]
    public function test_genere_un_pdf_prive_avec_les_donnees_exactes(TypeDocument $type, array $contenusAttendus): void
    {
        $admin = Administrateur::factory()->create();
        $demande = $this->demandeAvecDonnees($type);

        $this->actingAs($admin, 'admin')->from(route('admin.demandes.show', $demande))
            ->post(route('admin.demandes.document.generer', $demande), ['version' => 0])->assertSessionHas('success');

        $document = $demande->document()->firstOrFail();
        $contenu = Storage::disk('documents_prives')->get($document->chemin_prive);
        $this->assertStringStartsWith('%PDF-', $contenu);
        $this->assertSame(hash('sha256', $contenu), $document->empreinte_sha256);
        $this->assertSame(1, $document->version);
        $this->assertNull($document->date_verification);
        Storage::disk('public')->assertMissing($document->chemin_prive);

        $outil = 'C:/Program Files/Git/mingw64/bin/pdftotext.exe';
        if (is_file($outil)) {
            $processus = new Process([$outil, '-layout', '-enc', 'UTF-8', Storage::disk('documents_prives')->path($document->chemin_prive), '-']);
            $processus->mustRun();
            $texte = $processus->getOutput();
            $this->assertStringContainsString('DOCUMENT DE DÉMONSTRATION', $texte);
            $this->assertStringContainsString('Élodie', $texte);
            foreach ($contenusAttendus as $contenuAttendu) {
                $this->assertStringContainsString($contenuAttendu, $texte);
            }
            $this->assertStringContainsString($demande->reference, $texte);
        }
    }

    public static function typesDeDocuments(): array
    {
        return [
            'scolarité' => [TypeDocument::Scolarite, ['2026-2027', 'Informatique', 'Licence 1', 'VALIDE']],
            'réussite' => [TypeDocument::Reussite, ['2025-2026', 'Licence Informatique']],
            'relevé' => [TypeDocument::Releve, ['2026-2027', 'S1', 'Algorithmique', '14.00', '20.00']],
            'convention' => [TypeDocument::Convention, ['Organisme fictif', 'Adresse fictive', 'Sujet fictif', '01/07/2026', '01/08/2026', 'Encadrant fictif', 'contact@example.test']],
        ];
    }

    #[DataProvider('typesAcademiques')]
    public function test_absence_de_donnees_academiques_empeche_la_generation(TypeDocument $type): void
    {
        $admin = Administrateur::factory()->create();
        $demande = $this->demandeAvecDonnees($type);
        Inscription::query()->where('apogee', $demande->apogee)->delete();
        Reussite::query()->where('apogee', $demande->apogee)->delete();
        Note::query()->where('apogee', $demande->apogee)->delete();

        $this->actingAs($admin, 'admin')->from(route('admin.demandes.show', $demande))
            ->post(route('admin.demandes.document.generer', $demande), ['version' => 0])->assertSessionHasErrors('document');

        $this->assertNull($demande->document()->first());
        $this->assertSame(StatutDemande::EnAttente, $demande->fresh()->statut);
    }

    public static function typesAcademiques(): array
    {
        return ['scolarité' => [TypeDocument::Scolarite], 'réussite' => [TypeDocument::Reussite], 'relevé' => [TypeDocument::Releve]];
    }

    public function test_telechargement_et_actions_exigent_une_session_administrateur(): void
    {
        $demande = $this->demandeAvecDonnees(TypeDocument::Scolarite);

        $this->get(route('admin.demandes.document.telecharger', $demande))->assertRedirect(route('admin.login'));
        $this->post(route('admin.demandes.document.generer', $demande), ['version' => 0])->assertRedirect(route('admin.login'));
        $this->post(route('admin.demandes.document.verifier', $demande), ['version' => 1])->assertRedirect(route('admin.login'));
        $this->post(route('admin.demandes.accepter', $demande), ['version' => 1])->assertRedirect(route('admin.login'));
    }

    public function test_les_donnees_d_un_autre_etudiant_ne_peuvent_pas_servir_a_generer_le_document(): void
    {
        $admin = Administrateur::factory()->create();
        $demande = $this->demandeAvecDonnees(TypeDocument::Scolarite);
        Inscription::query()->where('apogee', $demande->apogee)->delete();
        Inscription::factory()->create(['annee_universitaire' => '2026-2027']);

        $this->actingAs($admin, 'admin')->from(route('admin.demandes.show', $demande))
            ->post(route('admin.demandes.document.generer', $demande), ['version' => 0])->assertSessionHasErrors('document');
        $this->assertNull($demande->document()->first());
    }

    public function test_inscription_non_valide_ne_permet_pas_la_generation(): void
    {
        $admin = Administrateur::factory()->create();
        $demande = $this->demandeAvecDonnees(TypeDocument::Scolarite);
        Inscription::query()->where('apogee', $demande->apogee)->update(['statut' => 'ANNULEE']);

        $this->actingAs($admin, 'admin')->from(route('admin.demandes.show', $demande))
            ->post(route('admin.demandes.document.generer', $demande), ['version' => 0])->assertSessionHasErrors('document');
        $this->assertNull($demande->document()->first());
    }

    public function test_verification_exige_le_telechargement_de_la_version_courante(): void
    {
        $admin = Administrateur::factory()->create();
        $demande = $this->demandeAvecDonnees(TypeDocument::Scolarite);
        $this->actingAs($admin, 'admin')->post(route('admin.demandes.document.generer', $demande), ['version' => 0]);

        $this->from(route('admin.demandes.show', $demande))->post(route('admin.demandes.document.verifier', $demande), ['version' => 1])->assertSessionHasErrors('document');
        $this->get(route('admin.demandes.document.telecharger', $demande))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->post(route('admin.demandes.document.verifier', $demande), ['version' => 1])->assertSessionHas('success');

        $document = $demande->document()->firstOrFail();
        $this->assertNotNull($document->date_verification);
        $this->assertSame(1, $document->version_verifiee);
        $this->assertSame($document->empreinte_sha256, $document->empreinte_verifiee);
    }

    public function test_regeneration_invalide_verification_et_refuse_les_versions_obsoletes(): void
    {
        $admin = Administrateur::factory()->create();
        $demande = $this->demandeAvecDonnees(TypeDocument::Scolarite);
        $this->actingAs($admin, 'admin')->post(route('admin.demandes.document.generer', $demande), ['version' => 0]);
        $this->get(route('admin.demandes.document.telecharger', $demande));
        $this->post(route('admin.demandes.document.verifier', $demande), ['version' => 1]);
        $ancienChemin = $demande->document()->firstOrFail()->chemin_prive;

        $this->post(route('admin.demandes.document.generer', $demande), ['version' => 1])->assertSessionHas('success');
        $document = $demande->document()->firstOrFail();
        $this->assertSame(2, $document->version);
        $this->assertNull($document->date_verification);
        $this->assertNull($document->version_verifiee);
        Storage::disk('documents_prives')->assertMissing($ancienChemin);
        $this->from(route('admin.demandes.show', $demande))->post(route('admin.demandes.document.verifier', $demande), ['version' => 1])->assertSessionHasErrors('document');
        $this->post(route('admin.demandes.accepter', $demande), ['version' => 1])->assertSessionHasErrors('document');
        $this->post(route('admin.demandes.document.generer', $demande), ['version' => 1])->assertSessionHasErrors('document');
        $this->assertSame(StatutDemande::EnAttente, $demande->fresh()->statut);
    }

    public function test_regeneration_echouee_preserve_le_document_et_sa_verification(): void
    {
        $admin = Administrateur::factory()->create();
        $demande = $this->demandeAvecDonnees(TypeDocument::Scolarite);
        $this->actingAs($admin, 'admin')->post(route('admin.demandes.document.generer', $demande), ['version' => 0]);
        $this->get(route('admin.demandes.document.telecharger', $demande));
        $this->post(route('admin.demandes.document.verifier', $demande), ['version' => 1]);
        $document = $demande->document()->firstOrFail();
        $contenuAvant = Storage::disk('documents_prives')->get($document->chemin_prive);
        Inscription::query()->where('apogee', $demande->apogee)->delete();

        $this->from(route('admin.demandes.show', $demande))->post(route('admin.demandes.document.generer', $demande), ['version' => 1])->assertSessionHasErrors('document');

        $document->refresh();
        $this->assertSame(1, $document->version);
        $this->assertSame(1, $document->version_verifiee);
        $this->assertSame($contenuAvant, Storage::disk('documents_prives')->get($document->chemin_prive));
    }

    public function test_echec_de_mise_a_jour_en_base_preserve_l_ancien_pdf(): void
    {
        $admin = Administrateur::factory()->create();
        $demande = $this->demandeAvecDonnees(TypeDocument::Scolarite);
        $this->preparerDocumentVerifie($admin, $demande);
        $document = $demande->document()->firstOrFail();
        $chemin = $document->chemin_prive;
        $contenu = Storage::disk('documents_prives')->get($chemin);
        DB::statement("CREATE TRIGGER echec_document BEFORE UPDATE ON documents BEGIN SELECT RAISE(ABORT, 'erreur'); END");

        $this->post(route('admin.demandes.document.generer', $demande), ['version' => 1])->assertSessionHasErrors('document');

        $this->assertSame($chemin, $document->fresh()->chemin_prive);
        $this->assertSame(1, $document->fresh()->version_verifiee);
        $this->assertSame($contenu, Storage::disk('documents_prives')->get($chemin));
        $this->assertSame([$chemin], Storage::disk('documents_prives')->allFiles());
    }

    public function test_notes_incoherentes_et_inscriptions_ambigues_sont_refusees(): void
    {
        $admin = Administrateur::factory()->create();
        $releve = $this->demandeAvecDonnees(TypeDocument::Releve);
        DB::table('notes')->where('apogee', $releve->apogee)->update(['note' => 25, 'bareme' => 20]);
        $scolarite = $this->demandeAvecDonnees(TypeDocument::Scolarite);
        Inscription::factory()->for($scolarite->etudiant)->create(['filiere' => 'Autre filière']);

        $this->actingAs($admin, 'admin')->from(route('admin.demandes.show', $releve))
            ->post(route('admin.demandes.document.generer', $releve), ['version' => 0])->assertSessionHasErrors('document');
        $this->post(route('admin.demandes.document.generer', $scolarite), ['version' => 0])->assertSessionHasErrors('document');
        $this->assertNull($releve->document()->first());
        $this->assertNull($scolarite->document()->first());
    }

    public function test_releve_long_conserve_les_modules_sur_plusieurs_pages(): void
    {
        $outil = 'C:/Program Files/Git/mingw64/bin/pdftotext.exe';
        if (! is_file($outil)) {
            $this->markTestSkipped('Extraction PDF indisponible sur cet environnement.');
        }

        $admin = Administrateur::factory()->create();
        $demande = $this->demandeAvecDonnees(TypeDocument::Releve);
        for ($numero = 1; $numero <= 80; $numero++) {
            Note::factory()->for($demande->etudiant)->create(['module' => sprintf('Module fictif %03d', $numero)]);
        }

        $this->actingAs($admin, 'admin')->post(route('admin.demandes.document.generer', $demande), ['version' => 0])->assertSessionHas('success');
        $document = $demande->document()->firstOrFail();
        $processus = new Process([$outil, '-layout', '-enc', 'UTF-8', Storage::disk('documents_prives')->path($document->chemin_prive), '-']);
        $processus->mustRun();

        $this->assertStringContainsString('Module fictif 001', $processus->getOutput());
        $this->assertStringContainsString('Module fictif 080', $processus->getOutput());
        $this->assertGreaterThan(1, substr_count($processus->getOutput(), "\f"));
    }

    public function test_acceptation_exige_un_document_genere_et_verifie(): void
    {
        $admin = Administrateur::factory()->create();
        $demande = $this->demandeAvecDonnees(TypeDocument::Scolarite);
        $this->actingAs($admin, 'admin');

        $this->from(route('admin.demandes.show', $demande))->post(route('admin.demandes.accepter', $demande), ['version' => 1])->assertSessionHasErrors('document');
        $this->post(route('admin.demandes.document.generer', $demande), ['version' => 0]);
        $this->post(route('admin.demandes.accepter', $demande), ['version' => 1])->assertSessionHasErrors('document');
        $this->assertSame(StatutDemande::EnAttente, $demande->fresh()->statut);
        $this->assertSame(0, Notification::count());
    }

    public function test_acceptation_enregistre_decision_et_notification_une_seule_fois(): void
    {
        $admin = Administrateur::factory()->create();
        $demande = $this->demandeAvecDonnees(TypeDocument::Scolarite);
        $this->preparerDocumentVerifie($admin, $demande);

        $this->post(route('admin.demandes.accepter', $demande), ['version' => 1])->assertSessionHas('success');
        $this->assertSame(StatutDemande::Acceptee, $demande->fresh()->statut);
        $this->assertSame($admin->id, $demande->fresh()->decideur_id);
        $notification = Notification::firstOrFail();
        $this->assertSame(TypeNotification::Acceptation, $notification->type);
        $this->assertSame(EtatEnvoi::AEnvoyer, $notification->etat);
        $this->assertSame($demande->etudiant->email, $notification->destinataire);
        $this->post(route('admin.demandes.accepter', $demande), ['version' => 1])->assertSessionHasErrors('document');
        $this->post(route('admin.demandes.document.generer', $demande), ['version' => 1])->assertSessionHasErrors('document');
        $this->post(route('admin.demandes.refuser', $demande), ['motif_refus' => 'Refus tardif'])->assertSessionHasErrors('decision');
        $this->assertSame(1, Notification::count());
    }

    public function test_fichier_manquant_ou_altere_bloque_l_acceptation(): void
    {
        $admin = Administrateur::factory()->create();
        $demande = $this->demandeAvecDonnees(TypeDocument::Scolarite);
        $this->preparerDocumentVerifie($admin, $demande);
        $document = $demande->document()->firstOrFail();
        Storage::disk('documents_prives')->put($document->chemin_prive, '%PDF-1.4 contenu modifié %%EOF');

        $this->post(route('admin.demandes.accepter', $demande), ['version' => 1])->assertSessionHasErrors('document');
        Storage::disk('documents_prives')->delete($document->chemin_prive);
        $this->post(route('admin.demandes.accepter', $demande), ['version' => 1])->assertSessionHasErrors('document');
        $this->assertSame(StatutDemande::EnAttente, $demande->fresh()->statut);
        $this->assertSame(0, Notification::count());
    }

    public function test_une_decision_de_refus_empeche_generation_verification_et_acceptation(): void
    {
        $admin = Administrateur::factory()->create();
        $demande = $this->demandeAvecDonnees(TypeDocument::Scolarite);
        $this->preparerDocumentVerifie($admin, $demande);
        $chemin = $demande->document()->firstOrFail()->chemin_prive;
        $this->post(route('admin.demandes.refuser', $demande), ['motif_refus' => 'Motif fictif'])->assertSessionHas('success');

        $this->post(route('admin.demandes.document.generer', $demande), ['version' => 1])->assertSessionHasErrors('document');
        $this->post(route('admin.demandes.document.verifier', $demande), ['version' => 1])->assertSessionHasErrors('document');
        $this->post(route('admin.demandes.accepter', $demande), ['version' => 1])->assertSessionHasErrors('document');
        $this->assertSame(StatutDemande::Refusee, $demande->fresh()->statut);
        $this->assertSame($chemin, $demande->document()->firstOrFail()->chemin_prive);
        $this->assertSame(1, Notification::count());
    }

    public function test_echec_notification_annule_l_acceptation(): void
    {
        $admin = Administrateur::factory()->create();
        $demande = $this->demandeAvecDonnees(TypeDocument::Scolarite);
        $this->preparerDocumentVerifie($admin, $demande);
        DB::statement("CREATE TRIGGER erreur_notification_acceptation BEFORE INSERT ON notifications BEGIN SELECT RAISE(ABORT, 'erreur'); END");

        $this->post(route('admin.demandes.accepter', $demande), ['version' => 1])->assertSessionHasErrors('document');
        $this->assertSame(StatutDemande::EnAttente, $demande->fresh()->statut);
        $this->assertNull($demande->fresh()->date_decision);
        $this->assertSame(0, Notification::count());
    }

    private function preparerDocumentVerifie(Administrateur $admin, Demande $demande): void
    {
        $this->actingAs($admin, 'admin')->from(route('admin.demandes.show', $demande));
        $this->post(route('admin.demandes.document.generer', $demande), ['version' => 0])->assertSessionHas('success');
        $this->get(route('admin.demandes.document.telecharger', $demande))->assertOk();
        $this->post(route('admin.demandes.document.verifier', $demande), ['version' => 1])->assertSessionHas('success');
    }

    private function demandeAvecDonnees(TypeDocument $type): Demande
    {
        $etudiant = Etudiant::factory()->create(['prenom' => 'Élodie', 'nom' => 'Fictif']);
        $champs = match ($type) {
            TypeDocument::Scolarite => ['annee_universitaire' => '2026-2027'],
            TypeDocument::Reussite => ['annee_universitaire' => null, 'annee_reussite' => '2025-2026', 'diplome_formation' => 'Licence Informatique'],
            TypeDocument::Releve => ['annee_universitaire' => '2026-2027', 'periode_semestre' => 'S1'],
            TypeDocument::Convention => ['annee_universitaire' => null, 'organisme_accueil' => 'Organisme fictif', 'adresse_organisme' => 'Adresse fictive', 'sujet_stage' => 'Sujet fictif', 'date_debut' => '2026-07-01', 'date_fin' => '2026-08-01', 'encadrant_organisme' => 'Encadrant fictif', 'contact_organisme' => 'contact@example.test'],
        };
        Inscription::factory()->for($etudiant)->create();
        Reussite::factory()->for($etudiant)->create();
        Note::factory()->for($etudiant)->create();

        return Demande::factory()->for($etudiant, 'etudiant')->create($champs + ['type' => $type, 'reference' => (string) Str::uuid()]);
    }
}
