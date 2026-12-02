<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabela de tutores (donos dos animais).
 * Mesma estrutura do T2, sem a coluna antiga "endereco", que era só compatibilidade.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tutores', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 150);
            $table->char('cpf', 11)->unique();      // gravado só com números
            $table->string('telefone', 20)->nullable();
            $table->char('cep', 9);                 // formato 00000-000
            $table->string('logradouro', 150);
            $table->string('numero', 20);
            $table->string('complemento', 100)->nullable();
            $table->string('bairro', 100);
            $table->string('cidade', 100);
            $table->char('estado', 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tutores');
    }
};
