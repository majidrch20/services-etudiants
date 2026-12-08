<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('etudiants', function (Blueprint $table) {
            $table->string('apogee', 30)->primary();
            $table->string('cin', 30)->unique();
            $table->string('email', 254)->unique();
            $table->string('nom', 100);
            $table->string('prenom', 100);
            $table->string('filiere', 100)->nullable();
            $table->string('niveau', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('etudiants');
    }
};
