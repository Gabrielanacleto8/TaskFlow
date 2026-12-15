<?php

namespace Tests\Feature;

use App\Models\Demanda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcompanhamentoTest extends TestCase
{
    use RefreshDatabase;

    public function test_abre_o_quadro_por_padrao_mantendo_os_filtros(): void
    {
        $this->autenticarComoUsuario();

        $this->get(route('acompanhamento', ['prioridade' => 'alta']))
            ->assertRedirect(route('demandas.kanban', ['prioridade' => 'alta']));
    }

    public function test_lembra_a_ultima_visualizacao_escolhida(): void
    {
        $this->autenticarComoUsuario();

        $this->get(route('demandas.index'))->assertOk();
        $this->get(route('acompanhamento'))->assertRedirect(route('demandas.index'));

        $this->get(route('demandas.kanban'))->assertOk();
        $this->get(route('acompanhamento'))->assertRedirect(route('demandas.kanban'));
    }

    public function test_alternador_leva_os_filtros_para_a_outra_visualizacao(): void
    {
        $this->autenticarComoUsuario();
        $demanda = Demanda::factory()->create();

        $this->get(route('demandas.kanban', ['empresa_id' => $demanda->empresa_id]))
            ->assertOk()
            ->assertSee(route('demandas.index', ['empresa_id' => $demanda->empresa_id]), false);
    }

    public function test_menu_tem_um_unico_item_de_acompanhamento(): void
    {
        $this->autenticarComoUsuario();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('acompanhamento'))
            ->assertDontSee('>Kanban<', false);
    }
}
