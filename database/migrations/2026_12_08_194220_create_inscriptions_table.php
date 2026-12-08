<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inscriptions', function (Blueprint $table) {
            $table->id();
            $table->string('apogee', 30);
            $table->foreign('apogee')->references('apogee')->on('etudiants')->restrictOnDelete();
            $table->string('annee_universitaire', 15);
            $table->string('filiere', 100);
            $table->string('niveau', 100);
            $table->string('statut', 20);
            $table->unique(['apogee', 'annee_universitaire', 'filiere'], 'inscriptions_etudiant_annee_filiere_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inscriptions');
    }
};
