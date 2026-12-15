<?php

namespace App\Policies;

use App\Enums\PermissaoDocumentacao as Permissao;
use App\Models\CategoriaDocumento;
use App\Models\Usuario;

/**
 * Cadastro de categorias de documentos: consulta para quem cria documentos; manutenção com a permissão própria.
 */
class CategoriaDocumentoPolicy
{
    public function viewAny(Usuario $usuario): bool
    {
        return $usuario->temPermissao(Permissao::CriarDocumentos) || $usuario->temPermissao(Permissao::GerenciarCategorias);
    }

    public function create(Usuario $usuario): bool
    {
        return $usuario->temPermissao(Permissao::GerenciarCategorias);
    }

    public function update(Usuario $usuario, CategoriaDocumento $categoriaDocumento): bool
    {
        return $usuario->temPermissao(Permissao::GerenciarCategorias);
    }

    public function delete(Usuario $usuario, CategoriaDocumento $categoriaDocumento): bool
    {
        return $usuario->temPermissao(Permissao::GerenciarCategorias);
    }
}
