<?php

namespace App\Enums;

/**
 * Ações registradas no histórico de cada documento.
 */
enum AcaoDocumento: string
{
    case Criado = 'criado';
    case EnviadoParaRevisao = 'enviado_para_revisao';
    case RevisaoAprovada = 'revisao_aprovada';
    case DevolvidoParaAjustes = 'devolvido_para_ajustes';
    case Publicado = 'publicado';
    case Rejeitado = 'rejeitado';
    case Arquivado = 'arquivado';
    case Restaurado = 'restaurado';
    case VersaoRestaurada = 'versao_restaurada';
    case RevisaoPeriodica = 'revisao_periodica';
    case Duplicado = 'duplicado';

    public function rotulo(): string
    {
        return match ($this) {
            self::Criado => 'Criado',
            self::EnviadoParaRevisao => 'Enviado para revisão',
            self::RevisaoAprovada => 'Revisão aprovada, aguardando aprovação',
            self::DevolvidoParaAjustes => 'Devolvido para ajustes',
            self::Publicado => 'Aprovado e publicado',
            self::Rejeitado => 'Rejeitado',
            self::Arquivado => 'Arquivado',
            self::Restaurado => 'Restaurado do arquivo',
            self::VersaoRestaurada => 'Versão anterior restaurada no rascunho',
            self::RevisaoPeriodica => 'Revisão periódica realizada',
            self::Duplicado => 'Criado como cópia',
        };
    }
}
