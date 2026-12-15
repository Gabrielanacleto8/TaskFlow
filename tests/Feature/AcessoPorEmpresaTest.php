<?php

namespace Tests\Feature;

use App\Enums\PrioridadeDemanda;
use App\Enums\StatusDemanda;
use App\Models\Demanda;
use App\Models\Empresa;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcessoPorEmpresaTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $alfa;

    private Empresa $beta;

    private Empresa $gama;

    protected function setUp(): void
    {
        parent::setUp();

        $this->alfa = Empresa::factory()->create(['nome' => 'Alfa']);
        $this->beta = Empresa::factory()->create(['nome' => 'Beta']);
        $this->gama = Empresa::factory()->create(['nome' => 'Gama']);

        Demanda::factory()->create(['titulo' => 'Da Alfa', 'empresa_id' => $this->alfa->id]);
        Demanda::factory()->create(['titulo' => 'Da Beta', 'empresa_id' => $this->beta->id]);
        Demanda::factory()->create(['titulo' => 'Da Gama', 'empresa_id' => $this->gama->id]);
    }

    private function autenticarComAcessoA(Empresa ...$empresas): Usuario
    {
        $usuario = Usuario::factory()->comAcessoSomenteA($empresas)->create();
        $this->actingAs($usuario);

        return $usuario;
    }

    /**
     * @return array<int, string>
     */
    private function titulosDaTabela(array $filtros = []): array
    {
        return collect($this->get(route('demandas.index', $filtros))->assertOk()->viewData('demandas')->items())
            ->pluck('titulo')->sort()->values()->all();
    }

    public function test_usuario_ve_somente_demandas_das_empresas_liberadas(): void
    {
        $this->autenticarComAcessoA($this->alfa, $this->beta);

        $this->assertSame(['Da Alfa', 'Da Beta'], $this->titulosDaTabela());
        // Nem pelo filtro da URL é possível alcançar outra empresa.
        $this->assertSame([], $this->titulosDaTabela(['empresa_id' => [$this->gama->id]]));

        $quadro = $this->get(route('demandas.kanban'))->assertOk();
        $quadro->assertSee('Da Alfa')->assertDontSee('Da Gama');

        $this->assertSame(2, $this->get(route('dashboard'))->assertOk()->viewData('totalDeDemandas'));
    }

    public function test_demanda_de_empresa_sem_acesso_nao_e_encontrada(): void
    {
        $this->autenticarComAcessoA($this->alfa);
        $daGama = Demanda::withoutGlobalScopes()->where('titulo', 'Da Gama')->sole();

        $this->get(route('demandas.show', $daGama))->assertNotFound();
        $this->patchJson(route('demandas.concluir', $daGama))->assertNotFound();

        // Em lote, demandas de empresas sem acesso são simplesmente ignoradas.
        $this->patchJson(route('demandas.finalizar-em-lote'), ['ids' => [$daGama->id]])->assertJson(['finalizadas' => 0]);
        $this->assertFalse($daGama->fresh()->status->estaConcluida());
    }

    public function test_administrador_e_usuario_com_acesso_total_veem_todas(): void
    {
        $this->autenticarComoAdministrador();
        $this->assertCount(3, $this->titulosDaTabela());

        $this->actingAs(Usuario::factory()->create(['acessa_todas_as_empresas' => true]));
        $this->assertCount(3, $this->titulosDaTabela());
    }

    public function test_nao_cria_demanda_em_empresa_sem_acesso_nem_para_responsavel_sem_acesso(): void
    {
        $usuario = $this->autenticarComAcessoA($this->alfa);
        $semAcessoNaAlfa = Usuario::factory()->comAcessoSomenteA([$this->beta])->create(['nome' => 'Davi']);

        $dados = [
            'titulo' => 'Nova', 'tipo' => 'melhoria', 'modulo' => 'Financeiro', 'status' => StatusDemanda::AFazer->value,
            'prioridade' => PrioridadeDemanda::Media->value, 'responsavel_id' => $usuario->id,
        ];

        $this->postJson(route('demandas.store'), [...$dados, 'empresa_id' => $this->gama->id])
            ->assertJsonValidationErrors(['empresa_id' => 'Você não tem acesso a esta empresa.']);

        $this->postJson(route('demandas.store'), [...$dados, 'empresa_id' => $this->alfa->id, 'responsavel_id' => $semAcessoNaAlfa->id])
            ->assertJsonValidationErrors('responsavel_id');

        $this->postJson(route('demandas.store'), [...$dados, 'empresa_id' => $this->alfa->id])->assertOk();
    }

    public function test_administrador_define_as_empresas_do_usuario(): void
    {
        $this->autenticarComoAdministrador();

        $this->postJson(route('usuarios.store'), [
            'nome' => 'Elisa', 'email' => 'elisa@exemplo.com', 'senha' => 'senha-forte-123',
            'senha_confirmation' => 'senha-forte-123', 'ativo' => '1',
            'empresas' => [$this->alfa->id, $this->gama->id],
        ])->assertOk();

        $elisa = Usuario::where('email', 'elisa@exemplo.com')->sole();
        $this->assertFalse($elisa->acessa_todas_as_empresas);
        $this->assertEqualsCanonicalizing([$this->alfa->id, $this->gama->id], $elisa->empresas()->pluck('empresas.id')->all());

        // Com "todas as empresas", os vínculos individuais deixam de ser necessários.
        $this->putJson(route('usuarios.update', $elisa), [
            'nome' => 'Elisa', 'email' => 'elisa@exemplo.com', 'ativo' => '1',
            'acessa_todas_as_empresas' => '1', 'empresas' => [$this->alfa->id],
        ])->assertOk();

        $this->assertTrue($elisa->refresh()->acessa_todas_as_empresas);
        $this->assertSame(0, $elisa->empresas()->count());
    }
}
