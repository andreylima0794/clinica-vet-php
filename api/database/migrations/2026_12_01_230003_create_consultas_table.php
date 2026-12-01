<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabela de consultas: liga um animal a um veterinário (usuário com perfil veterinario).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consultas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('animal_id')->constrained('animais')->restrictOnDelete();
            $table->foreignId('veterinario_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('data_hora');
            $table->enum('status', ['agendada', 'realizada', 'cancelada'])->default('agendada');
            $table->text('observacoes')->nullable();
            $table->timestamps();

            // Acelera a busca de conflito de horário (mesmo veterinário, mesma data/hora).
            $table->index(['veterinario_id', 'data_hora']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consultas');
    }
};
