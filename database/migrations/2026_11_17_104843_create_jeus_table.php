
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jeus', function (Blueprint $table) {
            $table->id();

            // Utilisateur propriétaire du jeu
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // Événement auquel appartient le jeu
            $table->foreignId('evenement_id')
                ->constrained('evenements')
                ->cascadeOnDelete();

            // Catégorie du jeu
            $table->foreignId('categorie_id')
                ->constrained('categories')
                ->cascadeOnDelete();

            // Informations générales
            $table->string('nom');
            $table->text('description')->nullable();
            $table->string('image')->nullable();

            // Participants
            $table->integer('nombre_joueurs')->nullable();
            $table->integer('nombre_equipes')->nullable();

            // Inscription et paiement
            $table->boolean('est_payant')->default(false);
            $table->decimal('montant_inscription', 10, 2)->nullable();

            // Barème global du jeu
            $table->decimal('bareme', 8, 2)->default(100);

            // Organisation de la compétition
            $table->string('mode_competition')->nullable();

            $table->date('date_demarrage')->nullable();
            $table->date('date_limite_inscription')->nullable();

            $table->string('statut')->default('en_attente');

            // Gestion
            $table->boolean('active')->default(true);
            $table->boolean('deleted')->default(false);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jeus');
    }
};
