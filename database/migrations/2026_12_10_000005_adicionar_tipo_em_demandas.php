<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // As demandas já existentes recebem "desenvolvimento_novo"; em seguida o valor padrão
        // é retirado, para que toda demanda nova tenha o tipo escolhido explicitamente.
        Schema::table('demandas', function (Blueprint $tabela) {
            $tabela->string('tipo', 30)->default('desenvolvimento_novo')->after('descricao');
            $tabela->index(['tipo', 'status']);
        });

        Schema::table('demandas', function (Blueprint $tabela) {
            $tabela->string('tipo', 30)->default(null)->change();
        });
    }

    public function down(): void
    {
        Schema::table('demandas', function (Blueprint $tabela) {
            $tabela->dropIndex(['tipo', 'status']);
            $tabela->dropColumn('tipo');
        });
    }
};
