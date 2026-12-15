<?php

namespace App\Policies;

use App\Enums\PermissaoDocumentacao as Permissao;
use App\Models\Processo;
use App\Models\Usuario;

/**
 * Consulta de processos para quem visualiza documentos; manutenção com a permissão própria.
 */
class ProcessoPolicy
{
    public function viewAny(Usuario $usuario): bool
    {
        return $usuario->temPermissao(Permissao::VisualizarDocumentos) || $usuario->temPermissao(Permissao::GerenciarProcessos);
    }

    public function view(Usuario $usuario, Processo $processo): bool
    {
        return $this->viewAny($usuario) && Processo::query()->visiveisPara($usuario)->whereKey($processo->id)->exists();
    }

    public function create(Usuario $usuario): bool
    {
        return $usuario->temPermissao(Permissao::GerenciarProcessos);
    }

    public function update(Usuario $usuario, Processo $processo): bool
    {
        return $usuario->temPermissao(Permissao::GerenciarProcessos) && $this->view($usuario, $processo);
    }

    public function delete(Usuario $usuario, Processo $processo): bool
    {
        return $this->update($usuario, $processo);
    }
}
