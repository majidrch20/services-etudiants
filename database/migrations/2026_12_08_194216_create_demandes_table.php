<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demandes', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 64)->unique();
            $table->string('apogee', 30);
            $table->foreign('apogee')->references('apogee')->on('etudiants')->restrictOnDelete();
            $table->foreignId('decideur_id')->nullable()->constrained('administrateurs')->restrictOnDelete();
            $table->string('cle_soumission', 64);
            $table->unique(['apogee', 'cle_soumission']);
            $table->string('type', 20);
            $table->string('statut', 20)->default('EN_ATTENTE');
            $table->timestamp('date_depot');
            $table->timestamp('date_decision')->nullable();
            $table->text('motif_refus')->nullable();
            $table->string('annee_universitaire', 15)->nullable();
            $table->string('annee_reussite', 15)->nullable();
            $table->string('diplome_formation', 150)->nullable();
            $table->string('periode_semestre', 50)->nullable();
            $table->string('organisme_accueil', 150)->nullable();
            $table->text('adresse_organisme')->nullable();
            $table->text('sujet_stage')->nullable();
            $table->date('date_debut')->nullable();
            $table->date('date_fin')->nullable();
            $table->string('encadrant_organisme', 150)->nullable();
            $table->string('contact_organisme', 254)->nullable();
            $table->index(['type', 'statut', 'date_depot']);
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE demandes ADD CONSTRAINT demandes_type_check CHECK (type IN ('SCOLARITE','REUSSITE','RELEVE','CONVENTION')), ADD CONSTRAINT demandes_etat_check CHECK ((statut = 'EN_ATTENTE' AND decideur_id IS NULL AND date_decision IS NULL AND motif_refus IS NULL) OR (statut = 'ACCEPTEE' AND decideur_id IS NOT NULL AND date_decision IS NOT NULL AND motif_refus IS NULL) OR (statut = 'REFUSEE' AND decideur_id IS NOT NULL AND date_decision IS NOT NULL AND motif_refus IS NOT NULL AND CHAR_LENGTH(TRIM(motif_refus)) > 0)), ADD CONSTRAINT demandes_dates_stage_check CHECK (date_debut IS NULL OR date_fin IS NULL OR date_fin >= date_debut), ADD CONSTRAINT demandes_champs_check CHECK ((type = 'SCOLARITE' AND annee_universitaire IS NOT NULL) OR (type = 'REUSSITE' AND annee_reussite IS NOT NULL AND diplome_formation IS NOT NULL) OR (type = 'RELEVE' AND annee_universitaire IS NOT NULL AND periode_semestre IS NOT NULL) OR (type = 'CONVENTION' AND organisme_accueil IS NOT NULL AND adresse_organisme IS NOT NULL AND sujet_stage IS NOT NULL AND date_debut IS NOT NULL AND date_fin IS NOT NULL AND encadrant_organisme IS NOT NULL AND contact_organisme IS NOT NULL))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('demandes');
    }
};
