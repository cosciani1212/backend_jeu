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
        Schema::table('categories', function (Blueprint $table) {
            $table->boolean('is_global')->default(false);

            $table->foreignId('user_id')->nullable()->change();

            $table->foreignId('inserted_by')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('is_global');

            // Les colonnes restent facultatives pour éviter
            // de perdre des données lors du rollback.
        });
    }       
};
