<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empresas', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->string('nome', 150)->unique();
            $tabela->boolean('ativo')->default(true)->index();
            $tabela->timestamp('criado_em')->nullable();
            $tabela->timestamp('atualizado_em')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empresas');
    }
};
