<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nome da pessoa que solicitou a demanda (texto livre: pode ser alguém de fora do sistema,
 * como um contato da empresa cliente). Opcional.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demandas', function (Blueprint $tabela) {
            $tabela->string('solicitante', 120)->nullable()->after('modulo');
        });
    }

    public function down(): void
    {
        Schema::table('demandas', function (Blueprint $tabela) {
            $tabela->dropColumn('solicitante');
        });
    }
};
