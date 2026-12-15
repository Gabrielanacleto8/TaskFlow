<?php

namespace App\Policies;

use App\Models\Usuario;

/**
 * O cadastro de usuários é restrito a administradores.
 * Ninguém pode excluir o próprio usuário.
 */
class UsuarioPolicy
{
    public function viewAny(Usuario $usuarioAutenticado): bool
    {
        return $usuarioAutenticado->administrador;
    }

    public function create(Usuario $usuarioAutenticado): bool
    {
        return $usuarioAutenticado->administrador;
    }

    public function update(Usuario $usuarioAutenticado, Usuario $usuario): bool
    {
        return $usuarioAutenticado->administrador;
    }

    public function delete(Usuario $usuarioAutenticado, Usuario $usuario): bool
    {
        return $usuarioAutenticado->administrador && ! $usuarioAutenticado->is($usuario);
    }
}
