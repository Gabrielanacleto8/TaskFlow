<?php

namespace Tests\Feature;

use App\Enums\AcaoCofre;
use App\Enums\PermissaoDocumentacao as Permissao;
use App\Models\Credencial;
use App\Models\Empresa;
use App\Models\RegistroCofre;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

class CofreDeSenhasTest extends TestCase
{
    use RefreshDatabase;

    private function usuarioDoCofre(bool $gerencia = false, ?iterable $empresas = null): Usuario
    {
        $fabrica = Usuario::factory();
        if ($empresas !== null) {
            $fabrica = $fabrica->comAcessoSomenteA($empresas);
        }

        $usuario = $fabrica->create();
        $usuario->definirPermissoesDoCofre($gerencia ? [Permissao::GerenciarCofre->value] : [Permissao::AcessarCofre->value]);

        return $usuario->fresh();
    }

    public function test_segredos_ficam_criptografados_no_banco(): void
    {
        $this->actingAs($this->usuarioDoCofre());

        $this->postJson(route('cofre.store'), [
            'titulo' => 'Servidor de produção',
            'tipo' => 'servidor',
            'usuario' => 'root',
            'senha' => '  S3nh@ com espaços  ',
            'anotacoes' => 'Porta 2222',
        ])->assertOk();

        $linha = DB::table('credenciais')->sole();
        foreach (['root', 'S3nh@', 'Porta 2222'] as $textoAberto) {
            $this->assertStringNotContainsString($textoAberto, $linha->usuario.$linha->senha.$linha->anotacoes);
        }

        // A senha é guardada exatamente como digitada (sem trim).
        $this->assertSame('  S3nh@ com espaços  ', Credencial::sole()->senha);
        $this->assertNotNull(Credencial::sole()->senha_alterada_em);
    }

    public function test_listagem_detalhes_e_formulario_nao_trazem_os_segredos(): void
    {
        $usuario = $this->usuarioDoCofre();
        $credencial = Credencial::factory()->de($usuario)->create(['usuario' => 'login-secreto', 'senha' => 'senha-secreta-123', 'anotacoes' => 'nota-secreta']);
        $this->actingAs($usuario);

        foreach ([route('cofre.index'), route('cofre.show', $credencial), route('cofre.edit', $credencial)] as $url) {
            $this->get($url)->assertOk()
                ->assertDontSee('login-secreto')
                ->assertDontSee('senha-secreta-123')
                ->assertDontSee('nota-secreta')
                ->assertHeader('Cache-Control', 'no-store, private');
        }

        $this->assertArrayNotHasKey('senha', $credencial->toArray());
    }

    public function test_revelar_entrega_o_valor_e_registra_o_acesso(): void
    {
        $usuario = $this->usuarioDoCofre();
        $credencial = Credencial::factory()->de($usuario)->create(['senha' => 'abc-123']);
        $this->actingAs($usuario);

        $this->postJson(route('cofre.revelar', $credencial), ['campo' => 'senha', 'acao' => 'revelar'])
            ->assertOk()->assertExactJson(['valor' => 'abc-123'])
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->postJson(route('cofre.revelar', $credencial), ['campo' => 'senha', 'acao' => 'copiar'])->assertOk();

        $this->assertSame(
            [AcaoCofre::Revelou, AcaoCofre::Copiou],
            RegistroCofre::query()->orderBy('id')->get()->pluck('acao')->all(),
        );
        $this->assertSame($usuario->id, RegistroCofre::first()->usuario_id);

        $this->postJson(route('cofre.revelar', $credencial), ['campo' => 'dono_id', 'acao' => 'revelar'])->assertJsonValidationErrors('campo');
        $this->get(route('cofre.revelar', $credencial))->assertMethodNotAllowed();
    }

    public function test_credencial_privada_so_e_vista_pelo_dono_nem_por_administrador(): void
    {
        $dono = $this->usuarioDoCofre(gerencia: true);
        $credencial = Credencial::factory()->de($dono)->create(['titulo' => 'Meu banco']);

        foreach ([$this->usuarioDoCofre(gerencia: true), Usuario::factory()->administrador()->create()] as $outro) {
            $this->actingAs($outro);
            $this->get(route('cofre.index'))->assertOk()->assertDontSee('Meu banco');
            $this->get(route('cofre.show', $credencial))->assertForbidden();
            $this->postJson(route('cofre.revelar', $credencial), ['campo' => 'senha', 'acao' => 'revelar'])->assertForbidden();
            $this->putJson(route('cofre.update', $credencial), ['titulo' => 'x', 'tipo' => 'outro'])->assertForbidden();
            $this->deleteJson(route('cofre.destroy', $credencial))->assertForbidden();
        }

        $this->assertSame(0, RegistroCofre::count());
    }

