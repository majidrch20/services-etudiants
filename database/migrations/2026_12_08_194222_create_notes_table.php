<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notes', function (Blueprint $table) {
            $table->id();
            $table->string('apogee', 30);
            $table->foreign('apogee')->references('apogee')->on('etudiants')->restrictOnDelete();
            $table->string('annee_universitaire', 15);
            $table->string('semestre', 50);
            $table->string('module', 150);
            $table->decimal('note', 6, 2);
            $table->decimal('bareme', 6, 2);
            $table->unique(['apogee', 'annee_universitaire', 'semestre', 'module'], 'notes_etudiant_annee_semestre_module_unique');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE notes ADD CONSTRAINT notes_valeur_check CHECK (bareme > 0 AND note >= 0 AND note <= bareme)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notes');
    }
};
