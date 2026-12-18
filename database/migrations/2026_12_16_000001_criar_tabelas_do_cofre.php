<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cofre de senhas.
 *
 * - credenciais: usuário, senha e anotações ficam criptografados com a chave do cofre (COFRE_CHAVE),
 *   por isso são TEXT e não podem ser pesquisados. Título, tipo e endereço ficam abertos para a busca.
 *   Sem empresa, a credencial é privada (só o dono a vê).
 * - registros_cofre: histórico de acessos, só com inclusões. Guarda uma cópia do título para
 *   continuar legível depois que a credencial é excluída.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('credenciais', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->string('titulo', 150);
            $tabela->string('tipo', 30);
            $tabela->string('endereco', 255)->nullable();
            $tabela->text('usuario')->nullable();
            $tabela->text('senha')->nullable();
            $tabela->text('anotacoes')->nullable();
            $tabela->foreignId('empresa_id')->nullable()->constrained('empresas')->restrictOnDelete();
            $tabela->foreignId('dono_id')->constrained('usuarios')->restrictOnDelete();
            $tabela->foreignId('atualizado_por_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $tabela->timestamp('senha_alterada_em')->nullable();
            $tabela->timestamp('criado_em')->nullable();
            $tabela->timestamp('atualizado_em')->nullable();

            $tabela->index(['empresa_id', 'titulo']);
            $tabela->index(['dono_id', 'empresa_id']);
        });

        Schema::create('registros_cofre', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->foreignId('credencial_id')->nullable()->constrained('credenciais')->nullOnDelete();
            $tabela->string('titulo_da_credencial', 150);
            $tabela->boolean('credencial_privada');
            $tabela->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $tabela->string('acao', 20);
            $tabela->string('campo', 20)->nullable();
            $tabela->string('ip', 45)->nullable();
            $tabela->string('navegador', 255)->nullable();
            $tabela->timestamp('registrado_em')->useCurrent();

            $tabela->index(['credencial_id', 'registrado_em']);
            $tabela->index('registrado_em');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registros_cofre');
        Schema::dropIfExists('credenciais');
    }
};
