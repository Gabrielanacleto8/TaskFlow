<?php

namespace Tests\Feature;

use App\Enums\StatusDemanda;
use App\Models\Demanda;
use App\Models\Empresa;
use App\Models\Usuario;
use App\Services\IndicadoresDoDashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IndicadoresDoDashboardTest extends TestCase
{
    use RefreshDatabase;

    private IndicadoresDoDashboardService $indicadores;

    protected function setUp(): void
    {
        parent::setUp();
        $this->indicadores = app(IndicadoresDoDashboardService::class);
    }

    public function test_totais_por_status_incluem_status_sem_demandas(): void
    {
        Demanda::factory()->count(2)->create();
        Demanda::factory()->concluida()->create();

        $this->assertSame(
            ['a_fazer' => 2, 'em_andamento' => 0, 'em_revisao' => 0, 'aguardando' => 0, 'concluida' => 1],
            $this->indicadores->totaisPorStatus([]),
        );
    }

    public function test_distribuicao_por_empresa_divide_por_status_e_ordena_pelo_total(): void
    {
        $empresaMaior = Empresa::factory()->create(['nome' => 'Maior']);
        $empresaMenor = Empresa::factory()->create(['nome' => 'Menor']);
        Demanda::factory()->count(2)->create(['empresa_id' => $empresaMaior->id]);
        Demanda::factory()->concluida()->create(['empresa_id' => $empresaMaior->id]);
        Demanda::factory()->comStatus(StatusDemanda::EmAndamento)->create(['empresa_id' => $empresaMenor->id]);

        $grupos = $this->indicadores->distribuicaoPorEmpresa([]);

        $this->assertSame(['Maior', 'Menor'], $grupos->pluck('nome')->all());
        $this->assertSame(3, $grupos[0]['total']);
        $this->assertSame(2, $grupos[0]['totaisPorStatus']['a_fazer']);
        $this->assertSame(1, $grupos[0]['totaisPorStatus']['concluida']);
        $this->assertSame(1, $grupos[1]['totaisPorStatus']['em_andamento']);
    }

    public function test_responsaveis_alem_do_limite_sao_somados_em_uma_linha(): void
    {
        config(['taskflow.dashboard.limite_de_grupos' => 3]);
        Usuario::factory()->count(5)->create()->each(
            fn (Usuario $usuario) => Demanda::factory()->create(['responsavel_id' => $usuario->id])
        );

        $grupos = $this->indicadores->distribuicaoPorResponsavel([]);

        $this->assertCount(3, $grupos);
        $this->assertSame('Outros responsáveis (3)', $grupos->last()['nome']);
        $this->assertSame(3, $grupos->last()['total']);
        $this->assertSame(5, $grupos->sum('total'));
    }

    public function test_evolucao_semanal_conta_criadas_e_concluidas_na_semana_certa(): void
    {
        $antiga = Demanda::factory()->concluida()->create();
        $antiga->forceFill(['criado_em' => now()->subWeeks(3), 'concluida_em' => now()->subWeek()])->save();
        Demanda::factory()->create();

        $semanas = $this->indicadores->evolucaoSemanal([]);

        $this->assertCount(config('taskflow.dashboard.semanas_na_evolucao'), $semanas);
        $this->assertSame(1, $semanas->last()['criadas']);
        $this->assertSame(0, $semanas->last()['concluidas']);
        $this->assertSame(2, $semanas->sum('criadas'));
        $this->assertSame(1, $semanas->sum('concluidas'));
    }

    public function test_graficos_respeitam_os_filtros(): void
    {
        $empresa = Empresa::factory()->create();
        Demanda::factory()->create(['empresa_id' => $empresa->id]);
        Demanda::factory()->count(2)->create();

        $this->assertSame(1, array_sum($this->indicadores->totaisPorStatus(['empresa_id' => $empresa->id])));
        $this->assertCount(1, $this->indicadores->distribuicaoPorEmpresa(['empresa_id' => $empresa->id]));
        $this->assertSame(1, $this->indicadores->evolucaoSemanal(['empresa_id' => $empresa->id])->sum('criadas'));
    }

    public function test_dashboard_exibe_indicadores_grafico_mensal_e_rankings(): void
    {
        $this->autenticarComoUsuario();
        Demanda::factory()->count(3)->create(['modulo' => 'Compras']);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Total de demandas')
            ->assertSee('Últimos 90 dias')
            ->assertSee('Tempo médio de entrega')
            ->assertSee('Abertas x Encerradas por mês')
            ->assertSee('Módulos mais solicitados')
            ->assertSee('Quem mais solicita')
            ->assertSee('Compras');
    }

    public function test_indicadores_do_periodo_recente(): void
    {
        $antiga = Demanda::factory()->create();
        $antiga->forceFill(['criado_em' => now()->subDays(200)])->save();

        $entregue = Demanda::factory()->concluida()->create();
        $entregue->forceFill(['criado_em' => now()->subDays(4), 'concluida_em' => now()->subDays(1)])->save();
        Demanda::factory()->create(['criado_em' => now()->subDays(10)]);

        $periodo = $this->indicadores->indicadoresDoPeriodoRecente([]);

        $this->assertSame(2, $periodo['emAberto'], 'a antiga (200 dias) também conta: não está concluída');
        $this->assertSame(2, $periodo['abertas']);
        $this->assertSame(1, $periodo['entregues']);
        $this->assertSame(3.0, $periodo['mediaDeDiasAteAEntrega']);
        $this->assertSame(1, $periodo['resolvidasDasAbertas']);
        $this->assertSame(50, $periodo['percentualResolvido']);
    }

    public function test_evolucao_mensal_e_rankings(): void
    {
        $administrador = Usuario::factory()->administrador()->create(['nome' => 'Ana']);
        $empresa = Empresa::factory()->create(['nome' => 'Torre']);

        $concluida = Demanda::factory()->concluida()->create(['modulo' => 'Compras', 'empresa_id' => $empresa->id]);
        Demanda::factory()->count(2)->create(['modulo' => 'Compras', 'empresa_id' => $empresa->id]);
        Demanda::factory()->create(['modulo' => 'Fiscal', 'empresa_id' => $empresa->id]);
        Demanda::query()->each(fn (Demanda $demanda) => $demanda->historicoMovimentacoes()->create([
            'status_anterior' => null, 'status_novo' => 'a_fazer', 'usuario_id' => $administrador->id, 'movimentado_em' => now(),
        ]));

        $meses = $this->indicadores->evolucaoMensal([]);
        $this->assertCount(12, $meses);
        $this->assertSame(['abertas' => 4, 'encerradas' => 1, 'percentualEncerrado' => 25], collect($meses->last())->only(['abertas', 'encerradas', 'percentualEncerrado'])->all());

        $modulos = $this->indicadores->modulosMaisSolicitados([]);
        $this->assertSame(4, $modulos['total']);
        $this->assertSame(['nome' => 'Compras', 'detalhe' => 'Torre', 'total' => 3, 'percentual' => 75.0], $modulos['itens']->first());

        Demanda::query()->whereKeyNot($concluida->id)->update(['solicitante' => 'Carlos']);
        $concluida->update(['solicitante' => ' Beatriz ']);
        Demanda::factory()->create(['solicitante' => null, 'empresa_id' => $empresa->id]);

        $pessoas = $this->indicadores->quemMaisSolicita([]);
        $this->assertSame(4, $pessoas['total']);
        $this->assertSame(['nome' => 'Carlos', 'detalhe' => 'Torre', 'total' => 3, 'percentual' => 75.0], $pessoas['itens']->first());
        $this->assertSame('Beatriz', $pessoas['itens']->last()['nome']);
        $this->assertNotNull($concluida->fresh()->concluida_em);
    }
}
