<?php

namespace App\Tabelas;

use Carbon\CarbonInterface;

/**
 * Formatos dos valores de célula enviados ao navegador (o React só exibe, sem interpretar HTML).
 * Tons dos selos: neutro, azul, verde, ambar, violeta, vermelho.
 */
class Celula
{
    /** @return array<string, mixed> */
    public static function selo(string $texto, string $tom = 'neutro', ?string $icone = null): array
    {
        return compact('texto', 'tom', 'icone');
    }

    /** @return array<string, mixed>|null */
    public static function data(?CarbonInterface $data, bool $comHora = false, ?string $tom = null, ?string $observacao = null): ?array
    {
        return $data === null ? null : [
            'texto' => $data->format($comHora ? 'd/m/Y H:i' : 'd/m/Y'),
            'iso' => $data->toIso8601String(),
            'tom' => $tom,
            'observacao' => $observacao,
        ];
    }

    /** @return array<string, mixed> */
    public static function titulo(string $texto, ?string $subtitulo = null, ?string $url = null, ?string $icone = null): array
    {
        return compact('texto', 'subtitulo', 'url', 'icone');
    }

    /** @return array<string, mixed> */
    public static function link(string|int $texto, string $url): array
    {
        return ['texto' => (string) $texto, 'url' => $url];
    }

    /** @return array<string, mixed>|null */
    public static function avatar(?string $nome, ?string $subtitulo = null): ?array
    {
        return $nome === null ? null : compact('nome', 'subtitulo');
    }
}
