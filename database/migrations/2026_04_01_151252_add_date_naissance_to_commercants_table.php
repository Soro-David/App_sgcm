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
            $table->date('date_naissance')->nullable()->after('numero_piece');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('commercants', function (Blueprint $table) {
            $table->dropColumn('date_naissance');
        });
    }
};
