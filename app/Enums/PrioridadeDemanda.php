<?php

namespace App\Enums;

enum PrioridadeDemanda: string
{
    case Baixa = 'baixa';
    case Media = 'media';
    case Alta = 'alta';
    case Urgente = 'urgente';

    public function rotulo(): string
    {
        return match ($this) {
            self::Baixa => 'Baixa',
            self::Media => 'Média',
            self::Alta => 'Alta',
            self::Urgente => 'Urgente',
        };
    }

    public function classesVisuais(): string
    {
        return match ($this) {
            self::Baixa => 'bg-slate-100 text-slate-700',
            self::Media => 'bg-sky-100 text-sky-800',
            self::Alta => 'bg-amber-100 text-amber-800',
            self::Urgente => 'bg-red-100 text-red-800',
        };
    }

    /**
     * @return array<string, string> valor => rótulo
     */
    public static function opcoes(): array
    {
        $opcoes = [];

        foreach (self::cases() as $prioridade) {
            $opcoes[$prioridade->value] = $prioridade->rotulo();
        }

        return $opcoes;
    }
}
