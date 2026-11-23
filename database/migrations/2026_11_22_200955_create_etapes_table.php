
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
        Schema::create('etapes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('jeu_id')
                ->constrained('jeus')
                ->cascadeOnDelete();

            $table->string('nom');
            $table->text('description')->nullable();

            $table->integer('numero_ordre');
            $table->string('type_etape')->nullable();

            $table->dateTime('date_debut')->nullable();
            $table->dateTime('date_fin')->nullable();

            $table->string('statut')->default('en_attente');

            $table->boolean('active')->default(true);
            $table->boolean('deleted')->default(false);

            $table->foreignId('inserted_by')
                ->constrained('users');

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('etapes');
    }
};
