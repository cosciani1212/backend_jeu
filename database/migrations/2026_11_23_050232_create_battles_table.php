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
        Schema::create('battles', function (Blueprint $table) {
            $table->id();

            $table->foreignId('jeu_id')
                ->constrained('jeus')
                ->cascadeOnDelete();

            $table->foreignId('etape_id')
                ->nullable()
                ->constrained('etapes')
                ->nullOnDelete();

            $table->string('type');

            $table->foreignId('joueur_1_id')
                ->nullable()
                ->constrained('joueurs')
                ->nullOnDelete();

            $table->foreignId('joueur_2_id')
                ->nullable()
                ->constrained('joueurs')
                ->nullOnDelete();

            $table->foreignId('equipe_1_id')
                ->nullable()
                ->constrained('equipes')
                ->nullOnDelete();

            $table->foreignId('equipe_2_id')
                ->nullable()
                ->constrained('equipes')
                ->nullOnDelete();

            $table->dateTime('date_battle')->nullable();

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

    public function down(): void
    {
        Schema::dropIfExists('battles');
    }
};
