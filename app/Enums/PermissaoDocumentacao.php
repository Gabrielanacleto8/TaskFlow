<?php

namespace App\Enums;

/**
 * Permissões dos módulos com acesso controlado por usuário (Central de Documentação e Cofre de senhas).
 * Administradores têm todas, exceto ver credenciais privadas de outras pessoas (ver CredencialPolicy).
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
    case AcessarCofre = 'acessar_cofre';
    case GerenciarCofre = 'gerenciar_cofre';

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
            self::AcessarCofre => 'Acessar o cofre de senhas',
            self::GerenciarCofre => 'Gerenciar credenciais das empresas',
        };
    }

    /**
     * Permissões do Cofre de senhas (editadas no cadastro do usuário).
     *
     * @return array<int, self>
     */
    public static function doCofre(): array
    {
        return [self::AcessarCofre, self::GerenciarCofre];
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
