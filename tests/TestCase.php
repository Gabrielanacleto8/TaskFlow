<?php

namespace Tests;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Usuário comum com acesso a todas as empresas. Os testes de restrição por empresa
     * criam os próprios usuários, com vínculos específicos.
     */
    protected function autenticarComoUsuario(): Usuario
    {
        $usuario = Usuario::factory()->create();
        $this->actingAs($usuario);

        return $usuario;
    }

    protected function autenticarComoAdministrador(): Usuario
    {
        $administrador = Usuario::factory()->administrador()->create();
        $this->actingAs($administrador);

        return $administrador;
    }
}
