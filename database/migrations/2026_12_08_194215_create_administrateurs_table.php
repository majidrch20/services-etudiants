<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('administrateurs', function (Blueprint $table) {
            $table->id();
            $table->string('login', 100)->unique();
            $table->string('mot_de_passe_hash', 255);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('administrateurs');
    }
};
