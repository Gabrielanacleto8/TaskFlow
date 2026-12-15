<?php

namespace Tests\Feature;

use App\Enums\TipoDemanda;
use App\Models\Demanda;
use App\Models\Empresa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModuloDaDemandaTest extends TestCase
{
    use RefreshDatabase;

    private function dados(array $substituicoes = []): array
    {
        return [
            'titulo' => 'Treinar equipe no fechamento', 'tipo' => 'treinamento', 'modulo' => '  Financeiro ',
            'status' => 'a_fazer', 'prioridade' => 'media', 'responsavel_id' => auth()->id(),
            ...$substituicoes,
        ];
    }

    public function test_cria_demanda_de_treinamento_com_modulo(): void
    {
        $this->autenticarComoUsuario();
        $empresa = Empresa::factory()->create();

        $this->postJson(route('demandas.store'), $this->dados(['empresa_id' => $empresa->id]))->assertOk();

        $demanda = Demanda::sole();
        $this->assertSame(TipoDemanda::Treinamento, $demanda->tipo);
        $this->assertSame('Financeiro', $demanda->modulo);
    }

    public function test_modulo_e_obrigatorio(): void
    {
        $this->autenticarComoUsuario();

        $this->postJson(route('demandas.store'), $this->dados(['empresa_id' => Empresa::factory()->create()->id, 'modulo' => ' ']))
            ->assertJsonValidationErrors(['modulo' => 'Informe o módulo']);
    }

    public function test_formulario_sempre_pede_a_empresa(): void
    {
        $this->autenticarComoUsuario();
        Empresa::factory()->create();

        $this->get(route('demandas.create'))->assertOk()->assertSee('<select id="empresa_id"', false);
        $this->postJson(route('demandas.store'), $this->dados())->assertJsonValidationErrors('empresa_id');
    }

    public function test_tabela_filtra_por_modulo(): void
    {
        $this->autenticarComoUsuario();
        Demanda::factory()->create(['titulo' => 'No estoque', 'modulo' => 'Estoque']);
        Demanda::factory()->create(['titulo' => 'No fiscal', 'modulo' => 'Fiscal']);
        Demanda::factory()->create(['titulo' => 'Em vendas', 'modulo' => 'Vendas']);

        $resposta = $this->get(route('demandas.index', ['modulo' => ['Estoque', 'Fiscal']]))->assertOk();

        $this->assertEqualsCanonicalizing(['No estoque', 'No fiscal'], collect($resposta->viewData('demandas')->items())->pluck('titulo')->all());
        $resposta->assertSee('popovertarget="filtro-coluna-modulo"', false)->assertSee('Módulo: Estoque, Fiscal');
    }
}
