<?php

namespace Tests\Feature;

use App\Models\Demanda;
use App\Models\Empresa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmpresaTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrador_cadastra_edita_e_exclui_empresa(): void
    {
        $this->autenticarComoAdministrador();

        $this->postJson(route('empresas.store'), ['nome' => 'Acme Ltda', 'ativo' => '1'])->assertOk();
        $empresa = Empresa::sole();
        $this->assertTrue($empresa->ativo);

        $this->putJson(route('empresas.update', $empresa), ['nome' => 'Acme S.A.'])->assertOk();
        $this->assertSame('Acme S.A.', $empresa->fresh()->nome);
        $this->assertFalse($empresa->fresh()->ativo, 'Checkbox desmarcado deve inativar a empresa.');

        $this->deleteJson(route('empresas.destroy', $empresa))->assertOk();
        $this->assertModelMissing($empresa);
    }

    public function test_nome_e_obrigatorio_e_unico(): void
    {
        $this->autenticarComoAdministrador();
        Empresa::factory()->create(['nome' => 'Duplicada']);

        $this->postJson(route('empresas.store'), ['nome' => ''])->assertJsonValidationErrors('nome');
        $this->postJson(route('empresas.store'), ['nome' => 'Duplicada'])->assertJsonValidationErrors('nome');
    }

    public function test_nao_exclui_empresa_com_demandas_vinculadas(): void
    {
        $this->autenticarComoAdministrador();
        $demanda = Demanda::factory()->create();

        $this->deleteJson(route('empresas.destroy', $demanda->empresa))
            ->assertUnprocessable()
            ->assertJsonFragment(['message' => 'Esta empresa possui demandas vinculadas. Transfira ou exclua as demandas antes, ou apenas inative a empresa.']);

        $this->assertModelExists($demanda->empresa);
    }

    public function test_usuario_comum_nao_acessa_cadastro_de_empresas(): void
    {
        $this->autenticarComoUsuario();
        $empresa = Empresa::factory()->create();

        $this->get(route('empresas.index'))->assertForbidden();
        $this->postJson(route('empresas.store'), ['nome' => 'Nova'])->assertForbidden();
        $this->putJson(route('empresas.update', $empresa), ['nome' => 'Outra'])->assertForbidden();
        $this->deleteJson(route('empresas.destroy', $empresa))->assertForbidden();
    }
}
