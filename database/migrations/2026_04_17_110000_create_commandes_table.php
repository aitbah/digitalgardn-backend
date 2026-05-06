<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('commandes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('freelance_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->decimal('montant', 15, 2);
            $table->decimal('commission', 15, 2)->default(0);
            $table->decimal('montant_net', 15, 2)->default(0);
            $table->enum('statut', ['en_attente', 'en_cours', 'livree', 'en_revision', 'terminee', 'annulee'])->default('en_attente');
            $table->text('instructions')->nullable();
            $table->unsignedInteger('revisions_utilisees')->default(0);

            $table->dateTime('date_livraison')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('commandes');
    }
};
