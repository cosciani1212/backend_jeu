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
        Schema::create('equipe_groupe', function (Blueprint $table) {
            $table->id();

            $table->foreignId('equipe_id')
                ->constrained('equipes')
                ->cascadeOnDelete();

            $table->foreignId('groupe_id')
                ->constrained('groupes')
                ->cascadeOnDelete();

            $table->boolean('active')->default(true);
            $table->boolean('deleted')->default(false);

            $table->foreignId('inserted_by')
                ->constrained('users');

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users');

            $table->timestamps();

            $table->unique(['equipe_id', 'groupe_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipe_groupe');
    }
};
