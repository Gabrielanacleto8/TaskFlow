<?php

namespace App\Http\Requests\Concerns;

/**
 * Filtros de lista (estilo Excel) aceitam vários valores: lista, valor único ou
 * valores separados por vírgula. Tudo vira lista, sem itens vazios ou repetidos.
 */
trait NormalizaFiltrosEmLista
{
    /**
     * @param  array<int, string>  $chaves
     */
    protected function normalizarFiltrosEmLista(array $chaves): void
    {
        $listas = [];

        foreach ($chaves as $chave) {
            $valor = $this->query($chave);

            if ($valor === null) {
                continue;
            }

            $itens = is_array($valor) ? $valor : explode(',', (string) $valor);
            $listas[$chave] = array_values(array_unique(array_filter(
                array_map(fn ($item) => is_scalar($item) ? trim((string) $item) : $item, $itens),
                fn ($item) => $item !== '' && $item !== null,
            ), SORT_REGULAR));
        }

        $this->merge($listas);
    }
}
