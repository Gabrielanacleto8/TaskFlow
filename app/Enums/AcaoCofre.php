<?php

namespace App\Enums;

/**
 * Ações registradas no histórico de acessos do cofre.
 */
enum AcaoCofre: string
{
    case Criou = 'criou';
    case Editou = 'editou';
    case Revelou = 'revelou';
    case Copiou = 'copiou';
    case Excluiu = 'excluiu';

    public function rotulo(): string
    {
        return match ($this) {
            self::Criou => 'Criou',
            self::Editou => 'Editou',
            self::Revelou => 'Revelou',
            self::Copiou => 'Copiou',
            self::Excluiu => 'Excluiu',
        };
    }

    public function icone(): string
    {
        return match ($this) {
            self::Criou => 'mais',
            self::Editou => 'editar',
            self::Revelou => 'olho',
            self::Copiou => 'copiar',
            self::Excluiu => 'lixeira',
        };
    }
}
