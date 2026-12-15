<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('imagens_demanda', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->foreignId('demanda_id')->constrained('demandas')->cascadeOnDelete();
            // Quem enviou; se o usuário deixar de existir, a imagem permanece na demanda.
            $tabela->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            // Caminho no disco privado (storage/app/private); nunca exposto diretamente.
            $tabela->string('caminho')->unique();
            $tabela->string('nome_original');
            $tabela->string('tipo_mime', 50);
            $tabela->unsignedInteger('tamanho_em_bytes');
            $tabela->timestamp('criado_em')->nullable();

            $tabela->index(['demanda_id', 'criado_em']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('imagens_demanda');
    }
};
