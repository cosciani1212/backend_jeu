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
        Schema::create('paiements', function (Blueprint $table) {
        $table->id();

        $table->foreignId('inscription_id')
            ->constrained('inscriptions')
            ->cascadeOnDelete();

        $table->decimal('montant', 10, 2);

        $table->string('reference')->unique();

        $table->string('mode_paiement')->nullable();

        $table->string('transaction_reference')->nullable();

        $table->string('statut')->default('en_attente');

        $table->dateTime('date_paiement')->nullable();

        $table->boolean('active')->default(true);
        $table->boolean('deleted')->default(false);

        $table->foreignId('inserted_by')->constrained('users');
        $table->foreignId('updated_by')->nullable()->constrained('users');

        $table->timestamps();
        });
    }
};
