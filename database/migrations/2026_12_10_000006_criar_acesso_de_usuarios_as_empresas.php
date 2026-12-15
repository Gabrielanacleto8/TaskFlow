<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Acesso dos usuários às empresas: cada usuário vê apenas as demandas das empresas
 * vinculadas a ele, a menos que tenha acesso a todas (administradores sempre têm).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $tabela) {
            $tabela->boolean('acessa_todas_as_empresas')->default(false)->after('administrador');
        });

        // Usuários já cadastrados continuam vendo tudo, como antes desta mudança.
        DB::table('usuarios')->update(['acessa_todas_as_empresas' => true]);

        Schema::create('empresa_usuario', function (Blueprint $tabela) {
            $tabela->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $tabela->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $tabela->timestamp('criado_em')->useCurrent();

            $tabela->primary(['empresa_id', 'usuario_id']);
            $tabela->index('usuario_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empresa_usuario');

        Schema::table('usuarios', function (Blueprint $tabela) {
            $tabela->dropColumn('acessa_todas_as_empresas');
        });
    }
};
