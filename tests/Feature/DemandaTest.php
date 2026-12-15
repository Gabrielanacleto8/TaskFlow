<?php

namespace Tests\Feature;

use App\Enums\PrioridadeDemanda;
use App\Enums\StatusDemanda;
use App\Models\Demanda;
use App\Models\Empresa;
use App\Models\HistoricoMovimentacao;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemandaTest extends TestCase
{
    use RefreshDatabase;

    private function dadosValidos(array $substituicoes = []): array
    {
        return [
            'titulo' => 'Implementar relatório de vendas',
            'descricao' => 'Relatório mensal consolidado.',
            'empresa_id' => Empresa::factory()->create()->id,
            'responsavel_id' => Usuario::factory()->create()->id,
            'tipo' => 'correcao',
            'modulo' => 'Vendas',
            'status' => StatusDemanda::AFazer->value,
            'prioridade' => PrioridadeDemanda::Alta->value,
            'prazo' => today()->addWeek()->toDateString(),
            ...$substituicoes,
        ];
    }

    public function test_cria_demanda_e_registra_a_criacao_no_historico(): void
    {
        $usuario = $this->autenticarComoUsuario();

        $this->postJson(route('demandas.store'), $this->dadosValidos())
            ->assertOk()
            ->assertJson(['message' => 'Demanda criada com sucesso.']);

        $demanda = Demanda::sole();
        $this->assertSame(StatusDemanda::AFazer, $demanda->status);
        $this->assertNull($demanda->concluida_em);
        $this->assertDatabaseHas('historico_movimentacoes', [
            'demanda_id' => $demanda->id,
            'status_anterior' => null,
            'status_novo' => 'a_fazer',
            'usuario_id' => $usuario->id,
        ]);
    }

    public function test_solicitante_e_opcional_salvo_exibido_e_pesquisavel(): void
    {
        $this->autenticarComoUsuario();

        $this->postJson(route('demandas.store'), $this->dadosValidos(['titulo' => 'Com solicitante', 'solicitante' => '  Maria da Silva ']))->assertOk();
        $this->postJson(route('demandas.store'), $this->dadosValidos(['titulo' => 'Sem solicitante', 'solicitante' => '']))->assertOk();

        $comSolicitante = Demanda::where('titulo', 'Com solicitante')->sole();
        $this->assertSame('Maria da Silva', $comSolicitante->solicitante);
        $this->assertNull(Demanda::where('titulo', 'Sem solicitante')->sole()->solicitante);

        $this->get(route('demandas.show', $comSolicitante))->assertOk()->assertSee('Solicitante')->assertSee('Maria da Silva');
        $this->get(route('demandas.create'))->assertOk()->assertSee('name="solicitante"', false)->assertSee('<option value="Maria da Silva">', false);

        $encontradas = $this->get(route('demandas.index', ['busca' => 'Maria']))->assertOk()->viewData('demandas');
        $this->assertSame(['Com solicitante'], collect($encontradas->items())->pluck('titulo')->all());
        $this->get(route('demandas.index', ['ordenar' => 'solicitante']))->assertOk();

        $this->postJson(route('demandas.store'), $this->dadosValidos(['solicitante' => str_repeat('a', 121)]))
            ->assertUnprocessable()->assertJsonValidationErrors('solicitante');
    }

    public function test_criar_demanda_ja_concluida_registra_data_de_conclusao(): void
    {
        $this->autenticarComoUsuario();

        $this->postJson(route('demandas.store'), $this->dadosValidos(['status' => 'concluida']))->assertOk();

        $this->assertNotNull(Demanda::sole()->concluida_em);
    }

    public function test_campos_obrigatorios_sao_validados_no_backend(): void
    {
        $this->autenticarComoUsuario();

        $this->postJson(route('demandas.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['titulo', 'empresa_id', 'responsavel_id', 'status', 'prioridade']);
    }

    public function test_valores_invalidos_de_status_prioridade_e_prazo_sao_rejeitados(): void
    {
        $this->autenticarComoUsuario();

        $this->postJson(route('demandas.store'), $this->dadosValidos([
            'status' => 'inexistente',
            'prioridade' => 'altissima',
            'prazo' => 'amanhã',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['status', 'prioridade', 'prazo']);
    }

    public function test_empresa_e_responsavel_inativos_nao_podem_ser_selecionados_em_novo_cadastro(): void
    {
        $this->autenticarComoUsuario();

        $this->postJson(route('demandas.store'), $this->dadosValidos([
            'empresa_id' => Empresa::factory()->inativa()->create()->id,
            'responsavel_id' => Usuario::factory()->inativo()->create()->id,
        ]))->assertUnprocessable()->assertJsonValidationErrors(['empresa_id', 'responsavel_id']);

        $this->assertDatabaseCount('demandas', 0);
    }

    public function test_edicao_mantem_vinculo_com_empresa_que_foi_inativada(): void
    {
        $this->autenticarComoUsuario();
        $demanda = Demanda::factory()->create();
        $demanda->empresa->update(['ativo' => false]);

        $this->putJson(route('demandas.update', $demanda), [
            ...$this->dadosValidos(),
            'empresa_id' => $demanda->empresa_id,
            'responsavel_id' => $demanda->responsavel_id,
            'titulo' => 'Título revisado',
        ])->assertOk();

        $this->assertSame('Título revisado', $demanda->fresh()->titulo);
    }

    public function test_edicao_nao_permite_trocar_para_outra_empresa_inativa(): void
    {
        $this->autenticarComoUsuario();
        $demanda = Demanda::factory()->create();

        $this->putJson(route('demandas.update', $demanda), $this->dadosValidos([
            'empresa_id' => Empresa::factory()->inativa()->create()->id,
        ]))->assertUnprocessable()->assertJsonValidationErrors('empresa_id');
    }

    public function test_edita_prioridade_responsavel_e_empresa(): void
    {
        $this->autenticarComoUsuario();
        $demanda = Demanda::factory()->create(['prioridade' => PrioridadeDemanda::Baixa]);
        $novaEmpresa = Empresa::factory()->create();
        $novoResponsavel = Usuario::factory()->create();

        $this->putJson(route('demandas.update', $demanda), $this->dadosValidos([
            'empresa_id' => $novaEmpresa->id,
            'responsavel_id' => $novoResponsavel->id,
            'prioridade' => 'urgente',
        ]))->assertOk();

        $demanda->refresh();
        $this->assertSame($novaEmpresa->id, $demanda->empresa_id);
        $this->assertSame($novoResponsavel->id, $demanda->responsavel_id);
        $this->assertSame(PrioridadeDemanda::Urgente, $demanda->prioridade);
    }

    public function test_alterar_status_pela_edicao_registra_historico(): void
    {
        $this->autenticarComoUsuario();
        $demanda = Demanda::factory()->create();

        $this->putJson(route('demandas.update', $demanda), $this->dadosValidos([
            'empresa_id' => $demanda->empresa_id,
            'responsavel_id' => $demanda->responsavel_id,
            'status' => 'em_revisao',
        ]))->assertOk();

        $this->assertSame(StatusDemanda::EmRevisao, $demanda->fresh()->status);
        $this->assertDatabaseHas('historico_movimentacoes', [
            'demanda_id' => $demanda->id,
            'status_anterior' => 'a_fazer',
            'status_novo' => 'em_revisao',
        ]);
    }

    public function test_detalhes_exibem_dados_e_historico(): void
    {
        $usuario = $this->autenticarComoUsuario();
        $demanda = Demanda::factory()->create(['titulo' => 'Corrigir login']);
        HistoricoMovimentacao::create([
            'demanda_id' => $demanda->id,
            'status_novo' => StatusDemanda::AFazer,
            'usuario_id' => $usuario->id,
            'movimentado_em' => now(),
        ]);

        $this->get(route('demandas.show', $demanda), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSee('Corrigir login')
            ->assertSee('role="tab"', false)
            ->assertSee('Histórico')
            ->assertSee($usuario->nome);
    }

    public function test_somente_administrador_exclui_demanda(): void
    {
        $demanda = Demanda::factory()->create();

        $this->autenticarComoUsuario();
        $this->deleteJson(route('demandas.destroy', $demanda))->assertForbidden();
        $this->assertModelExists($demanda);

        $this->autenticarComoAdministrador();
        $this->deleteJson(route('demandas.destroy', $demanda))->assertOk();
        $this->assertModelMissing($demanda);
    }

    public function test_exclusao_remove_o_historico_da_demanda(): void
    {
        $administrador = $this->autenticarComoAdministrador();
        $demanda = Demanda::factory()->create();
        HistoricoMovimentacao::create([
            'demanda_id' => $demanda->id,
            'status_novo' => StatusDemanda::AFazer,
            'usuario_id' => $administrador->id,
            'movimentado_em' => now(),
        ]);

        $this->deleteJson(route('demandas.destroy', $demanda))->assertOk();

        $this->assertDatabaseCount('historico_movimentacoes', 0);
    }

    public function test_pesquisa_por_titulo_ou_descricao(): void
    {
        $this->autenticarComoUsuario();
        Demanda::factory()->create(['titulo' => 'Integração com gateway', 'descricao' => 'Pagamentos']);
        Demanda::factory()->create(['titulo' => 'Tela de cadastro', 'descricao' => 'Ajustar gateway de e-mail']);
        Demanda::factory()->create(['titulo' => 'Relatório financeiro', 'descricao' => 'Exportar PDF']);

        $resposta = $this->get(route('demandas.index', ['busca' => 'gateway']))->assertOk();

        $resposta->assertSee('Integração com gateway')->assertSee('Tela de cadastro')->assertDontSee('Relatório financeiro');
    }

    public function test_pesquisa_trata_caracteres_curinga_como_texto(): void
    {
        $this->autenticarComoUsuario();
        Demanda::factory()->create(['titulo' => 'Desconto de 100% no plano', 'descricao' => null]);
        Demanda::factory()->create(['titulo' => 'Outra demanda', 'descricao' => null]);

        $this->get(route('demandas.index', ['busca' => '100%']))
            ->assertSee('Desconto de 100% no plano')
            ->assertDontSee('Outra demanda');
    }

    public function test_tabela_e_paginada_com_dez_registros(): void
    {
        $this->autenticarComoUsuario();
        Demanda::factory()->count(12)->create();

        $resposta = $this->get(route('demandas.index'))->assertOk();

        $this->assertCount(10, $resposta->viewData('demandas')->items());
        $this->assertSame(12, $resposta->viewData('demandas')->total());
    }

    public function test_tabela_ordena_por_prioridade_semanticamente(): void
    {
        $this->autenticarComoUsuario();
        foreach (['media', 'urgente', 'baixa', 'alta'] as $prioridade) {
            Demanda::factory()->create(['prioridade' => $prioridade]);
        }

        $resposta = $this->get(route('demandas.index', ['ordenar' => 'prioridade', 'direcao' => 'desc']))->assertOk();

        $prioridades = collect($resposta->viewData('demandas')->items())->map(fn ($demanda) => $demanda->prioridade->value)->all();
        $this->assertSame(['urgente', 'alta', 'media', 'baixa'], $prioridades);
    }
}
