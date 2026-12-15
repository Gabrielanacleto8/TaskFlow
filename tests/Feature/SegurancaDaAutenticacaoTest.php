<?php

namespace Tests\Feature;

use App\Models\Usuario;
use App\Services\Autenticacao\AutenticadorTotp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SegurancaDaAutenticacaoTest extends TestCase
{
    use RefreshDatabase;

    private function entrar(string $email, string $senha, string $ip = '10.0.0.1')
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post(route('login.entrar'), ['email' => $email, 'senha' => $senha]);
    }

    private function ativarDoisFatores(Usuario $usuario): string
    {
        $totp = app(AutenticadorTotp::class);
        $segredo = $totp->gerarSegredo();
        $usuario->forceFill(['dois_fatores_segredo' => $segredo, 'dois_fatores_confirmado_em' => now()])->save();

        return $segredo;
    }

    // ---------- Força bruta ----------

    public function test_conta_e_bloqueada_apos_tentativas_erradas_mesmo_vindo_de_ips_diferentes(): void
    {
        $usuario = Usuario::factory()->create(['senha' => 'senha-correta-123']);

        for ($i = 1; $i <= 20; $i++) {
            $this->entrar($usuario->email, 'errada', '10.0.1.'.$i)->assertSessionHasErrors('email');
        }

        // Mesmo com a senha certa, a conta fica bloqueada durante a janela.
        $this->entrar($usuario->email, 'senha-correta-123', '10.0.2.1')->assertSessionHasErrors(['email' => 'Muitas tentativas de acesso. Tente novamente em 15 minuto(s).']);
        $this->assertGuest();
    }

    public function test_conta_e_ip_sao_bloqueados_apos_cinco_erros(): void
    {
        $usuario = Usuario::factory()->create(['senha' => 'senha-correta-123']);

        for ($i = 0; $i < 5; $i++) {
            $this->entrar($usuario->email, 'errada');
        }

        $this->entrar($usuario->email, 'senha-correta-123')->assertSessionHasErrors(['email' => 'Muitas tentativas de acesso. Tente novamente em 15 minuto(s).']);
        $this->assertGuest();

        // Requisições JSON recebem 429.
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
            ->postJson(route('login.entrar'), ['email' => $usuario->email, 'senha' => 'senha-correta-123'])
            ->assertStatus(429);

        // Outro IP ainda consegue entrar (o bloqueio por conta é mais alto).
        $this->entrar($usuario->email, 'senha-correta-123', '10.9.9.9')->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($usuario);
    }

    // ---------- Sessões ----------

    public function test_rotas_autenticadas_usam_auth_session(): void
    {
        $middlewares = app('router')->getRoutes()->getByName('dashboard')->gatherMiddleware();

        $this->assertContains('auth.session', $middlewares);
    }

    public function test_troca_de_senha_derruba_a_sessao_do_usuario(): void
    {
        $usuario = Usuario::factory()->create(['senha' => 'senha-antiga-123']);

        // Sessão aberta antes da troca (o middleware grava o hash da senha na sessão).
        $this->actingAs($usuario)->get(route('dashboard'))->assertOk();
        $hashNaSessao = session('password_hash_web');
        $this->assertNotNull($hashNaSessao);

        $usuario->update(['senha' => 'senha-nova-456789']);

        // Mesma sessão, senha nova: o usuário é desconectado.
        $this->withSession(['password_hash_web' => $hashNaSessao])
            ->actingAs($usuario->fresh())
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_administrador_troca_senha_e_o_manter_conectado_e_invalidado(): void
    {
        $admin = Usuario::factory()->administrador()->create();
        $usuario = Usuario::factory()->create();
        $tokenAntigo = $usuario->getRememberToken();

        $this->actingAs($admin)->putJson(route('usuarios.update', $usuario), [
            'nome' => $usuario->nome, 'email' => $usuario->email, 'senha' => 'NovaSenhaForte2026', 'senha_confirmation' => 'NovaSenhaForte2026',
            'ativo' => 1, 'administrador' => 0, 'acessa_todas_as_empresas' => 1,
        ])->assertOk();

        $this->assertNotSame($tokenAntigo, $usuario->fresh()->getRememberToken());
        $this->assertTrue(Hash::check('NovaSenhaForte2026', $usuario->fresh()->senha));
    }

    // ---------- Política de senha ----------

    public function test_senha_curta_ou_so_com_letras_e_recusada(): void
    {
        $admin = Usuario::factory()->administrador()->create();
        $dados = ['nome' => 'X', 'email' => 'x@exemplo.com', 'ativo' => 1, 'administrador' => 0, 'acessa_todas_as_empresas' => 1];

        $this->actingAs($admin)->postJson(route('usuarios.store'), [...$dados, 'senha' => 'curta123', 'senha_confirmation' => 'curta123'])
            ->assertJsonValidationErrors('senha');
        $this->actingAs($admin)->postJson(route('usuarios.store'), [...$dados, 'senha' => 'somenteletrasaqui', 'senha_confirmation' => 'somenteletrasaqui'])
            ->assertJsonValidationErrors('senha');
        $this->actingAs($admin)->postJson(route('usuarios.store'), [...$dados, 'senha' => 'letras-e-numeros-1', 'senha_confirmation' => 'letras-e-numeros-1'])
            ->assertOk();
    }

    // ---------- Dois fatores ----------

    public function test_login_com_dois_fatores_exige_o_codigo(): void
    {
        $usuario = Usuario::factory()->create(['senha' => 'senha-correta-123']);
        $segredo = $this->ativarDoisFatores($usuario);

        $this->entrar($usuario->email, 'senha-correta-123')->assertRedirect(route('login.dois-fatores'));
        $this->assertGuest();
        $this->get(route('dashboard'))->assertRedirect(route('login'));

        $this->post(route('login.dois-fatores.confirmar'), ['codigo' => '000000'])->assertSessionHasErrors('codigo');
        $this->assertGuest();

        $codigo = app(AutenticadorTotp::class)->codigoAtual($segredo);
        $this->post(route('login.dois-fatores.confirmar'), ['codigo' => $codigo])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_codigo_de_dois_fatores_nao_pode_ser_reutilizado(): void
    {
        $usuario = Usuario::factory()->create();
        $segredo = $this->ativarDoisFatores($usuario);
        $totp = app(AutenticadorTotp::class);
        $codigo = $totp->codigoAtual($segredo);

        $this->assertTrue($totp->validarCodigoDoUsuario($usuario, $codigo));
        $this->assertFalse($totp->validarCodigoDoUsuario($usuario, $codigo));
    }

    public function test_codigo_de_recuperacao_vale_uma_vez(): void
    {
        $usuario = Usuario::factory()->create();
        $this->ativarDoisFatores($usuario);
        $totp = app(AutenticadorTotp::class);
        $codigos = $totp->gerarCodigosDeRecuperacao($usuario);

        $this->assertTrue($totp->validarCodigoDoUsuario($usuario, $codigos[0]));
        $this->assertFalse($totp->validarCodigoDoUsuario($usuario, $codigos[0]));
        $this->assertCount(7, $usuario->fresh()->dois_fatores_codigos_recuperacao);
    }

    public function test_desafio_sem_senha_previa_volta_ao_login(): void
    {
        $this->get(route('login.dois-fatores'))->assertRedirect(route('login'));
        $this->post(route('login.dois-fatores.confirmar'), ['codigo' => '123456'])->assertRedirect(route('login'));
    }

    public function test_usuario_ativa_dois_fatores_na_conta(): void
    {
        $usuario = Usuario::factory()->create();

        $this->actingAs($usuario)->get(route('conta.seguranca'))->assertOk()->assertSee('Chave');
        $segredo = session('dois_fatores.segredo_pendente');
        $this->assertNotNull($segredo);

        $this->actingAs($usuario)->post(route('conta.dois-fatores.ativar'), ['codigo' => '000000'])->assertSessionHasErrors('codigo');

        $this->actingAs($usuario)
            ->post(route('conta.dois-fatores.ativar'), ['codigo' => app(AutenticadorTotp::class)->codigoAtual($segredo)])
            ->assertRedirect(route('conta.seguranca'))
            ->assertSessionHas('codigos_recuperacao');

        $usuario->refresh();
        $this->assertTrue($usuario->temDoisFatoresAtivo());
        $this->assertSame($segredo, $usuario->dois_fatores_segredo);
        // O segredo fica criptografado no banco.
        $this->assertNotSame($segredo, $usuario->getRawOriginal('dois_fatores_segredo'));
    }

    public function test_desativar_dois_fatores_exige_a_senha(): void
    {
        $usuario = Usuario::factory()->create(['senha' => 'senha-correta-123']);
        $this->ativarDoisFatores($usuario);

        $this->actingAs($usuario)->delete(route('conta.dois-fatores.desativar'), ['senha_atual' => 'errada'])->assertSessionHasErrors('senha_atual');
        $this->assertTrue($usuario->fresh()->temDoisFatoresAtivo());

        $this->actingAs($usuario)->delete(route('conta.dois-fatores.desativar'), ['senha_atual' => 'senha-correta-123'])->assertRedirect();
        $this->assertFalse($usuario->fresh()->temDoisFatoresAtivo());
    }

    public function test_administrador_sem_dois_fatores_e_levado_a_configurar_quando_obrigatorio(): void
    {
        config(['taskflow.seguranca.dois_fatores_obrigatorio_para_administradores' => true]);
        $admin = Usuario::factory()->administrador()->create();

        $this->actingAs($admin)->get(route('dashboard'))->assertRedirect(route('conta.seguranca'));
        $this->actingAs($admin)->getJson(route('usuarios.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('conta.seguranca'))->assertOk();

        // Usuários comuns não são afetados.
        $this->actingAs(Usuario::factory()->create())->get(route('dashboard'))->assertOk();
    }

    public function test_administrador_redefine_dois_fatores_de_outro_usuario(): void
    {
        $admin = Usuario::factory()->administrador()->create();
        $usuario = Usuario::factory()->create();
        $this->ativarDoisFatores($usuario);

        $this->actingAs($admin)->putJson(route('usuarios.update', $usuario), [
            'nome' => $usuario->nome, 'email' => $usuario->email, 'ativo' => 1, 'administrador' => 0,
            'acessa_todas_as_empresas' => 1, 'redefinir_dois_fatores' => 1,
        ])->assertOk();

        $this->assertFalse($usuario->fresh()->temDoisFatoresAtivo());
    }

    // ---------- Cabeçalhos ----------

    public function test_respostas_trazem_cabecalhos_de_seguranca(): void
    {
        $resposta = $this->get(route('login'))->assertOk();

        $resposta->assertHeader('X-Frame-Options', 'DENY');
        $resposta->assertHeader('X-Content-Type-Options', 'nosniff');
        $resposta->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $csp = $resposta->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-([^']+)'/", $csp);

        // O único script inline (tema) leva o nonce da política.
        preg_match("/'nonce-([^']+)'/", $csp, $nonce);
        $resposta->assertSee('<script nonce="'.$nonce[1].'">', false);
    }
}
