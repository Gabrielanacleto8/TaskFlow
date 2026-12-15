<?php

namespace Database\Seeders;

use App\Enums\StatusDemanda;
use App\Models\Demanda;
use App\Models\Empresa;
use App\Models\HistoricoMovimentacao;
use App\Models\Usuario;
use Illuminate\Database\Seeder;

/**
 * Dados fictícios para explorar o sistema em ambiente de desenvolvimento.
 * Uso: php artisan db:seed --class=DemonstracaoSeeder
 */
class DemonstracaoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Dados de demonstração não são gerados em produção.');

            return;
        }

        $administrador = Usuario::where('administrador', true)->firstOrFail();
        $empresas = Empresa::factory()->count(3)->create();
        $usuarios = Usuario::factory()->count(3)->create()->push($administrador);

        foreach (StatusDemanda::cases() as $status) {
            Demanda::factory()
                ->count(6)
                ->comStatus($status)
                ->sequence(fn () => [
                    'empresa_id' => $empresas->random()->id,
                    'responsavel_id' => $usuarios->random()->id,
                ])
                ->create()
                ->each(fn (Demanda $demanda) => $this->registrarCriacao($demanda, $administrador));
        }

        Demanda::factory()->count(2)->atrasada()->create([
            'empresa_id' => $empresas->first()->id,
            'responsavel_id' => $administrador->id,
        ])->each(fn (Demanda $demanda) => $this->registrarCriacao($demanda, $administrador));
    }

    /**
     * Espalha a criação (e a conclusão) pelas últimas semanas, para o gráfico de evolução
     * do dashboard ter histórico, e registra a criação no histórico de movimentações.
     */
    private function registrarCriacao(Demanda $demanda, Usuario $administrador): void
    {
        $criadaEm = now()->subDays(random_int(0, 80))->setTime(random_int(8, 18), random_int(0, 59));
        $concluidaEm = $demanda->status->estaConcluida()
            ? $criadaEm->copy()->addDays(random_int(1, 20))->min(now())
            : null;

        $demanda->forceFill(['criado_em' => $criadaEm, 'concluida_em' => $concluidaEm])->saveQuietly();

        HistoricoMovimentacao::create([
            'demanda_id' => $demanda->id,
            'status_anterior' => null,
            'status_novo' => $demanda->status,
            'usuario_id' => $administrador->id,
            'movimentado_em' => $criadaEm,
        ]);
    }
}