    public function test_credencial_de_empresa_segue_o_acesso_a_empresa(): void
    {
        [$empresaA, $empresaB] = Empresa::factory()->count(2)->create();
        $credencial = Credencial::factory()->daEmpresa($empresaA)->create(['titulo' => 'ERP do cliente A']);

        $comAcesso = $this->usuarioDoCofre(empresas: [$empresaA]);
        $this->actingAs($comAcesso);
        $this->get(route('cofre.index'))->assertSee('ERP do cliente A');
        $this->postJson(route('cofre.revelar', $credencial), ['campo' => 'senha', 'acao' => 'revelar'])->assertOk();
        // Só acessar não basta para editar credenciais compartilhadas.
        $this->putJson(route('cofre.update', $credencial), ['titulo' => 'x', 'tipo' => 'outro'])->assertForbidden();

        $semAcesso = $this->usuarioDoCofre(gerencia: true, empresas: [$empresaB]);
        $this->actingAs($semAcesso);
        $this->get(route('cofre.index'))->assertDontSee('ERP do cliente A');
        $this->postJson(route('cofre.revelar', $credencial), ['campo' => 'senha', 'acao' => 'revelar'])->assertForbidden();
    }

    public function test_sem_permissao_do_cofre_nao_acessa_nada(): void
    {
        $credencial = Credencial::factory()->daEmpresa()->create();
        $this->autenticarComoUsuario();

        $this->get(route('cofre.index'))->assertForbidden();
        $this->get(route('cofre.create'))->assertForbidden();
        $this->postJson(route('cofre.store'), ['titulo' => 'x', 'tipo' => 'outro', 'senha' => 'y'])->assertForbidden();
        $this->postJson(route('cofre.revelar', $credencial), ['campo' => 'senha', 'acao' => 'revelar'])->assertForbidden();
        $this->get(route('cofre.registros'))->assertForbidden();
    }

    public function test_so_quem_gerencia_cria_credencial_de_empresa_que_acessa(): void
    {
        [$empresa, $outra] = Empresa::factory()->count(2)->create();

        $this->actingAs($this->usuarioDoCofre(empresas: [$empresa]));
        $this->postJson(route('cofre.store'), ['titulo' => 'x', 'tipo' => 'outro', 'senha' => 'y', 'empresa_id' => $empresa->id])
            ->assertJsonValidationErrors('empresa_id');

        $this->actingAs($this->usuarioDoCofre(gerencia: true, empresas: [$empresa]));
        $this->postJson(route('cofre.store'), ['titulo' => 'x', 'tipo' => 'outro', 'senha' => 'y', 'empresa_id' => $outra->id])
            ->assertJsonValidationErrors('empresa_id');
        $this->postJson(route('cofre.store'), ['titulo' => 'Compartilhada', 'tipo' => 'outro', 'senha' => 'y', 'empresa_id' => $empresa->id])
            ->assertOk();

        $this->assertSame($empresa->id, Credencial::sole()->empresa_id);
    }

    public function test_edicao_mantem_segredos_em_branco_e_apaga_os_marcados(): void
    {
        $usuario = $this->usuarioDoCofre();
        $credencial = Credencial::factory()->de($usuario)->create(['usuario' => 'admin', 'senha' => 'antiga', 'anotacoes' => 'nota']);
        $this->actingAs($usuario);

        $this->putJson(route('cofre.update', $credencial), [
            'titulo' => 'Novo título', 'tipo' => 'sistema', 'usuario' => '', 'senha' => '', 'limpar' => ['anotacoes'],
        ])->assertOk();

        $credencial->refresh();
        $this->assertSame('Novo título', $credencial->titulo);
        $this->assertSame('admin', $credencial->usuario);
        $this->assertSame('antiga', $credencial->senha);
        $this->assertNull($credencial->anotacoes);

        $this->putJson(route('cofre.update', $credencial), ['titulo' => 'Novo título', 'tipo' => 'sistema', 'senha' => 'nova'])->assertOk();
        $this->assertSame('nova', $credencial->fresh()->senha);
        $this->assertSame(2, RegistroCofre::where('acao', AcaoCofre::Editou)->count());
    }

