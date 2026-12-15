<?php

namespace App\Policies;

use App\Enums\PermissaoDocumentacao as Permissao;
use App\Models\Fluxograma;
use App\Models\Usuario;

/**
 * Consulta de fluxogramas para quem visualiza documentos; manutenção com a permissão própria.
 */
class FluxogramaPolicy
{
    public function viewAny(Usuario $usuario): bool
    {
        return $usuario->temPermissao(Permissao::VisualizarDocumentos) || $usuario->temPermissao(Permissao::GerenciarFluxogramas);
    }

    public function view(Usuario $usuario, Fluxograma $fluxograma): bool
    {
        return $this->viewAny($usuario) && Fluxograma::query()->visiveisPara($usuario)->whereKey($fluxograma->id)->exists();
    }

    public function create(Usuario $usuario): bool
    {
        return $usuario->temPermissao(Permissao::GerenciarFluxogramas);
    }

    public function update(Usuario $usuario, Fluxograma $fluxograma): bool
    {
        return $usuario->temPermissao(Permissao::GerenciarFluxogramas) && $this->view($usuario, $fluxograma);
    }

    public function delete(Usuario $usuario, Fluxograma $fluxograma): bool
    {
        return $this->update($usuario, $fluxograma);
    }
}
