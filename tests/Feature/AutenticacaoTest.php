<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutenticacaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitante_e_redirecionado_para_o_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('demandas.kanban'))->assertRedirect(route('login'));
        $this->patchJson('/demandas/1/status', ['status' => 'concluida'])->assertUnauthorized();
    }

    public function test_usuario_ativo_consegue_entrar_com_credenciais_validas(): void
    {
        $usuario = Usuario::factory()->create(['senha' => 'senha-correta-123']);

        $this->post(route('login.entrar'), ['email' => $usuario->email, 'senha' => 'senha-correta-123'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($usuario);
    }

    public function test_senha_incorreta_nao_autentica(): void
    {
        $usuario = Usuario::factory()->create(['senha' => 'senha-correta-123']);

        $this->post(route('login.entrar'), ['email' => $usuario->email, 'senha' => 'senha-errada'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_usuario_inativo_nao_consegue_entrar(): void
    {
        $usuario = Usuario::factory()->inativo()->create(['senha' => 'senha-correta-123']);

        $this->post(route('login.entrar'), ['email' => $usuario->email, 'senha' => 'senha-correta-123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_usuario_inativado_durante_a_sessao_e_desconectado(): void
    {
        $usuario = Usuario::factory()->inativo()->create();

        $this->actingAs($usuario)->get(route('dashboard'))->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_senha_e_armazenada_com_hash(): void
    {
        $usuario = Usuario::factory()->create(['senha' => 'senha-em-texto-puro']);

        $this->assertNotSame('senha-em-texto-puro', $usuario->getAuthPassword());
        $this->assertTrue(password_verify('senha-em-texto-puro', $usuario->getAuthPassword()));
    }

    public function test_usuario_consegue_sair(): void
    {
        $this->autenticarComoUsuario();

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