    public function test_cadastro_exige_algum_segredo(): void
    {
        $this->actingAs($this->usuarioDoCofre());

        $this->postJson(route('cofre.store'), ['titulo' => 'Vazia', 'tipo' => 'outro'])->assertJsonValidationErrors('senha');
    }

    public function test_exclusao_mantem_o_registro_com_o_titulo(): void
    {
        $usuario = $this->usuarioDoCofre();
        $credencial = Credencial::factory()->de($usuario)->create(['titulo' => 'Wi-Fi do escritório']);
        $this->actingAs($usuario);

        $this->deleteJson(route('cofre.destroy', $credencial))->assertOk();

        $this->assertModelMissing($credencial);
        $registro = RegistroCofre::sole();
        $this->assertSame(AcaoCofre::Excluiu, $registro->acao);
        $this->assertSame('Wi-Fi do escritório', $registro->titulo_da_credencial);
        $this->assertNull($registro->credencial_id);
    }

    public function test_registros_nao_podem_ser_alterados_nem_excluidos(): void
    {
        $usuario = $this->usuarioDoCofre();
        $credencial = Credencial::factory()->de($usuario)->create();
        $this->actingAs($usuario);
        $this->postJson(route('cofre.revelar', $credencial), ['campo' => 'senha', 'acao' => 'revelar']);
        $registro = RegistroCofre::sole();

        $this->expectException(LogicException::class);
        $registro->update(['acao' => AcaoCofre::Criou]);
    }

    public function test_registro_geral_e_so_de_administrador_e_omite_privadas(): void
    {
        $dono = $this->usuarioDoCofre(gerencia: true);
        $privada = Credencial::factory()->de($dono)->create(['titulo' => 'Conta pessoal']);
        $compartilhada = Credencial::factory()->daEmpresa()->create(['titulo' => 'Firewall do cliente']);
        $this->actingAs($dono);
        $this->postJson(route('cofre.revelar', $privada), ['campo' => 'senha', 'acao' => 'revelar']);
        $this->postJson(route('cofre.revelar', $compartilhada), ['campo' => 'senha', 'acao' => 'revelar']);
        $this->get(route('cofre.registros'))->assertForbidden();

        $this->autenticarComoAdministrador();
        $this->get(route('cofre.registros'))->assertOk()->assertSee('Firewall do cliente')->assertDontSee('Conta pessoal');
    }

    public function test_cadastro_de_usuario_define_as_permissoes_do_cofre(): void
    {
        $this->autenticarComoAdministrador();
        $usuario = Usuario::factory()->create();
        $usuario->definirPermissoes([Permissao::VisualizarDocumentos->value]);

        $this->putJson(route('usuarios.update', $usuario), [
            'nome' => $usuario->nome, 'email' => $usuario->email, 'ativo' => '1', 'cofre' => ['gerenciar_cofre'],
        ])->assertOk();

        $permissoes = $usuario->fresh()->permissoesDeDocumentacao();
        sort($permissoes);
        $this->assertSame(['acessar_cofre', 'gerenciar_cofre', 'visualizar_documentos'], $permissoes);

        $this->putJson(route('usuarios.update', $usuario), ['nome' => $usuario->nome, 'email' => $usuario->email, 'ativo' => '1'])->assertOk();
        $this->assertSame(['visualizar_documentos'], $usuario->fresh()->permissoesDeDocumentacao());
    }

    public function test_endereco_so_vira_link_quando_e_http(): void
    {
        $usuario = $this->usuarioDoCofre();
        $this->actingAs($usuario);

        $perigosa = Credencial::factory()->de($usuario)->create(['endereco' => 'javascript:alert(1)']);
        $this->get(route('cofre.show', $perigosa))->assertDontSee('href="javascript:alert(1)"', false);

        $segura = Credencial::factory()->de($usuario)->create(['endereco' => 'https://exemplo.com']);
        $this->get(route('cofre.show', $segura))->assertSee('href="https://exemplo.com"', false);
    }
}
