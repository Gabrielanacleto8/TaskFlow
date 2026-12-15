<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Administradores sem autenticação em dois fatores (quando obrigatória) só acessam
 * a tela de configuração da conta e a saída do sistema.
 */
class ExigirDoisFatores
{
    private const ROTAS_LIBERADAS = ['conta.seguranca', 'conta.dois-fatores.ativar', 'logout'];

    public function handle(Request $request, Closure $proximo): Response
    {
        $usuario = $request->user();

        if ($usuario && $usuario->precisaConfigurarDoisFatores() && ! $request->routeIs(self::ROTAS_LIBERADAS)) {
            $mensagem = 'Administradores precisam ativar a autenticação em dois fatores antes de continuar.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $mensagem], Response::HTTP_FORBIDDEN);
            }

            return redirect()->route('conta.seguranca')->with('erro', $mensagem);
        }

        return $proximo($request);
    }
}
