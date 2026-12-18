<?php

namespace Tests\Feature;

use App\Enums\PrioridadeDemanda;
use App\Enums\StatusDemanda;
use App\Models\Demanda;
use App\Models\Empresa;
use App\Models\Usuario;
use App\Models\VisaoDeTabela;
use App\Services\Documentacao\SanitizadorDeConteudo;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Testes transversais de segurança: autenticação das rotas, autorização, IDOR, SQL Injection,
 * XSS, CSRF, uploads, campos protegidos, limite de requisições e registro de eventos.
 */
class SegurancaGeralTest extends TestCase
{
    use RefreshDatabase;

    /** Rotas que existem para visitantes (login, segunda etapa do login e verificação de saúde). */
    private const ROTAS_PUBLICAS = ['login', 'login.entrar', 'login.dois-fatores', 'login.dois-fatores.confirmar'];

    // ---------------------------------------------------------------- autenticação das rotas

    public function test_toda_rota_exige_login_exceto_as_publicas(): void
    {
        foreach (Route::getRoutes() as $rota) {
            $nome = (string) $rota->getName();
            if (in_array($nome, self::ROTAS_PUBLICAS, true) || $rota->uri() === 'up' || str_starts_with($rota->uri(), 'storage/')) {
                continue;
            }

            $this->assertContains('auth', $rota->gatherMiddleware(), "A rota {$rota->uri()} ({$nome}) deveria exigir login.");
        }
    }

    public function test_visitante_e_redirecionado_ao_login_em_telas_e_operacoes(): void
    {
        foreach (['dashboard', 'usuarios.index', 'empresas.index', 'cofre.index', 'demandas.index', 'documentacao.visao-geral'] as $nome) {
            $this->get(route($nome))->assertRedirect(route('login'));
        }

        $this->post(route('empresas.store'), ['nome' => 'X'])->assertRedirect(route('login'));
        $this->delete(route('usuarios.destroy', 1))->assertRedirect(route('login'));
        $this->getJson(route('tabelas.dados', 'usuarios'))->assertUnauthorized();
        $this->postJson(route('cofre.revelar', 1))->assertUnauthorized();
    }

    public function test_disco_privado_nao_e_servido_por_rota_publica(): void
    {
        $this->assertFalse(config('filesystems.disks.local.serve'));
        $this->assertFalse(Route::has('storage.local'));
        $this->get('/storage/demandas/1/arquivo.png')->assertNotFound();
    }

    // ---------------------------------------------------------------- autorização

    public function test_usuario_comum_nao_descobre_emails_nem_empresas_por_validacao(): void
    {
        $this->autenticarComoUsuario();
        $existente = Usuario::factory()->create(['email' => 'alguem@exemplo.com']);

        // A autorização vem antes da validação: nenhuma mensagem sobre "e-mail já cadastrado".
        $this->post(route('usuarios.store'), ['nome' => 'A', 'email' => $existente->email])
            ->assertForbidden();
        $this->post(route('empresas.store'), ['nome' => Empresa::factory()->create()->nome])
            ->assertForbidden();
    }

    public function test_usuario_comum_nao_acessa_areas_administrativas(): void
    {
        $this->autenticarComoUsuario();
        $outro = Usuario::factory()->create();
        $empresa = Empresa::factory()->create();

        $this->get(route('usuarios.index'))->assertForbidden();
        $this->get(route('usuarios.create'))->assertForbidden();
        $this->post(route('usuarios.store'), ['nome' => 'A'])->assertForbidden();
        $this->put(route('usuarios.update', $outro), ['nome' => 'Novo'])->assertForbidden();
        $this->delete(route('usuarios.destroy', $outro))->assertForbidden();
        $this->get(route('empresas.index'))->assertForbidden();
        $this->post(route('empresas.store'), ['nome' => 'Nova'])->assertForbidden();
        $this->delete(route('empresas.destroy', $empresa))->assertForbidden();
        $this->getJson(route('tabelas.dados', 'usuarios'))->assertForbidden();
        $this->getJson(route('tabelas.dados', 'empresas'))->assertForbidden();
    }

