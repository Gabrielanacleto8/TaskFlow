<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Autenticação em dois fatores (TOTP). O segredo e os códigos de recuperação
 * ficam criptografados com a APP_KEY (casts "encrypted" no model).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $tabela) {
            $tabela->text('dois_fatores_segredo')->nullable()->after('senha');
            $tabela->text('dois_fatores_codigos_recuperacao')->nullable()->after('dois_fatores_segredo');
            $tabela->timestamp('dois_fatores_confirmado_em')->nullable()->after('dois_fatores_codigos_recuperacao');
            // Último intervalo de 30 s aceito: impede reutilizar o mesmo código.
            $tabela->unsignedBigInteger('dois_fatores_ultimo_passo')->nullable()->after('dois_fatores_confirmado_em');
        });
    }

    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $tabela) {
            $tabela->dropColumn(['dois_fatores_segredo', 'dois_fatores_codigos_recuperacao', 'dois_fatores_confirmado_em', 'dois_fatores_ultimo_passo']);
        });
    }
};
