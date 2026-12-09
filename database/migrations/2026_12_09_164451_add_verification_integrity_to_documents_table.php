<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->string('empreinte_sha256', 64)->nullable();
            $table->string('empreinte_verifiee', 64)->nullable();
            $table->unsignedInteger('version_verifiee')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn(['empreinte_sha256', 'empreinte_verifiee', 'version_verifiee']);
        });
    }
};
