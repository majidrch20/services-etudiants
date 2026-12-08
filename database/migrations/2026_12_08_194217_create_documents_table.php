<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('demande_id')->unique()->constrained('demandes')->restrictOnDelete();
            $table->string('chemin_prive', 500);
            $table->integer('version');
            $table->timestamp('date_generation');
            $table->timestamp('date_verification')->nullable();
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE documents ADD CONSTRAINT documents_version_check CHECK (version > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
