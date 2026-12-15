<?php

namespace App\Enums;

enum VisibilidadeDocumento: string
{
    case Privado = 'privado';
    case Usuarios = 'usuarios';
    case Empresa = 'empresa';
    case Todos = 'todos';

    public function rotulo(): string
    {
        return match ($this) {
            self::Privado => 'Privado',
            self::Usuarios => 'Usuários específicos',
            self::Empresa => 'Empresa',
            self::Todos => 'Todos os usuários autorizados',
        };
    }

    public function descricao(): string
    {
        return match ($this) {
            self::Privado => 'Só o autor e o responsável.',
            self::Usuarios => 'O autor, o responsável e os usuários escolhidos.',
            self::Empresa => 'Quem tem acesso à empresa vinculada.',
            self::Todos => 'Todos com permissão de visualizar documentos.',
        };
    }

    public function icone(): string
    {
        return match ($this) {
            self::Privado => 'cadeado',
            self::Usuarios => 'usuarios',
            self::Empresa => 'empresa',
            self::Todos => 'globo',
        };
    }

    /**
     * @return array<string, string> valor => rótulo
     */
    public static function opcoes(): array
    {
        $opcoes = [];
        foreach (self::cases() as $visibilidade) {
            $opcoes[$visibilidade->value] = $visibilidade->rotulo();
        }

        return $opcoes;
    }
}
