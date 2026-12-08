<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('demande_id')->nullable()->constrained('demandes')->restrictOnDelete();
            $table->foreignId('reclamation_id')->nullable()->constrained('reclamations')->restrictOnDelete();
            $table->string('type', 20);
            $table->string('destinataire', 254);
            $table->string('etat', 20)->default('A_ENVOYER')->index();
            $table->integer('tentatives')->default(0);
            $table->timestamp('date_creation');
            $table->timestamp('date_dernier_envoi')->nullable();
            $table->text('derniere_erreur')->nullable();
            $table->unique(['demande_id', 'type']);
            $table->unique(['reclamation_id', 'type']);
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE notifications ADD CONSTRAINT notifications_objet_check CHECK ((demande_id IS NOT NULL AND reclamation_id IS NULL AND type IN ('DEPOT','ACCEPTATION','REFUS')) OR (demande_id IS NULL AND reclamation_id IS NOT NULL AND type IN ('RECEPTION','REPONSE'))), ADD CONSTRAINT notifications_etat_check CHECK (etat IN ('A_ENVOYER','EN_COURS','ENVOYEE','ECHEC') AND tentatives >= 0)");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
