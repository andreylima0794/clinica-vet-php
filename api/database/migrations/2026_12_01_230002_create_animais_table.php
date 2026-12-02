<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabela de animais. Cada animal pertence a um tutor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('animais', function (Blueprint $table) {
            $table->id();
            // restrictOnDelete: o banco não deixa apagar um tutor que ainda tem animais.
            $table->foreignId('tutor_id')->constrained('tutores')->restrictOnDelete();
            $table->string('nome', 100);
            $table->string('especie', 50);
            $table->string('raca', 50)->nullable();
            $table->date('data_nascimento')->nullable();
            $table->decimal('peso', 5, 2)->nullable();  // até 999,99 kg
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('animais');
    }
};
