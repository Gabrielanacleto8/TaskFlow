<?php

namespace App\Enums;

/**
 * Situação do documento no fluxo de publicação:
 * Rascunho → Em revisão → Aguardando aprovação → Publicado (ou Rejeitado). Arquivado fica à parte.
 */
enum StatusDocumento: string
{
    case Rascunho = 'rascunho';
    case EmRevisao = 'em_revisao';
    case AguardandoAprovacao = 'aguardando_aprovacao';
    case Publicado = 'publicado';
    case Rejeitado = 'rejeitado';
    case Arquivado = 'arquivado';

    public function rotulo(): string
    {
        return match ($this) {
            self::Rascunho => 'Rascunho',
            self::EmRevisao => 'Em revisão',
            self::AguardandoAprovacao => 'Aguardando aprovação',
            self::Publicado => 'Publicado',
            self::Rejeitado => 'Rejeitado',
            self::Arquivado => 'Arquivado',
        };
    }

    /**
     * Classes do selo (texto sempre acompanha a cor).
     */
    public function classesVisuais(): string
    {
        return match ($this) {
            self::Rascunho => 'bg-slate-100 text-slate-700',
            self::EmRevisao => 'bg-sky-100 text-sky-800',
            self::AguardandoAprovacao => 'bg-amber-100 text-amber-800',
            self::Publicado => 'bg-emerald-100 text-emerald-800',
            self::Rejeitado => 'bg-red-100 text-red-800',
            self::Arquivado => 'bg-slate-200 text-slate-600',
        };
    }

    /**
     * Enquanto o rascunho está nestes status, o conteúdo pode ser editado.
     */
    public function permiteEdicao(): bool
    {
        return in_array($this, [self::Rascunho, self::Rejeitado, self::Publicado, self::EmRevisao], true);
    }

    /**
     * @return array<string, string> valor => rótulo
     */
    public static function opcoes(): array
    {
        $opcoes = [];
        foreach (self::cases() as $status) {
            $opcoes[$status->value] = $status->rotulo();
        }

        return $opcoes;
    }
}
