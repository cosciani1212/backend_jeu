<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
{
    Schema::table('criteres', function (Blueprint $table) {
        $table->foreignId('etape_id')->after('id')->constrained('etapes')->cascadeOnDelete();
        $table->dropForeign(['jeu_id']);
        $table->dropColumn('jeu_id');
    });
}
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
