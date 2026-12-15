<?php

namespace App\Enums;

/**
 * Permissões da Central de Documentação. Administradores têm todas.
 */
enum PermissaoDocumentacao: string
{
    case VisualizarDocumentos = 'visualizar_documentos';
    case CriarDocumentos = 'criar_documentos';
    case EditarDocumentos = 'editar_documentos';
    case ExcluirDocumentos = 'excluir_documentos';
    case ArquivarDocumentos = 'arquivar_documentos';
    case AprovarDocumentos = 'aprovar_documentos';
    case GerenciarModelos = 'gerenciar_modelos';
    case GerenciarCategorias = 'gerenciar_categorias';
    case GerenciarProcessos = 'gerenciar_processos';
    case GerenciarFluxogramas = 'gerenciar_fluxogramas';

    public function rotulo(): string
    {
        return match ($this) {
            self::VisualizarDocumentos => 'Visualizar documentos',
            self::CriarDocumentos => 'Criar documentos',
            self::EditarDocumentos => 'Editar documentos',
            self::ExcluirDocumentos => 'Excluir documentos',
            self::ArquivarDocumentos => 'Arquivar documentos',
            self::AprovarDocumentos => 'Revisar e aprovar documentos',
            self::GerenciarModelos => 'Gerenciar modelos',
            self::GerenciarCategorias => 'Gerenciar categorias',
            self::GerenciarProcessos => 'Gerenciar processos',
            self::GerenciarFluxogramas => 'Gerenciar fluxogramas',
        };
    }

    /**
     * Permissões marcadas por padrão no cadastro de um novo usuário.
     *
     * @return array<int, self>
     */
    public static function padroes(): array
    {
        return [self::VisualizarDocumentos, self::CriarDocumentos, self::EditarDocumentos];
    }
}
