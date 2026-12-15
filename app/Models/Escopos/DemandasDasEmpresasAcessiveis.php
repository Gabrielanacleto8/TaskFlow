<?php

namespace App\Models\Escopos;

use App\Models\Usuario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * Restringe as demandas às empresas que o usuário autenticado pode acessar.
 * Vale para listagens, gráficos e também para a busca por ID nas rotas (retorna 404).
 * Sem usuário autenticado (console, filas, seeders), não restringe nada.
 */
class DemandasDasEmpresasAcessiveis implements Scope
{
    public function apply(Builder $consulta, Model $modelo): void
    {
        $usuario = Auth::user();

        if (! $usuario instanceof Usuario || $usuario->acessaTodasAsEmpresas()) {
            return;
        }

        $consulta->whereIn(
            $modelo->qualifyColumn('empresa_id'),
            fn ($subconsulta) => $subconsulta->select('empresa_id')->from('empresa_usuario')->where('usuario_id', $usuario->id),
        );
    }
}
