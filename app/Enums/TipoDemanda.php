<?php

namespace App\Enums;

enum TipoDemanda: string
{
    case DesenvolvimentoNovo = 'desenvolvimento_novo';
    case Melhoria = 'melhoria';
    case Correcao = 'correcao';
    case Treinamento = 'treinamento';

    public function rotulo(): string
    {
        return match ($this) {
            self::DesenvolvimentoNovo => 'Desenvolvimento novo',
            self::Melhoria => 'Melhoria',
            self::Correcao => 'Correção',
            self::Treinamento => 'Treinamento',
        };
    }

    /**
     * Explicação curta exibida na escolha do tipo, no cadastro.
     */
    public function descricao(): string
    {
        return match ($this) {
            self::DesenvolvimentoNovo => 'Funcionalidade ou sistema que ainda não existe.',
            self::Melhoria => 'Evolução de algo que já funciona.',
            self::Correcao => 'Erro ou comportamento incorreto a corrigir.',
            self::Treinamento => 'Capacitação de usuários no uso do sistema.',
        };
    }

    public function icone(): string
    {
        return match ($this) {
            self::DesenvolvimentoNovo => 'mais',
            self::Melhoria => 'melhoria',
            self::Correcao => 'correcao',
            self::Treinamento => 'treinamento',
        };
    }

    /**
     * @return array<string, string> valor => rótulo
     */
    public static function opcoes(): array
    {
        $opcoes = [];

        foreach (self::cases() as $tipo) {
            $opcoes[$tipo->value] = $tipo->rotulo();
        }

        return $opcoes;
    }
}
