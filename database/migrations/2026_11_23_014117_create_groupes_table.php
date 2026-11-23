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
        Schema::create('groupes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('etape_id')
                ->constrained('etapes')
                ->cascadeOnDelete();

            $table->string('nom');
            $table->text('description')->nullable();

            $table->boolean('active')->default(true);
            $table->boolean('deleted')->default(false);

            $table->foreignId('inserted_by')
                ->constrained('users');

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users');

            $table->timestamps();

            $table->unique(['etape_id', 'nom']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('groupes');
    }
};
