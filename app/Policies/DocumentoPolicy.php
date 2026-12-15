<?php

namespace App\Policies;

use App\Enums\PermissaoDocumentacao as Permissao;
use App\Enums\StatusDocumento;
use App\Models\Documento;
use App\Models\Usuario;

/**
 * Autorização dos documentos. A visibilidade usa o mesmo escopo das listagens
 * (Documento::visiveisPara), para que tela e backend nunca discordem.
 */
class DocumentoPolicy
{
    public function viewAny(Usuario $usuario): bool
    {
        return $usuario->temPermissao(Permissao::VisualizarDocumentos) || $usuario->temPermissao(Permissao::CriarDocumentos);
    }

    public function view(Usuario $usuario, Documento $documento): bool
    {
        return Documento::query()->visiveisPara($usuario)->whereKey($documento->id)->exists();
    }

    public function create(Usuario $usuario): bool
    {
        return $usuario->temPermissao(Permissao::CriarDocumentos);
    }

    public function update(Usuario $usuario, Documento $documento): bool
    {
        if ($documento->estaArquivado() || ! $this->view($usuario, $documento)) {
            return false;
        }

        return $documento->autor_id === $usuario->id
            || $documento->responsavel_id === $usuario->id
            || $usuario->temPermissao(Permissao::EditarDocumentos);
    }

    /**
     * Documento já publicado só sai com a permissão específica de exclusão.
     * Rascunhos nunca publicados também podem ser excluídos pelo próprio autor.
     */
    public function delete(Usuario $usuario, Documento $documento): bool
    {
        if ($usuario->temPermissao(Permissao::ExcluirDocumentos)) {
            return $this->view($usuario, $documento);
        }

        return ! $documento->foiPublicado() && $documento->autor_id === $usuario->id;
    }

    public function arquivar(Usuario $usuario, Documento $documento): bool
    {
        return ! $documento->estaArquivado() && $usuario->temPermissao(Permissao::ArquivarDocumentos) && $this->view($usuario, $documento);
    }

    public function restaurar(Usuario $usuario, Documento $documento): bool
    {
        return $documento->estaArquivado() && $usuario->temPermissao(Permissao::ArquivarDocumentos) && $this->view($usuario, $documento);
    }

    public function duplicar(Usuario $usuario, Documento $documento): bool
    {
        return $this->create($usuario) && $this->view($usuario, $documento);
    }

    public function enviarParaRevisao(Usuario $usuario, Documento $documento): bool
    {
        return in_array($documento->status, [StatusDocumento::Rascunho, StatusDocumento::Rejeitado], true)
            && $this->update($usuario, $documento);
    }

    /**
     * Revisão: o responsável pelo documento ou quem aprova documentos.
     */
    public function revisar(Usuario $usuario, Documento $documento): bool
    {
        // Com "autor_pode_aprovar" desligado, o autor também não revisa o próprio texto.
        if (! config('taskflow.documentacao.fluxo.autor_pode_aprovar') && $documento->autor_id === $usuario->id) {
            return false;
        }

        return $documento->status === StatusDocumento::EmRevisao
            && ($documento->responsavel_id === $usuario->id || $usuario->temPermissao(Permissao::AprovarDocumentos))
            && $this->view($usuario, $documento);
    }

    public function aprovar(Usuario $usuario, Documento $documento): bool
    {
        if ($documento->status !== StatusDocumento::AguardandoAprovacao || ! $usuario->temPermissao(Permissao::AprovarDocumentos)) {
            return false;
        }

        if (! config('taskflow.documentacao.fluxo.autor_pode_aprovar') && $documento->autor_id === $usuario->id) {
            return false;
        }

        return $this->view($usuario, $documento);
    }

    public function registrarRevisaoPeriodica(Usuario $usuario, Documento $documento): bool
    {
        return $documento->foiPublicado()
            && ! $documento->estaArquivado()
            && ($documento->responsavel_id === $usuario->id || $usuario->temPermissao(Permissao::AprovarDocumentos))
            && $this->view($usuario, $documento);
    }
}
