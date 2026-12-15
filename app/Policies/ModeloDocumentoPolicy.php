<?php

namespace App\Policies;

use App\Enums\PermissaoDocumentacao as Permissao;
use App\Models\ModeloDocumento;
use App\Models\Usuario;

/**
 * Cadastro de modelos de documentos: consulta para quem cria documentos; manutenção com a permissão própria.
 */
class ModeloDocumentoPolicy
{
    public function viewAny(Usuario $usuario): bool
    {
        return $usuario->temPermissao(Permissao::CriarDocumentos) || $usuario->temPermissao(Permissao::GerenciarModelos);
    }

    public function create(Usuario $usuario): bool
    {
        return $usuario->temPermissao(Permissao::GerenciarModelos);
    }

    public function update(Usuario $usuario, ModeloDocumento $modeloDocumento): bool
    {
        return $usuario->temPermissao(Permissao::GerenciarModelos);
    }

    public function delete(Usuario $usuario, ModeloDocumento $modeloDocumento): bool
    {
        return $usuario->temPermissao(Permissao::GerenciarModelos);
    }
}