    public function test_usuario_comum_nao_se_promove_a_administrador(): void
    {
        $usuario = $this->autenticarComoUsuario();

        $this->put(route('usuarios.update', $usuario), [
            'nome' => $usuario->nome,
            'email' => $usuario->email,
            'administrador' => true,
            'ativo' => true,
        ])->assertForbidden();

        $this->assertFalse($usuario->fresh()->administrador);
    }

    public function test_usuario_sem_permissao_nao_acessa_modulos_da_documentacao_e_do_cofre(): void
    {
        $this->autenticarComoUsuario()->permissoes()->delete();

        $this->get(route('cofre.index'))->assertForbidden();
        $this->getJson(route('tabelas.dados', 'cofre'))->assertForbidden();
        $this->getJson(route('tabelas.dados', 'registros-do-cofre'))->assertForbidden();
    }

    public function test_usuario_inativo_nao_entra_no_sistema(): void
    {
        $this->actingAs(Usuario::factory()->inativo()->create());

        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    // ---------------------------------------------------------------- IDOR

    public function test_visao_de_tabela_de_outro_usuario_nao_pode_ser_lida_alterada_nem_excluida(): void
    {
        $dono = Usuario::factory()->administrador()->create();
        $visao = new VisaoDeTabela(['tabela' => 'empresas', 'nome' => 'Minha', 'estado' => []]);
        $visao->usuario_id = $dono->id;
        $visao->save();

        $this->actingAs(Usuario::factory()->administrador()->create());

        $this->putJson(route('tabelas.visoes.update', ['empresas', $visao]), ['nome' => 'Roubada'])->assertNotFound();
        $this->deleteJson(route('tabelas.visoes.destroy', ['empresas', $visao]))->assertNotFound();
        $this->assertSame('Minha', $visao->fresh()->nome);
    }

    public function test_demanda_de_empresa_sem_acesso_responde_404_em_todas_as_operacoes(): void
    {
        $permitida = Empresa::factory()->create();
        $demanda = Demanda::factory()->create();
        $this->actingAs(Usuario::factory()->comAcessoSomenteA([$permitida])->create());

        $this->get(route('demandas.show', $demanda))->assertNotFound();
        $this->get(route('demandas.edit', $demanda))->assertNotFound();
        $this->put(route('demandas.update', $demanda), ['titulo' => 'x'])->assertNotFound();
        $this->patch(route('demandas.concluir', $demanda))->assertNotFound();
        $this->delete(route('demandas.destroy', $demanda))->assertNotFound();
        $this->assertDatabaseHas('demandas', ['id' => $demanda->id]);
    }

    // ---------------------------------------------------------------- SQL Injection

    public function test_parametros_maliciosos_nas_tabelas_nao_viram_sql(): void
    {
        $this->actingAs(Usuario::factory()->administrador()->create());
        Usuario::factory()->count(3)->create();

        $ataques = [
            ['ordenar' => 'nome; DROP TABLE usuarios;--'],
            ['ordenar' => 'id desc, (SELECT SLEEP(5))'],
            ['direcao' => 'asc; DROP TABLE usuarios'],
            ['busca' => "' OR '1'='1' -- "],
            ['busca' => '%\\_%'],
            ['f' => ['nome' => "' OR 1=1 --"]],
            ['f' => ["nome') OR 1=1 --" => 'x']],
            ['f' => ['nome' => ['0' => "x' UNION SELECT senha FROM usuarios --"]]],
            ['por_pagina' => '1; DROP TABLE usuarios'],
            ['pagina' => '1 OR 1=1'],
        ];

        foreach (['usuarios', 'empresas', 'historico', 'documentos'] as $tabela) {
            foreach ($ataques as $parametros) {
                $resposta = $this->getJson(route('tabelas.dados', $tabela).'?'.http_build_query($parametros));
                $this->assertContains($resposta->getStatusCode(), [200, 422], "Tabela {$tabela} com ".json_encode($parametros));
            }
        }

        $this->assertTrue(Schema::hasTable('usuarios'));
        $this->assertSame(4, Usuario::query()->count());
    }

    public function test_busca_com_aspas_nao_vaza_nem_quebra_a_listagem_de_demandas(): void
    {
        $this->autenticarComoUsuario();
        Demanda::factory()->create(['titulo' => 'Relatório de vendas']);

        $this->get(route('demandas.index', ['busca' => "x' OR '1'='1"]))->assertOk()->assertDontSee('Relatório de vendas');
        $this->get(route('demandas.index', ['ordenar' => 'id; DROP TABLE demandas']))->assertSessionHasErrors('ordenar');
        $this->assertTrue(Schema::hasTable('demandas'));
    }

    // ---------------------------------------------------------------- XSS

    public function test_titulo_com_script_e_exibido_escapado(): void
    {
        $this->autenticarComoUsuario();
        $demanda = Demanda::factory()->create([
            'titulo' => '<script>alert("xss")</script>',
            'descricao' => '<img src=x onerror=alert(1)>',
        ]);

        $resposta = $this->get(route('demandas.show', $demanda), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();

        $resposta->assertDontSee('<script>alert("xss")</script>', false);
        $resposta->assertDontSee('<img src=x onerror=alert(1)>', false);
        $resposta->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);
    }

    public function test_definicao_da_tabela_nao_permite_fechar_a_tag_script(): void
    {
        $this->actingAs(Usuario::factory()->administrador()->create());
        Empresa::factory()->create(['nome' => '</script><script>alert(1)</script>']);

        $conteudo = $this->get(route('empresas.index'))->assertOk()->getContent();

        $this->assertStringNotContainsString('</script><script>alert(1)', $conteudo);
    }

    public function test_html_do_editor_e_higienizado(): void
    {
        $limpo = app(SanitizadorDeConteudo::class)->higienizar(
            '<p onclick="x()">Texto</p><script>alert(1)</script><a href="javascript:alert(1)">link</a><iframe src="https://exemplo.com"></iframe><img src="x" onerror="alert(1)">'
        );

        $this->assertStringContainsString('Texto', $limpo);
        $this->assertStringNotContainsString('<script', $limpo);
        $this->assertStringNotContainsString('onclick', $limpo);
        $this->assertStringNotContainsString('javascript:', $limpo);
        $this->assertStringNotContainsString('<iframe', $limpo);
        $this->assertStringNotContainsString('onerror', $limpo);
    }

    // ---------------------------------------------------------------- CSRF

    public function test_requisicoes_de_escrita_sem_token_csrf_sao_recusadas(): void
    {
        // Nos testes o Laravel dispensa o token; aqui a verificação é ligada de verdade.
        $this->app->bind(PreventRequestForgery::class, ComVerificacaoDeCsrf::class);
        $this->actingAs(Usuario::factory()->administrador()->create());
        $empresa = Empresa::factory()->create();

        $this->post(route('empresas.store'), ['nome' => 'Sem token'])->assertStatus(419);
        $this->delete(route('empresas.destroy', $empresa))->assertStatus(419);
        $this->post(route('logout'))->assertStatus(419);

        $this->assertDatabaseMissing('empresas', ['nome' => 'Sem token']);
        $this->assertDatabaseHas('empresas', ['id' => $empresa->id]);
    }

    public function test_nenhuma_rota_get_altera_dados(): void
    {
        foreach (Route::getRoutes() as $rota) {
            if (! in_array('GET', $rota->methods(), true)) {
                continue;
            }

            $this->assertDoesNotMatchRegularExpression(
                '#/(excluir|apagar|deletar|remover|destroy|delete)(/|$)#i',
                $rota->uri(),
                "A rota GET {$rota->uri()} parece alterar dados.",
            );
        }
    }

    // ---------------------------------------------------------------- uploads

    public function test_arquivo_executavel_disfarcado_de_imagem_e_recusado(): void
    {
        Storage::fake('local');
        $this->autenticarComoUsuario();

        $this->postJson(route('demandas.store'), [
            'titulo' => 'Anexo suspeito',
            'empresa_id' => Empresa::factory()->create()->id,
            'responsavel_id' => Usuario::factory()->create()->id,
            'tipo' => 'correcao',
            'modulo' => 'Vendas',
            'status' => StatusDemanda::AFazer->value,
            'prioridade' => PrioridadeDemanda::Media->value,
            'imagens' => [
                UploadedFile::fake()->createWithContent('shell.php', '<?php system($_GET["c"]);'),
                UploadedFile::fake()->createWithContent('imagem.png', '<?php system($_GET["c"]);'),
                UploadedFile::fake()->createWithContent('../../../evil.png', 'GIF89a<?php echo 1;'),
            ],
        ])->assertUnprocessable();

        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertDatabaseCount('demandas', 0);
    }

    // ---------------------------------------------------------------- campos protegidos

    public function test_campos_protegidos_da_demanda_sao_ignorados_na_criacao(): void
    {
        $usuario = $this->autenticarComoUsuario();

        $this->post(route('demandas.store'), [
            'titulo' => 'Com campos extras',
            'empresa_id' => Empresa::factory()->create()->id,
            'responsavel_id' => $usuario->id,
            'tipo' => 'correcao',
            'modulo' => 'Vendas',
            'status' => StatusDemanda::AFazer->value,
            'prioridade' => PrioridadeDemanda::Media->value,
            'id' => 999999,
            'concluida_em' => now()->toDateTimeString(),
            'criado_em' => '2000-01-01 00:00:00',
        ]);

        $demanda = Demanda::query()->where('titulo', 'Com campos extras')->firstOrFail();
        $this->assertNotSame(999999, $demanda->id);
        $this->assertNull($demanda->concluida_em);
        $this->assertGreaterThan(2000, $demanda->criado_em->year);
    }

    // ---------------------------------------------------------------- limites

    public function test_gravacoes_autenticadas_tem_limite_por_usuario(): void
    {
        $this->actingAs(Usuario::factory()->administrador()->create());

        for ($i = 0; $i < 120; $i++) {
            $this->patchJson(route('demandas.concluir', 999999))->assertNotFound();
        }

        $this->patchJson(route('demandas.concluir', 999999))->assertStatus(429);
        $this->get(route('dashboard'))->assertOk();
    }

    // ---------------------------------------------------------------- registro de eventos

    public function test_acesso_negado_e_registrado_sem_dados_sensiveis(): void
    {
        $usuario = $this->autenticarComoUsuario();
        Log::spy();

        $this->get(route('usuarios.index', ['senha' => 'segredo-na-url']))->assertForbidden();

        Log::shouldHaveReceived('warning')->withArgs(function (string $mensagem, array $contexto = []) use ($usuario) {
            return $mensagem === 'Acesso negado.'
                && $contexto['evento'] === 'acesso_negado'
                && $contexto['usuario_id'] === $usuario->id
                && $contexto['rota'] === 'usuarios.index'
                && ! str_contains(json_encode($contexto), 'segredo-na-url');
        })->once();
    }

    public function test_mudanca_de_perfil_e_de_permissoes_e_registrada(): void
    {
        $admin = Usuario::factory()->administrador()->create();
        $alvo = Usuario::factory()->create();
        $this->actingAs($admin);
        Log::spy();

        $this->put(route('usuarios.update', $alvo), [
            'nome' => $alvo->nome,
            'email' => $alvo->email,
            'ativo' => true,
            'administrador' => true,
            'acessa_todas_as_empresas' => true,
        ])->assertSessionHasNoErrors();

        Log::shouldHaveReceived('log')->withArgs(function (string $nivel, string $mensagem, array $contexto = []) use ($admin, $alvo) {
            return $nivel === 'warning'
                && $mensagem === 'Acesso de usuário alterado.'
                && $contexto['por'] === $admin->id
                && $contexto['usuario_id'] === $alvo->id
                && in_array('administrador', $contexto['campos'], true)
                && ! str_contains(json_encode($contexto), 'senha');
        })->once();
    }
}

/**
 * Verificação de CSRF que não se desliga durante os testes.
 */
class ComVerificacaoDeCsrf extends PreventRequestForgery
{
    protected function runningUnitTests(): bool
    {
        return false;
    }
}
