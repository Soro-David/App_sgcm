<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Add nom_urgence column to agents, financiers and finance tables.
     */
    public function up(): void
    {
        // agents table (agents de recensement / recouvrement)
        if (Schema::hasTable('agents') && !Schema::hasColumn('agents', 'nom_urgence')) {
            Schema::table('agents', function (Blueprint $table) {
                $table->string('nom_urgence', 200)->nullable()->after('filiation');
            });
        }

        // financiers table
        if (Schema::hasTable('financiers') && !Schema::hasColumn('financiers', 'nom_urgence')) {
            Schema::table('financiers', function (Blueprint $table) {
                $table->string('nom_urgence', 200)->nullable()->after('filiation');
            });
        }

        // finance table (agents de la régie)
        if (Schema::hasTable('finances') && !Schema::hasColumn('finances', 'nom_urgence')) {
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
        foreach (['agents', 'financiers', 'finances'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'nom_urgence')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('nom_urgence');
                });
            }
        }
    }
};
