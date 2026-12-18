<?php

namespace Tests\Feature;

use App\Models\Demanda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistoricoTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<int, string>
     */
    private function titulos(string $rota, array $filtros = []): array
    {
        // O Histórico é uma tabela de dados: as linhas vêm do endpoint JSON da tabela.
        if ($rota === 'demandas.historico') {
            return collect($this->getJson(route('tabelas.dados', ['tabela' => 'historico', ...$filtros]))->assertOk()->json('linhas'))
                ->pluck('celulas.titulo.texto')->all();
        }

        return collect($this->get(route($rota, $filtros))->assertOk()->viewData('demandas')->items())->pluck('titulo')->all();
    }

    public function test_concluidas_saem_da_tabela_e_ficam_no_historico(): void
    {
        $this->autenticarComoUsuario();
        Demanda::factory()->create(['titulo' => 'Em aberto']);
        Demanda::factory()->concluida()->create(['titulo' => 'Entregue']);

        $this->assertSame(['Em aberto'], $this->titulos('demandas.index'));
        $this->assertSame(['Entregue'], $this->titulos('demandas.historico'));
    }

    public function test_concluir_move_para_o_historico_e_reabrir_devolve(): void
    {
        $this->autenticarComoUsuario();
        $demanda = Demanda::factory()->create(['titulo' => 'Ajuste']);

        $this->patchJson(route('demandas.concluir', $demanda))->assertOk()
            ->assertJson(['message' => 'Demanda finalizada e enviada para o Histórico.']);
        $this->assertSame([], $this->titulos('demandas.index'));
        $this->assertSame(['Ajuste'], $this->titulos('demandas.historico'));

        $this->patchJson(route('demandas.reabrir', $demanda))->assertOk();
        $this->assertSame(['Ajuste'], $this->titulos('demandas.index'));
        $this->assertSame([], $this->titulos('demandas.historico'));
    }

    public function test_historico_ordena_pela_conclusao_mais_recente_e_filtra_pelo_periodo(): void
    {
        $this->autenticarComoUsuario();
        Demanda::factory()->concluida()->create(['titulo' => 'Antiga'])->forceFill(['concluida_em' => now()->subMonths(2)])->save();
        Demanda::factory()->concluida()->create(['titulo' => 'Recente'])->forceFill(['concluida_em' => now()->subDay()])->save();

        $this->assertSame(['Recente', 'Antiga'], $this->titulos('demandas.historico'));
        $this->assertSame(['Recente'], $this->titulos('demandas.historico', ['f' => ['concluida_em' => ['de' => now()->subWeek()->toDateString()]]]));
        $this->assertSame(['Antiga'], $this->titulos('demandas.historico', ['busca' => 'Antiga']));
    }

    public function test_menu_e_tela_do_historico(): void
    {
        $this->autenticarComoUsuario();
        Demanda::factory()->concluida()->create(['modulo' => 'Fiscal']);

        $definicao = $this->definicaoDaGrade($this->get(route('demandas.historico'))->assertOk()->assertSee('Histórico')->getContent());
        $concluidaEm = collect($definicao['colunas'])->firstWhere('id', 'concluida_em');
        $this->assertSame('data', $concluidaEm['tipo']);
        $this->assertTrue($concluidaEm['filtravel']);

        $this->get(route('dashboard'))->assertOk()->assertSee(route('demandas.historico'), false);
    }

    public function test_finalizar_fica_somente_no_modal(): void
    {
        $this->autenticarComoUsuario();
        $demanda = Demanda::factory()->create(['titulo' => 'Pendente']);
        $urlFinalizar = 'data-url="'.route('demandas.concluir', $demanda).'"';

        foreach (['demandas.index', 'demandas.kanban'] as $rota) {
            $this->get(route($rota))->assertOk()->assertDontSee($urlFinalizar, false);
        }

        $this->get(route('demandas.show', $demanda), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()
            ->assertSee($urlFinalizar, false)
            ->assertSee('Finalizar')
            ->assertSee('role="tab"', false)
            ->assertSee('aria-controls="painel-historico"', false);
    }

    public function test_tabela_permite_selecionar_varias_linhas(): void
    {
        $this->autenticarComoUsuario();
        $demanda = Demanda::factory()->create();

        $this->get(route('demandas.index'))->assertOk()
            ->assertSee('data-url-finalizar="'.route('demandas.finalizar-em-lote').'"', false)
            ->assertSee('value="'.$demanda->id.'" data-selecionar-linha', false)
            ->assertSee('data-alternar-modo-selecao', false)
            ->assertSee('Finalizar selecionadas')
            ->assertSee('data-seletor-colunas="acompanhamento"', false)
            ->assertSee('data-coluna="responsavel"', false);

        $this->get(route('demandas.historico'))->assertOk()
            ->assertSee('data-grade-de-dados', false)
            ->assertDontSee('data-alternar-modo-selecao', false);
    }

    public function test_finalizar_em_lote(): void
    {
        $this->autenticarComoUsuario();
        $primeira = Demanda::factory()->create(['titulo' => 'Primeira']);
        $segunda = Demanda::factory()->create(['titulo' => 'Segunda']);
        Demanda::factory()->create(['titulo' => 'Fica']);
        $jaConcluida = Demanda::factory()->concluida()->create(['titulo' => 'Já entregue']);

        $this->patchJson(route('demandas.finalizar-em-lote'), ['ids' => [$primeira->id, $segunda->id, $jaConcluida->id]])
            ->assertOk()
            ->assertJson(['finalizadas' => 2, 'message' => '2 demandas finalizadas e enviadas para o Histórico.']);

        $this->assertSame(['Fica'], $this->titulos('demandas.index'));
        $this->assertNotNull($primeira->fresh()->concluida_em);
        $this->assertSame(1, $primeira->historicoMovimentacoes()->where('status_novo', 'concluida')->count());
    }

    public function test_finalizar_em_lote_exige_selecao(): void
    {
        $this->autenticarComoUsuario();

        $this->patchJson(route('demandas.finalizar-em-lote'), ['ids' => []])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('ids');
    }

    /**
     * @return array<string, mixed>
     */
    private function definicaoDaGrade(string $html): array
    {
        preg_match('#<script type="application/json" data-definicao-da-grade>(.*?)</script>#s', $html, $partes);

        return json_decode($partes[1], true, flags: JSON_THROW_ON_ERROR);
    }
}
