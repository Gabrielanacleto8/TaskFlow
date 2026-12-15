<?php

namespace App\Policies;

use App\Models\Empresa;
use App\Models\Usuario;

/**
 * O cadastro de empresas é restrito a administradores.
 */
class EmpresaPolicy
{
    public function viewAny(Usuario $usuario): bool
    {
        return $usuario->administrador;
    }

    public function create(Usuario $usuario): bool
    {
        return $usuario->administrador;
    }

    public function update(Usuario $usuario, Empresa $empresa): bool
    {
        return $usuario->administrador;
    }

    public function delete(Usuario $usuario, Empresa $empresa): bool
    {
        return $usuario->administrador;
    }
}
