<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Responde a uma operação bem-sucedida em JSON (requisições assíncronas)
     * ou redirecionando de volta com mensagem de sucesso.
     *
     * @param  array<string, mixed>  $dados
     */
    protected function responderSucesso(Request $request, string $mensagem, array $dados = []): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $mensagem, ...$dados]);
        }

        return back()->with('sucesso', $mensagem);
    }

    /**
     * Itens por página das listagens: o parâmetro "por_pagina" da URL, se for uma das
     * opções configuradas; senão, o padrão do sistema.
     */
    protected function itensPorPagina(): int
    {
        $escolhido = (int) request()->query('por_pagina');

        return in_array($escolhido, config('taskflow.opcoes_de_itens_por_pagina'), true)
            ? $escolhido
            : config('taskflow.itens_por_pagina');
    }
}
