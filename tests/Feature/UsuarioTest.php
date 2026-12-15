<?php

namespace Tests\Feature;

use App\Models\Demanda;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UsuarioTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrador_cadastra_usuario_com_senha_criptografada(): void
    {
        $this->autenticarComoAdministrador();

        $this->postJson(route('usuarios.store'), [
            'nome' => 'Carla',
            'email' => 'CARLA@Exemplo.com',
            'senha' => 'senha-forte-123',
            'senha_confirmation' => 'senha-forte-123',
            'ativo' => '1',
        ])->assertOk();

        $usuario = Usuario::where('email', 'carla@exemplo.com')->sole();
        $this->assertTrue(Hash::check('senha-forte-123', $usuario->senha));
        $this->assertFalse($usuario->administrador);
    }

    public function test_senha_e_obrigatoria_no_cadastro_e_precisa_de_confirmacao(): void
    {
        $this->autenticarComoAdministrador();

        $this->postJson(route('usuarios.store'), ['nome' => 'X', 'email' => 'x@exemplo.com'])
            ->assertJsonValidationErrors('senha');

        $this->postJson(route('usuarios.store'), [
            'nome' => 'X', 'email' => 'x@exemplo.com', 'senha' => 'senha-forte-123', 'senha_confirmation' => 'diferente',
        ])->assertJsonValidationErrors('senha');
    }

    public function test_edicao_sem_senha_mantem_a_senha_atual(): void
    {
        $this->autenticarComoAdministrador();
        $usuario = Usuario::factory()->create(['senha' => 'senha-original-1']);

        $this->putJson(route('usuarios.update', $usuario), [
            'nome' => 'Nome novo', 'email' => $usuario->email, 'ativo' => '1',
        ])->assertOk();

        $usuario->refresh();
        $this->assertSame('Nome novo', $usuario->nome);
        $this->assertTrue(Hash::check('senha-original-1', $usuario->senha));
    }

    public function test_email_deve_ser_unico(): void
    {
        $this->autenticarComoAdministrador();
        Usuario::factory()->create(['email' => 'repetido@exemplo.com']);

        $this->postJson(route('usuarios.store'), [
            'nome' => 'Y', 'email' => 'repetido@exemplo.com', 'senha' => 'senha-forte-123', 'senha_confirmation' => 'senha-forte-123',
        ])->assertJsonValidationErrors('email');
    }

    public function test_administrador_nao_pode_se_inativar_nem_remover_o_proprio_acesso(): void
    {
        $administrador = $this->autenticarComoAdministrador();

        $this->putJson(route('usuarios.update', $administrador), [
            'nome' => $administrador->nome, 'email' => $administrador->email,
        ])->assertJsonValidationErrors(['ativo', 'administrador']);
    }

    public function test_administrador_nao_pode_excluir_a_si_mesmo(): void
    {
        $administrador = $this->autenticarComoAdministrador();

        $this->deleteJson(route('usuarios.destroy', $administrador))->assertForbidden();
    }

    public function test_nao_exclui_usuario_com_demandas_vinculadas(): void
    {
        $this->autenticarComoAdministrador();
        $demanda = Demanda::factory()->create();

        $this->deleteJson(route('usuarios.destroy', $demanda->responsavel))->assertUnprocessable();

        $this->assertModelExists($demanda->responsavel);
    }

    public function test_exclui_usuario_sem_vinculos(): void
    {
        $this->autenticarComoAdministrador();
        $usuario = Usuario::factory()->create();

        $this->deleteJson(route('usuarios.destroy', $usuario))->assertOk();

        $this->assertModelMissing($usuario);
    }

    public function test_usuario_comum_nao_gerencia_usuarios(): void
    {
        $usuario = $this->autenticarComoUsuario();

        $this->get(route('usuarios.index'))->assertForbidden();
        $this->putJson(route('usuarios.update', $usuario), [
            'nome' => 'Hack', 'email' => $usuario->email, 'ativo' => '1', 'administrador' => '1',
        ])->assertForbidden();

        $this->assertFalse($usuario->fresh()->administrador);
    }
}
