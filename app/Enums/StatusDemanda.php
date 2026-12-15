<?php

namespace App\Enums;

enum StatusDemanda: string
{
    case AFazer = 'a_fazer';
    case EmAndamento = 'em_andamento';
    case EmRevisao = 'em_revisao';
    case Aguardando = 'aguardando';
    case Concluida = 'concluida';

    public function rotulo(): string
    {
        return match ($this) {
            self::AFazer => 'A fazer',
            self::EmAndamento => 'Em andamento',
            self::EmRevisao => 'Em revisão',
            self::Aguardando => 'Aguardando',
            self::Concluida => 'Concluída',
        };
    }

    /**
     * Cor do marcador que identifica o status (selos, colunas do Kanban e histórico).
     */
    public function corDoMarcador(): string
    {
        return match ($this) {
            self::AFazer => 'bg-status-a-fazer',
            self::EmAndamento => 'bg-status-em-andamento',
            self::EmRevisao => 'bg-status-em-revisao',
            self::Aguardando => 'bg-status-aguardando',
            self::Concluida => 'bg-status-concluida',
        };
    }

    /**
     * Cor do texto escrito sobre a cor do status (rótulos dentro das barras dos gráficos).
     */
    public function corDoTextoSobreACor(): string
    {
        return $this === self::AFazer ? 'text-texto-sobre-a-fazer' : 'text-texto-sobre-status';
    }

    public function estaConcluida(): bool
    {
        return $this === self::Concluida;
    }

    /**
     * Status atribuído a uma demanda concluída quando ela é reaberta.
     */
    public static function statusDeReabertura(): self
    {
        return self::AFazer;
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
