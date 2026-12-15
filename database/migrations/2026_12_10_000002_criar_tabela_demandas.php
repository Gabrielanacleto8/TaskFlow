<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demandas', function (Blueprint $tabela) {
            $tabela->id();
            $tabela->string('titulo', 200);
            $tabela->text('descricao')->nullable();
            $tabela->foreignId('empresa_id')->constrained('empresas')->restrictOnDelete();
            $tabela->foreignId('responsavel_id')->constrained('usuarios')->restrictOnDelete();
            $tabela->string('status', 20);
            $tabela->string('prioridade', 20);
            $tabela->date('prazo')->nullable();
            $tabela->timestamp('concluida_em')->nullable();
            $tabela->timestamp('criado_em')->nullable();
            $tabela->timestamp('atualizado_em')->nullable();

            // Índices compostos para os filtros mais usados (empresa/responsável + status)
            // e para a identificação de demandas atrasadas (status + prazo).
            $tabela->index(['empresa_id', 'status']);
            $tabela->index(['responsavel_id', 'status']);
            $tabela->index(['status', 'prazo']);
            $tabela->index('criado_em');
        });

        // Garante no banco que somente demandas concluídas possuem data de conclusão.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement(
                "ALTER TABLE demandas ADD CONSTRAINT demandas_conclusao_coerente_com_status
                 CHECK ((status = 'concluida' AND concluida_em IS NOT NULL)
                     OR (status <> 'concluida' AND concluida_em IS NULL))"
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('demandas');
    }
};
