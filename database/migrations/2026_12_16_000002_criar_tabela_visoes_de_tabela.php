<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Visões salvas das tabelas de dados (colunas, ordem, larguras, fixação, filtros, busca e ordenação),
 * por usuário e por tabela. Só acrescenta uma tabela nova: nenhum dado existente é alterado.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visoes_de_tabela', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $tabela->string('tabela', 50);
            $tabela->string('nome', 80);
            $tabela->json('estado');
            $tabela->boolean('padrao')->default(false);
            $tabela->timestamp('criado_em')->nullable();
            $tabela->timestamp('atualizado_em')->nullable();

            $tabela->unique(['usuario_id', 'tabela', 'nome']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visoes_de_tabela');
    }
};
