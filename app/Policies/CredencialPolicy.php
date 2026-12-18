<?php

namespace App\Policies;

use App\Enums\PermissaoDocumentacao as Permissao;
use App\Models\Credencial;
use App\Models\Usuario;

/**
 * Autorização do Cofre de senhas.
 *
 * - Ver/revelar: o mesmo escopo da listagem (Credencial::visiveisPara). Privadas, só o dono.
 * - Criar: quem acessa o cofre. Credenciais de empresa exigem também "gerenciar" (ver CredencialRequest).
 * - Editar/excluir/ver o histórico: privadas, o dono; de empresa, quem gerencia o cofre.
 * - Registro geral de acessos: administradores (sem as credenciais privadas de outras pessoas).
 */
class CredencialPolicy
{
    public function viewAny(Usuario $usuario): bool
    {
        return $usuario->temPermissao(Permissao::AcessarCofre);
    }

    public function view(Usuario $usuario, Credencial $credencial): bool
    {
        return Credencial::query()->visiveisPara($usuario)->whereKey($credencial->id)->exists();
    }

    public function create(Usuario $usuario): bool
    {
        return $usuario->temPermissao(Permissao::AcessarCofre);
    }

    /**
     * Pode guardar credenciais vinculadas a empresas (visíveis a outras pessoas).
     */
    public function compartilhar(Usuario $usuario): bool
    {
        return $usuario->temPermissao(Permissao::AcessarCofre) && $usuario->temPermissao(Permissao::GerenciarCofre);
    }

    public function update(Usuario $usuario, Credencial $credencial): bool
    {
        if (! $this->view($usuario, $credencial)) {
            return false;
        }

        return $credencial->ehPrivada()
            ? $credencial->dono_id === $usuario->id
            : $usuario->temPermissao(Permissao::GerenciarCofre);
    }

    public function delete(Usuario $usuario, Credencial $credencial): bool
    {
        return $this->update($usuario, $credencial);
    }

    public function verRegistros(Usuario $usuario, Credencial $credencial): bool
    {
        return $this->update($usuario, $credencial);
    }

    public function verRegistroGeral(Usuario $usuario): bool
    {
        return $usuario->administrador;
    }
}
