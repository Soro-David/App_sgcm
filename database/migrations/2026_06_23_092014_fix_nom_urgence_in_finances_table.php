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
        if (!Schema::hasColumn('finances', 'nom_urgence')) {
            Schema::table('finances', function (Blueprint $table) {
                $table->string('nom_urgence', 200)->nullable()->after('filiation');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('finances', 'nom_urgence')) {
            Schema::table('finances', function (Blueprint $table) {
                $table->dropColumn('nom_urgence');
            });
        }
    }
};
