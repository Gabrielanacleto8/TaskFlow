<?php

namespace App\Policies;

use App\Models\Demanda;
use App\Models\Usuario;

/**
 * Todo usuário autenticado e ativo pode consultar, criar e movimentar demandas.
 * A exclusão, por ser destrutiva, é restrita a administradores.
 */
class DemandaPolicy
{
    public function viewAny(Usuario $usuario): bool
    {
        return $usuario->ativo;
    }

    public function view(Usuario $usuario, Demanda $demanda): bool
    {
        return $usuario->ativo;
    }

    public function create(Usuario $usuario): bool
    {
        return $usuario->ativo;
    }

    public function update(Usuario $usuario, Demanda $demanda): bool
    {
        return $usuario->ativo;
    }

    public function delete(Usuario $usuario, Demanda $demanda): bool
    {
        return $usuario->ativo && $usuario->administrador;
    }
}
