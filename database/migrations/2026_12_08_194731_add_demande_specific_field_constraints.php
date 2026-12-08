<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::statement("ALTER TABLE demandes ADD CONSTRAINT demandes_champs_non_applicables_check CHECK (
            (type IN ('SCOLARITE', 'RELEVE') OR annee_universitaire IS NULL)
            AND (type = 'REUSSITE' OR (annee_reussite IS NULL AND diplome_formation IS NULL))
            AND (type = 'RELEVE' OR periode_semestre IS NULL)
            AND (type = 'CONVENTION' OR (organisme_accueil IS NULL AND adresse_organisme IS NULL AND sujet_stage IS NULL AND date_debut IS NULL AND date_fin IS NULL AND encadrant_organisme IS NULL AND contact_organisme IS NULL))
        )");

        DB::statement('ALTER TABLE demandes ADD CONSTRAINT demandes_champs_non_vides_check CHECK (
            (annee_universitaire IS NULL OR CHAR_LENGTH(TRIM(annee_universitaire)) > 0)
            AND (annee_reussite IS NULL OR CHAR_LENGTH(TRIM(annee_reussite)) > 0)
            AND (diplome_formation IS NULL OR CHAR_LENGTH(TRIM(diplome_formation)) > 0)
            AND (periode_semestre IS NULL OR CHAR_LENGTH(TRIM(periode_semestre)) > 0)
            AND (organisme_accueil IS NULL OR CHAR_LENGTH(TRIM(organisme_accueil)) > 0)
            AND (adresse_organisme IS NULL OR CHAR_LENGTH(TRIM(adresse_organisme)) > 0)
            AND (sujet_stage IS NULL OR CHAR_LENGTH(TRIM(sujet_stage)) > 0)
            AND (encadrant_organisme IS NULL OR CHAR_LENGTH(TRIM(encadrant_organisme)) > 0)
            AND (contact_organisme IS NULL OR CHAR_LENGTH(TRIM(contact_organisme)) > 0)
        )');
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE demandes DROP CONSTRAINT demandes_champs_non_applicables_check');
            DB::statement('ALTER TABLE demandes DROP CONSTRAINT demandes_champs_non_vides_check');
        }
    }
};
