<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Central de Documentação: documentos, versões, anexos, tags, compartilhamento,
 * favoritos, vínculo com demandas, histórico (aprovações e revisões) e modelos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categorias_documentos', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->string('nome', 100)->unique();
            $tabela->string('descricao', 255)->nullable();
            $tabela->boolean('ativo')->default(true)->index();
            $tabela->timestamp('criado_em')->nullable();
            $tabela->timestamp('atualizado_em')->nullable();
        });

        Schema::create('documentos', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->string('titulo', 200);
            $tabela->string('resumo', 500)->nullable();
            // Conteúdo em edição: JSON do editor (estrutura), HTML higienizado (exibição) e texto (pesquisa).
            $tabela->json('conteudo')->nullable();
            $tabela->longText('conteudo_html')->nullable();
            $tabela->longText('conteudo_texto')->nullable();
            // Incrementada a cada salvamento: impede que um rascunho antigo sobrescreva um mais novo.
            $tabela->unsignedInteger('revisao_do_rascunho')->default(0);
            $tabela->string('tipo', 40);
            $tabela->foreignId('categoria_id')->nullable()->constrained('categorias_documentos')->restrictOnDelete();
            $tabela->foreignId('empresa_id')->nullable()->constrained('empresas')->restrictOnDelete();
            $tabela->foreignId('autor_id')->constrained('usuarios')->restrictOnDelete();
            $tabela->foreignId('responsavel_id')->nullable()->constrained('usuarios')->restrictOnDelete();
            $tabela->string('status', 30);
            $tabela->string('status_antes_do_arquivamento', 30)->nullable();
            $tabela->string('visibilidade', 20);
            // Organização da documentação técnica.
            $tabela->string('sistema', 100)->nullable();
            $tabela->string('projeto', 100)->nullable();
            $tabela->string('modulo', 100)->nullable();
            // Revisão periódica.
            $tabela->unsignedSmallInteger('frequencia_revisao_em_dias')->nullable();
            $tabela->date('ultima_revisao_em')->nullable();
            $tabela->date('proxima_revisao_em')->nullable();
            $tabela->unsignedBigInteger('versao_publicada_id')->nullable();
            $tabela->timestamp('publicado_em')->nullable();
            $tabela->timestamp('arquivado_em')->nullable();
            $tabela->timestamp('criado_em')->nullable();
            $tabela->timestamp('atualizado_em')->nullable();

            $tabela->index(['status', 'atualizado_em']);
            $tabela->index(['tipo', 'status']);
            $tabela->index(['visibilidade', 'empresa_id']);
            $tabela->index('proxima_revisao_em');
            $tabela->index(['sistema', 'projeto', 'modulo']);
        });

        Schema::create('versoes_documentos', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->foreignId('documento_id')->constrained('documentos')->cascadeOnDelete();
            $tabela->unsignedInteger('numero');
            $tabela->string('titulo', 200);
            $tabela->string('resumo', 500)->nullable();
            $tabela->json('conteudo')->nullable();
            $tabela->longText('conteudo_html')->nullable();
            $tabela->longText('conteudo_texto')->nullable();
            $tabela->foreignId('usuario_id')->constrained('usuarios')->restrictOnDelete();
            $tabela->string('observacao', 500)->nullable();
            $tabela->timestamp('criado_em')->useCurrent();

            $tabela->unique(['documento_id', 'numero']);
            $tabela->index('criado_em');
        });

        Schema::table('documentos', function (Blueprint $tabela) {
            $tabela->foreign('versao_publicada_id')->references('id')->on('versoes_documentos')->nullOnDelete();
        });

        Schema::create('anexos_documentos', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->foreignId('documento_id')->constrained('documentos')->cascadeOnDelete();
            $tabela->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $tabela->string('caminho')->unique();
            $tabela->string('nome_original');
            $tabela->string('tipo_mime', 100);
            $tabela->unsignedBigInteger('tamanho_em_bytes');
            $tabela->timestamp('criado_em')->nullable();

            $tabela->index(['documento_id', 'criado_em']);
        });

        Schema::create('tags_documentos', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->string('nome', 50)->unique();
        });

        Schema::create('documentos_tags', function (Blueprint $tabela) {
            $tabela->foreignId('documento_id')->constrained('documentos')->cascadeOnDelete();
            $tabela->foreignId('tag_id')->constrained('tags_documentos')->cascadeOnDelete();

            $tabela->primary(['documento_id', 'tag_id']);
            $tabela->index('tag_id');
        });

        // Compartilhamento com usuários específicos (visibilidade "usuarios").
        Schema::create('documentos_usuarios', function (Blueprint $tabela) {
            $tabela->foreignId('documento_id')->constrained('documentos')->cascadeOnDelete();
            $tabela->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();

            $tabela->primary(['documento_id', 'usuario_id']);
            $tabela->index('usuario_id');
        });

        Schema::create('favoritos_documentos', function (Blueprint $tabela) {
            $tabela->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $tabela->foreignId('documento_id')->constrained('documentos')->cascadeOnDelete();
            $tabela->timestamp('criado_em')->useCurrent();

            $tabela->primary(['usuario_id', 'documento_id']);
            $tabela->index('documento_id');
        });

        Schema::create('documentos_demandas', function (Blueprint $tabela) {
            $tabela->foreignId('documento_id')->constrained('documentos')->cascadeOnDelete();
            $tabela->foreignId('demanda_id')->constrained('demandas')->cascadeOnDelete();
            $tabela->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $tabela->timestamp('criado_em')->useCurrent();

            $tabela->primary(['documento_id', 'demanda_id']);
            $tabela->index('demanda_id');
        });

        // Decisões do fluxo de aprovação, arquivamentos, restaurações e revisões periódicas.
        Schema::create('historico_documentos', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->foreignId('documento_id')->constrained('documentos')->cascadeOnDelete();
            $tabela->foreignId('usuario_id')->constrained('usuarios')->restrictOnDelete();
            $tabela->string('acao', 40);
            $tabela->string('status_anterior', 30)->nullable();
            $tabela->string('status_novo', 30)->nullable();
            $tabela->foreignId('versao_id')->nullable()->constrained('versoes_documentos')->nullOnDelete();
            $tabela->string('observacao', 1000)->nullable();
            $tabela->timestamp('registrado_em')->useCurrent();

            $tabela->index(['documento_id', 'registrado_em']);
            $tabela->index(['acao', 'registrado_em']);
        });

        Schema::create('modelos_documentos', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->string('nome', 150)->unique();
            $tabela->string('descricao', 255)->nullable();
            $tabela->string('tipo', 40);
            $tabela->json('conteudo')->nullable();
            $tabela->longText('conteudo_html')->nullable();
            $tabela->boolean('ativo')->default(true)->index();
            $tabela->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $tabela->timestamp('criado_em')->nullable();
            $tabela->timestamp('atualizado_em')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('modelos_documentos');
        Schema::dropIfExists('historico_documentos');
        Schema::dropIfExists('documentos_demandas');
        Schema::dropIfExists('favoritos_documentos');
        Schema::dropIfExists('documentos_usuarios');
        Schema::dropIfExists('documentos_tags');
        Schema::dropIfExists('tags_documentos');
        Schema::dropIfExists('anexos_documentos');
        Schema::table('documentos', fn (Blueprint $tabela) => $tabela->dropForeign(['versao_publicada_id']));
        Schema::dropIfExists('versoes_documentos');
        Schema::dropIfExists('documentos');
        Schema::dropIfExists('categorias_documentos');
    }
};
