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
        Schema::create('joueurs', function (Blueprint $table) {
            $table->id();

            // Équipe à laquelle appartient le joueur
            $table->foreignId('equipe_id')
                ->constrained('equipes')
                ->cascadeOnDelete();

            // Informations personnelles
            $table->string('nom');
            $table->string('prenom');
            $table->date('date_naissance')->nullable();
            $table->string('sexe')->nullable();
            $table->string('photo')->nullable();
            $table->string('telephone')->nullable();

            // Date d'inscription du joueur
            $table->date('date_inscription')->useCurrent();

            // Gestion du joueur
            $table->boolean('active')->default(true);
            $table->boolean('deleted')->default(false);

            // Traçabilité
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
        Schema::dropIfExists('joueurs');
    }
};
