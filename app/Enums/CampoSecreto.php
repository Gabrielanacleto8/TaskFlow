<?php

namespace App\Enums;

/**
 * Campos criptografados de uma credencial (revelados um de cada vez, com registro).
 */
enum CampoSecreto: string
{
    case Usuario = 'usuario';
    case Senha = 'senha';
    case Anotacoes = 'anotacoes';

    public function rotulo(): string
    {
        return match ($this) {
            self::Usuario => 'usuário',
            self::Senha => 'senha',
            self::Anotacoes => 'anotações',
        };
    }
}
