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
        Schema::create('inscriptions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('equipe_id')
                ->constrained('equipes')
                ->cascadeOnDelete();

            $table->foreignId('jeu_id')
                ->constrained('jeus')
                ->cascadeOnDelete();

            $table->dateTime('date_inscription');

            $table->decimal('montant', 10, 2)->default(0);

            $table->string('reference')->unique();

            $table->string('statut')->default('en_attente');

            $table->boolean('active')->default(true);
            $table->boolean('deleted')->default(false);

            $table->foreignId('inserted_by')
                ->constrained('users');

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users');

            $table->timestamps();

            $table->unique(['equipe_id', 'jeu_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inscriptions');
    }
};
