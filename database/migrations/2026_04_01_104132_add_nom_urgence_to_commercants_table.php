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
        Schema::table('commercants', function (Blueprint $table) {
            $table->string('nom_urgence', 200)->nullable();
            $table->string('filiation', 150)->nullable();
            $table->string('telephone2', 20)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('commercants', function (Blueprint $table) {
            $table->dropColumn(['nom_urgence', 'filiation', 'telephone2']);
        });
    }
};
