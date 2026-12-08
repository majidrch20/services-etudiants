<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reclamations', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 64)->unique();
            $table->foreignId('demande_id')->constrained('demandes')->restrictOnDelete();
            $table->foreignId('repondant_id')->nullable()->constrained('administrateurs')->restrictOnDelete();
            $table->string('motif', 20);
            $table->text('message');
            $table->string('etat', 20)->default('A_TRAITER');
            $table->timestamp('date_depot');
            $table->text('reponse')->nullable();
            $table->timestamp('date_reponse')->nullable();
            $table->string('motif_ouvert', 20)->virtualAs("case when etat = 'A_TRAITER' then motif else null end");
            $table->unique(['demande_id', 'motif_ouvert']);
            $table->index(['etat', 'date_depot']);
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE reclamations ADD CONSTRAINT reclamations_motif_check CHECK (motif IN ('RETARD','REFUS')), ADD CONSTRAINT reclamations_message_check CHECK (CHAR_LENGTH(TRIM(message)) > 0), ADD CONSTRAINT reclamations_etat_check CHECK ((etat = 'A_TRAITER' AND repondant_id IS NULL AND date_reponse IS NULL AND reponse IS NULL) OR (etat = 'REPONDUE' AND repondant_id IS NOT NULL AND date_reponse IS NOT NULL AND reponse IS NOT NULL AND CHAR_LENGTH(TRIM(reponse)) > 0))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reclamations');
    }
};
