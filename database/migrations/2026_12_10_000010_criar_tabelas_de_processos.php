<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Processos (com etapas sequenciais), seus vínculos e os fluxogramas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('processos', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->string('nome', 200);
            $tabela->text('descricao')->nullable();
            $tabela->text('objetivo')->nullable();
            $tabela->foreignId('empresa_id')->nullable()->constrained('empresas')->restrictOnDelete();
            $tabela->string('departamento', 100)->nullable();
            $tabela->foreignId('responsavel_id')->constrained('usuarios')->restrictOnDelete();
            $tabela->text('prerequisitos')->nullable();
            $tabela->text('regras_de_execucao')->nullable();
            $tabela->text('condicoes')->nullable();
            $tabela->text('resultado_esperado')->nullable();
            $tabela->string('status', 30);
            $tabela->timestamp('criado_em')->nullable();
            $tabela->timestamp('atualizado_em')->nullable();

            $tabela->index(['status', 'nome']);
            $tabela->index('empresa_id');
        });

        Schema::create('etapas_processos', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->foreignId('processo_id')->constrained('processos')->cascadeOnDelete();
            $tabela->unsignedSmallInteger('ordem');
            $tabela->string('titulo', 200);
            $tabela->text('descricao')->nullable();
            $tabela->foreignId('responsavel_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $tabela->unsignedSmallInteger('prazo_em_dias')->nullable();
            $tabela->text('observacoes')->nullable();
            $tabela->timestamp('criado_em')->nullable();
            $tabela->timestamp('atualizado_em')->nullable();

            $tabela->index(['processo_id', 'ordem']);
        });

        Schema::create('processos_participantes', function (Blueprint $tabela) {
            $tabela->foreignId('processo_id')->constrained('processos')->cascadeOnDelete();
            $tabela->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();

            $tabela->primary(['processo_id', 'usuario_id']);
            $tabela->index('usuario_id');
        });

        Schema::create('processos_documentos', function (Blueprint $tabela) {
            $tabela->foreignId('processo_id')->constrained('processos')->cascadeOnDelete();
            $tabela->foreignId('documento_id')->constrained('documentos')->cascadeOnDelete();

            $tabela->primary(['processo_id', 'documento_id']);
            $tabela->index('documento_id');
        });

        Schema::create('etapas_documentos', function (Blueprint $tabela) {
            $tabela->foreignId('etapa_id')->constrained('etapas_processos')->cascadeOnDelete();
            $tabela->foreignId('documento_id')->constrained('documentos')->cascadeOnDelete();

            $tabela->primary(['etapa_id', 'documento_id']);
            $tabela->index('documento_id');
        });

        Schema::create('demandas_processos', function (Blueprint $tabela) {
            $tabela->foreignId('demanda_id')->constrained('demandas')->cascadeOnDelete();
            $tabela->foreignId('processo_id')->constrained('processos')->cascadeOnDelete();
            $tabela->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $tabela->timestamp('criado_em')->useCurrent();

            $tabela->primary(['demanda_id', 'processo_id']);
            $tabela->index('processo_id');
        });

        Schema::create('fluxogramas', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->string('nome', 200);
            $tabela->string('descricao', 500)->nullable();
            // Desenho exportado pelo editor visual (nós, posições e conexões).
            $tabela->json('dados')->nullable();
            $tabela->foreignId('processo_id')->nullable()->constrained('processos')->nullOnDelete();
            $tabela->foreignId('documento_id')->nullable()->constrained('documentos')->nullOnDelete();
            $tabela->foreignId('usuario_id')->constrained('usuarios')->restrictOnDelete();
            $tabela->timestamp('criado_em')->nullable();
            $tabela->timestamp('atualizado_em')->nullable();

            $tabela->index('processo_id');
            $tabela->index('documento_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fluxogramas');
        Schema::dropIfExists('demandas_processos');
        Schema::dropIfExists('etapas_documentos');
        Schema::dropIfExists('processos_documentos');
        Schema::dropIfExists('processos_participantes');
        Schema::dropIfExists('etapas_processos');
        Schema::dropIfExists('processos');
    }
};
