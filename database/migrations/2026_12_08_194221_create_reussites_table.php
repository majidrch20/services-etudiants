<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reussites', function (Blueprint $table) {
            $table->id();
            $table->string('apogee', 30);
            $table->foreign('apogee')->references('apogee')->on('etudiants')->restrictOnDelete();
            $table->string('annee_reussite', 15);
            $table->string('diplome_formation', 150);
            $table->unique(['apogee', 'annee_reussite', 'diplome_formation'], 'reussites_etudiant_annee_diplome_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reussites');
    }
};
