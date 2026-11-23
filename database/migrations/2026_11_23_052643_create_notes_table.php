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
        Schema::create('notes', function (Blueprint $table) {
            $table->id();

            // Jury qui attribue la note
            $table->foreignId('jury_id')
                ->constrained('juries')
                ->cascadeOnDelete();

            // Critère évalué
            $table->foreignId('critere_id')
                ->constrained('criteres')
                ->cascadeOnDelete();

            // Contexte de l'évaluation
            $table->foreignId('battle_id')
                ->nullable()
                ->constrained('battles')
                ->nullOnDelete();

            $table->foreignId('etape_id')
                ->nullable()
                ->constrained('etapes')
                ->nullOnDelete();

            $table->foreignId('groupe_id')
                ->nullable()
                ->constrained('groupes')
                ->nullOnDelete();

            // Personne ou équipe évaluée
            $table->foreignId('joueur_id')
                ->nullable()
                ->constrained('joueurs')
                ->nullOnDelete();

            $table->foreignId('equipe_id')
                ->nullable()
                ->constrained('equipes')
                ->nullOnDelete();

            // Note attribuée sur 10
            $table->decimal('note', 8, 2);

            // Commentaire facultatif
            $table->text('commentaire')->nullable();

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
        Schema::dropIfExists('notes');
    }
};
