<?php

namespace Tests\Feature;

use App\Enums\StatusDemanda;
use App\Models\Demanda;
use App\Models\Empresa;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FiltroDeDemandasTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $empresaA;

    private Empresa $empresaB;

    private Usuario $ana;

    private Usuario $bruno;

    protected function setUp(): void
    {
        parent::setUp();

        $this->autenticarComoUsuario();
        $this->empresaA = Empresa::factory()->create();
        $this->empresaB = Empresa::factory()->create();
        $this->ana = Usuario::factory()->create();
        $this->bruno = Usuario::factory()->create();

        Demanda::factory()->create(['titulo' => 'A-Ana', 'empresa_id' => $this->empresaA->id, 'responsavel_id' => $this->ana->id]);
        Demanda::factory()->create(['titulo' => 'A-Bruno', 'empresa_id' => $this->empresaA->id, 'responsavel_id' => $this->bruno->id]);
        Demanda::factory()->create(['titulo' => 'B-Ana', 'empresa_id' => $this->empresaB->id, 'responsavel_id' => $this->ana->id]);
    }

    /**
     * @return array<int, string>
     */
    private function titulosDaTabela(array $filtros): array
    {
        return collect($this->get(route('demandas.index', $filtros))->assertOk()->viewData('demandas')->items())
            ->pluck('titulo')->sort()->values()->all();
    }

    public function test_filtra_por_empresa(): void
    {
        $this->assertSame(['A-Ana', 'A-Bruno'], $this->titulosDaTabela(['empresa_id' => $this->empresaA->id]));
    }

    public function test_filtra_por_usuario(): void
    {
        $this->assertSame(['A-Ana', 'B-Ana'], $this->titulosDaTabela(['responsavel_id' => $this->ana->id]));
    }

    public function test_filtra_por_usuario_dentro_de_uma_empresa(): void
    {
        $this->assertSame(['A-Ana'], $this->titulosDaTabela([
            'empresa_id' => $this->empresaA->id,
            'responsavel_id' => $this->ana->id,
        ]));
    }

    public function test_sem_filtros_exibe_todas_as_demandas(): void
    {
        $this->assertSame(['A-Ana', 'A-Bruno', 'B-Ana'], $this->titulosDaTabela([]));
    }

    public function test_filtra_atrasadas_e_concluidas(): void
    {
        Demanda::factory()->atrasada()->create(['titulo' => 'Atrasada', 'empresa_id' => $this->empresaA->id]);
        Demanda::factory()->atrasada()->concluida()->create(['titulo' => 'Concluída com prazo vencido', 'empresa_id' => $this->empresaA->id]);

        $this->assertSame(['Atrasada'], $this->titulosDaTabela(['situacao_prazo' => ['atrasadas']]));
        // Concluídas não ficam na tabela do Acompanhamento: estão no Histórico.
        $this->assertSame([], $this->titulosDaTabela(['conclusao' => 'concluidas']));
        $this->assertNotContains('Concluída com prazo vencido', $this->titulosDaTabela(['conclusao' => 'abertas']));
    }

    public function test_filtra_por_status_prioridade_e_periodo(): void
    {
        $antiga = Demanda::factory()->comStatus(StatusDemanda::Aguardando)->create(['titulo' => 'Antiga', 'prioridade' => 'urgente']);
        $antiga->forceFill(['criado_em' => now()->subMonths(2)])->save();

        $this->assertSame(['Antiga'], $this->titulosDaTabela(['status' => 'aguardando']));
        $this->assertSame(['Antiga'], $this->titulosDaTabela(['prioridade' => 'urgente', 'status' => 'aguardando']));
        $this->assertNotContains('Antiga', $this->titulosDaTabela(['data_inicial' => now()->subWeek()->toDateString()]));
        $this->assertSame(['Antiga'], $this->titulosDaTabela(['data_final' => now()->subMonth()->toDateString()]));
    }

    public function test_filtro_invalido_volta_para_a_pagina_sem_parametros(): void
    {
        $this->get(route('demandas.index', ['status' => 'qualquer']))
            ->assertRedirect(route('demandas.index'))
            ->assertSessionHasErrors('status.0');
    }

    public function test_dashboard_respeita_filtros_de_empresa_e_usuario(): void
    {
        Demanda::factory()->atrasada()->comStatus(StatusDemanda::EmAndamento)->create([
            'empresa_id' => $this->empresaA->id,
            'responsavel_id' => $this->ana->id,
        ]);

        $geral = $this->get(route('dashboard'))->assertOk();
        $this->assertSame(4, $geral->viewData('totalDeDemandas'));

        $filtrado = $this->get(route('dashboard', ['empresa_id' => $this->empresaA->id, 'responsavel_id' => $this->ana->id]))->assertOk();
        $this->assertSame(2, $filtrado->viewData('totalDeDemandas'));
        $this->assertSame(1, $filtrado->viewData('indicadoresPorStatus')['em_andamento']);
        $this->assertSame(1, $filtrado->viewData('indicadoresPorStatus')['a_fazer']);
        $this->assertSame(1, $filtrado->viewData('totalDeAtrasadas'));
    }

    public function test_kanban_respeita_filtros_e_agrupa_por_status(): void
    {
        Demanda::factory()->concluida()->create(['empresa_id' => $this->empresaB->id, 'titulo' => 'Feita']);

        $resposta = $this->get(route('demandas.kanban', ['empresa_id' => $this->empresaB->id]))->assertOk();
        $demandasPorStatus = $resposta->viewData('demandasPorStatus');

        $this->assertSame(['B-Ana'], $demandasPorStatus['a_fazer']->pluck('titulo')->all());
        $this->assertSame(['Feita'], $demandasPorStatus['concluida']->pluck('titulo')->all());
        $resposta->assertDontSee('A-Bruno');
    }

    public function test_kanban_exibe_somente_a_coluna_do_status_filtrado(): void
    {
        $resposta = $this->get(route('demandas.kanban', ['status' => 'em_revisao']))->assertOk();

        $this->assertSame([StatusDemanda::EmRevisao], $resposta->viewData('statusExibidos'));
    }

    public function test_filtro_de_coluna_aceita_varios_valores(): void
    {
        $carla = Usuario::factory()->create();
        Demanda::factory()->create(['titulo' => 'Da Carla', 'responsavel_id' => $carla->id]);

        $this->assertSame(['A-Bruno', 'Da Carla'], $this->titulosDaTabela(['responsavel_id' => [$this->bruno->id, $carla->id]]));
        $this->assertSame(['A-Ana', 'A-Bruno', 'B-Ana'], $this->titulosDaTabela(['empresa_id' => [$this->empresaA->id, $this->empresaB->id]]));
    }

    public function test_valores_separados_por_virgula_equivalem_a_lista(): void
    {
        $filtros = ['responsavel_id' => $this->bruno->id.','.$this->ana->id, 'empresa_id' => (string) $this->empresaA->id];

        $this->assertSame(['A-Ana', 'A-Bruno'], $this->titulosDaTabela($filtros));
        $this->assertSame(['A-Bruno'], $this->titulosDaTabela(['responsavel_id' => $this->bruno->id.',']));
    }

    public function test_filtra_pela_situacao_do_prazo(): void
    {
        Demanda::factory()->atrasada()->create(['titulo' => 'Vencida']);
        Demanda::factory()->create(['titulo' => 'Sem prazo', 'prazo' => null]);
        Demanda::factory()->atrasada()->concluida()->create(['titulo' => 'Entregue']);

        $this->assertSame(['Vencida'], $this->titulosDaTabela(['situacao_prazo' => ['atrasadas']]));
        $this->assertSame(['Sem prazo'], $this->titulosDaTabela(['situacao_prazo' => ['sem_prazo']]));
        $this->assertSame(['Sem prazo', 'Vencida'], $this->titulosDaTabela(['situacao_prazo' => ['atrasadas', 'sem_prazo']]));
        $this->assertSame(['A-Ana', 'A-Bruno', 'B-Ana'], $this->titulosDaTabela(['situacao_prazo' => ['no_prazo']]));
    }

    public function test_tabela_exibe_filtros_de_coluna_e_resumo_dos_filtros_ativos(): void
    {
        $resposta = $this->get(route('demandas.index', ['status' => ['a_fazer', 'em_andamento']]))->assertOk();

        $resposta->assertSee('popovertarget="filtro-coluna-status"', false)
            ->assertSee('popovertarget="filtro-coluna-empresa"', false)
            ->assertSee('Status: A fazer, Em andamento')
            ->assertSee('class="ds-botao-fantasma">Limpar</a>', false)
            ->assertDontSee('id="filtro-busca"', false);

        // Na lista do status, só as opções filtradas vêm marcadas.
        $this->assertMatchesRegularExpression('/<input[^>]*name="status\[\]"[^>]*value="a_fazer"[^>]*checked/s', $resposta->getContent());
        $this->assertDoesNotMatchRegularExpression('/<input[^>]*name="status\[\]"[^>]*value="concluida"[^>]*checked/s', $resposta->getContent());
    }

    public function test_quadro_mantem_o_bloco_de_filtros_e_as_colunas_dos_status_escolhidos(): void
    {
        $resposta = $this->get(route('demandas.kanban', ['status' => ['em_revisao', 'a_fazer']]))->assertOk();

        $resposta->assertSee('id="filtro-busca"', false)->assertSee('2 status');
        $this->assertSame([StatusDemanda::AFazer, StatusDemanda::EmRevisao], $resposta->viewData('statusExibidos'));
    }

    public function test_tabela_tem_barra_de_pesquisa_que_mantem_os_filtros_de_coluna(): void
    {
        $resposta = $this->get(route('demandas.index', ['status' => ['a_fazer'], 'ordenar' => 'titulo']))->assertOk();

        $resposta->assertSee('placeholder="Buscar por título, descrição ou solicitante"', false)
            ->assertSee('<input type="hidden" name="status[]" value="a_fazer">', false)
            ->assertSee('<input type="hidden" name="ordenar" value="titulo">', false);

        $this->assertSame(['A-Bruno'], $this->titulosDaTabela(['busca' => 'Bruno', 'status' => ['a_fazer']]));
    }

    public function test_bloco_de_filtros_organizado_em_barra_painel_e_etiquetas(): void
    {
        $resposta = $this->get(route('demandas.kanban', [
            'empresa_id' => $this->empresaA->id,
            'status' => ['a_fazer'],
            'conclusao' => 'abertas',
            'modulo' => ['Fiscal'],
        ]))->assertOk();

        $resposta->assertSee('data-alternar-painel-filtros', false)
            ->assertSee('id="painel-filtros" hidden', false)
            ->assertSee('Empresa: '.$this->empresaA->nome)
            ->assertSee('Status: A fazer')
            ->assertSee('Conclusão: Somente abertas')
            // Módulo escolhido na tabela continua valendo ao filtrar pelo quadro.
            ->assertSee('<input type="hidden" name="modulo[]" value="Fiscal">', false);

        // Empresa e status contam no botão "Filtros"; conclusão fica na barra.
        $this->assertMatchesRegularExpression('/Filtros\s*<span[^>]*>2<\/span>/', $resposta->getContent());
        $this->assertMatchesRegularExpression('/<input type="radio" name="conclusao" value="abertas"[^>]*checked/', $resposta->getContent());
    }
}
