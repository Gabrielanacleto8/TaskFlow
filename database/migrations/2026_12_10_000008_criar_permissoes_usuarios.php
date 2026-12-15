<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Permissões da Central de Documentação concedidas a cada usuário.
 * Administradores têm todas, sem precisar de registros aqui.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permissoes_usuarios', function (Blueprint $tabela) {
            $tabela->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $tabela->string('permissao', 40);
            $tabela->timestamp('criado_em')->useCurrent();

            $tabela->primary(['usuario_id', 'permissao']);
        });

        // Usuários existentes começam podendo consultar, criar e editar documentos.
        $permissoesIniciais = ['visualizar_documentos', 'criar_documentos', 'editar_documentos'];
        DB::table('usuarios')->where('administrador', false)->pluck('id')->each(function (int $usuarioId) use ($permissoesIniciais) {
            DB::table('permissoes_usuarios')->insert(array_map(
                fn (string $permissao) => ['usuario_id' => $usuarioId, 'permissao' => $permissao],
                $permissoesIniciais,
            ));
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permissoes_usuarios');
    }
};
