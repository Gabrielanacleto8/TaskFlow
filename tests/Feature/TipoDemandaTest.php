<?php

namespace Tests\Feature;

use App\Enums\TipoDemanda;
use App\Models\Demanda;
use App\Models\Empresa;
use App\Models\Usuario;
use App\Services\IndicadoresDoDashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TipoDemandaTest extends TestCase
{
    use RefreshDatabase;

    private function dadosValidos(array $substituicoes = []): array
    {
        return [
            'titulo' => 'Ajustar relatório',
            'tipo' => 'melhoria',
            'modulo' => 'Estoque',
            'empresa_id' => Empresa::factory()->create()->id,
            'responsavel_id' => Usuario::factory()->create()->id,
            'status' => 'a_fazer',
            'prioridade' => 'media',
            ...$substituicoes,
        ];
    }

    public function test_tipo_e_obrigatorio_ao_criar_demanda(): void
    {
        $this->autenticarComoUsuario();

        $this->postJson(route('demandas.store'), $this->dadosValidos(['tipo' => null]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['tipo' => 'Escolha o tipo da demanda']);
    }

    public function test_tipo_invalido_e_rejeitado(): void
    {
        $this->autenticarComoUsuario();

        $this->postJson(route('demandas.store'), $this->dadosValidos(['tipo' => 'suporte']))
            ->assertJsonValidationErrors('tipo');
    }

    public function test_cria_e_altera_o_tipo(): void
    {
        $this->autenticarComoUsuario();

        $this->postJson(route('demandas.store'), $this->dadosValidos(['tipo' => 'desenvolvimento_novo']))->assertOk();
        $demanda = Demanda::sole();
        $this->assertSame(TipoDemanda::DesenvolvimentoNovo, $demanda->tipo);

        $this->putJson(route('demandas.update', $demanda), $this->dadosValidos([
            'tipo' => 'correcao',
            'empresa_id' => $demanda->empresa_id,
            'responsavel_id' => $demanda->responsavel_id,
        ]))->assertOk();
        $this->assertSame(TipoDemanda::Correcao, $demanda->fresh()->tipo);
    }

    public function test_formulario_de_cadastro_nao_pre_seleciona_o_tipo(): void
    {
        $this->autenticarComoUsuario();

        $resposta = $this->get(route('demandas.create'), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();

        $resposta->assertSee('Desenvolvimento novo')->assertSee('Melhoria')->assertSee('Correção');
        $this->assertDoesNotMatchRegularExpression('/name="tipo"[^>]*\schecked/', $resposta->getContent());
    }

    public function test_filtra_e_ordena_por_tipo(): void
    {
        $this->autenticarComoUsuario();
        Demanda::factory()->create(['titulo' => 'Bug no login', 'tipo' => TipoDemanda::Correcao]);
        Demanda::factory()->create(['titulo' => 'Novo módulo', 'tipo' => TipoDemanda::DesenvolvimentoNovo]);

        $this->get(route('demandas.index', ['tipo' => 'correcao']))
            ->assertOk()
            ->assertSee('Bug no login')
            ->assertDontSee('Novo módulo');

        $this->get(route('demandas.index', ['ordenar' => 'tipo', 'direcao' => 'asc']))->assertOk();
    }

    public function test_grafico_por_tipo_lista_todos_os_tipos(): void
    {
        Demanda::factory()->count(2)->create(['tipo' => TipoDemanda::Correcao]);
        Demanda::factory()->concluida()->create(['tipo' => TipoDemanda::Correcao]);

        $grupos = app(IndicadoresDoDashboardService::class)->distribuicaoPorTipo([]);

        $this->assertSame(['Desenvolvimento novo', 'Melhoria', 'Correção', 'Treinamento'], $grupos->pluck('nome')->all());
        $this->assertSame([0, 0, 3, 0], $grupos->pluck('total')->all());
        $this->assertSame(1, $grupos[2]['totaisPorStatus']['concluida']);
    }
}
