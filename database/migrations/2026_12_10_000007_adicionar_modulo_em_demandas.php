<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Módulo do sistema da empresa em que a demanda será feita (ex.: Financeiro, Estoque).
 * Nulo apenas nas demandas cadastradas antes deste campo; novas demandas o exigem.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demandas', function (Blueprint $tabela) {
            $tabela->string('modulo', 100)->nullable()->after('tipo');
            $tabela->index(['empresa_id', 'modulo']);
        });
    }

    public function down(): void
    {
        Schema::table('demandas', function (Blueprint $tabela) {
            $tabela->dropIndex(['empresa_id', 'modulo']);
            $tabela->dropColumn('modulo');
        });
    }
};
