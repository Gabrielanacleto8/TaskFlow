<?php

namespace Tests\Feature;

use App\Models\Demanda;
use App\Models\HistoricoMovimentacao;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Garante que todas as telas renderizam sem erros (inclusive sem consultas N+1,
 * que lançam exceção fora de produção por causa do Model::shouldBeStrict).
 */
class TelasTest extends TestCase
{
    use RefreshDatabase;

    public function test_telas_principais_renderizam(): void
    {
        $administrador = $this->autenticarComoAdministrador();
        $demandas = Demanda::factory()->count(3)->create();
        Demanda::factory()->atrasada()->create();
        Demanda::factory()->concluida()->create();
        HistoricoMovimentacao::create([
            'demanda_id' => $demandas[0]->id,
            'status_novo' => 'a_fazer',
            'usuario_id' => $administrador->id,
            'movimentado_em' => now(),
        ]);

        $this->get(route('login'))->assertRedirect(route('dashboard'));

        foreach (['dashboard', 'demandas.kanban', 'demandas.index', 'demandas.create', 'empresas.index', 'empresas.create', 'usuarios.index', 'usuarios.create'] as $rota) {
            $this->get(route($rota))->assertOk();
        }

        $this->get(route('demandas.show', $demandas[0]))->assertOk();
        $this->get(route('demandas.edit', $demandas[0]))->assertOk();
        $this->get(route('empresas.edit', $demandas[0]->empresa))->assertOk();
        $this->get(route('usuarios.edit', $demandas[0]->responsavel))->assertOk();
    }

    public function test_formularios_carregados_no_modal_nao_incluem_o_layout(): void
    {
        $this->autenticarComoUsuario();

        $this->get(route('demandas.create'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSee('Nova demanda')
            ->assertDontSee('<html', false);
    }

    public function test_usuario_comum_nao_ve_menus_administrativos(): void
    {
        $this->autenticarComoUsuario();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('empresas.index'))
            ->assertDontSee(route('usuarios.index'));
    }

    public function test_tela_de_login_renderiza_para_visitantes(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Acesse o gerenciador de demandas.');
    }

    public function test_menu_lateral_e_recolhivel_e_nao_tem_seletor_de_empresa(): void
    {
        $this->autenticarComoUsuario();

        $this->get(route('dashboard'))->assertOk()
            ->assertSee('data-recolher-menu', false)
            ->assertSee("localStorage.getItem('menu-recolhido')", false)
            ->assertDontSee('id="empresa-selecionada"', false);
    }
}
