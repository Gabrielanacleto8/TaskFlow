<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historico_movimentacoes', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->foreignId('demanda_id')->constrained('demandas')->cascadeOnDelete();
            // Nulo apenas no registro de criação da demanda.
            $tabela->string('status_anterior', 20)->nullable();
            $tabela->string('status_novo', 20);
            $tabela->foreignId('usuario_id')->constrained('usuarios')->restrictOnDelete();
            $tabela->timestamp('movimentado_em')->useCurrent();

            $tabela->index(['demanda_id', 'movimentado_em']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historico_movimentacoes');
    }
};
