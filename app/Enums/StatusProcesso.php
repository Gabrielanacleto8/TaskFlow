<?php

namespace App\Enums;

enum StatusProcesso: string
{
    case EmElaboracao = 'em_elaboracao';
    case Ativo = 'ativo';
    case Descontinuado = 'descontinuado';

    public function rotulo(): string
    {
        return match ($this) {
            self::EmElaboracao => 'Em elaboração',
            self::Ativo => 'Ativo',
            self::Descontinuado => 'Descontinuado',
        };
    }

    public function classesVisuais(): string
    {
        return match ($this) {
            self::EmElaboracao => 'bg-amber-100 text-amber-800',
            self::Ativo => 'bg-emerald-100 text-emerald-800',
            self::Descontinuado => 'bg-slate-200 text-slate-600',
        };
    }

    /**
     * @return array<string, string>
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
