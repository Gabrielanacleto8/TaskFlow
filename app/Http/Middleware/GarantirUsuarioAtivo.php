<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Encerra a sessão de usuários que foram inativados enquanto estavam autenticados.
 */
class GarantirUsuarioAtivo
{
    public function handle(Request $request, Closure $proximo): Response
    {
        $usuario = $request->user();

        if ($usuario && ! $usuario->ativo) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $mensagem = 'Seu usuário está inativo. Procure um administrador.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $mensagem], Response::HTTP_UNAUTHORIZED);
            }

            return redirect()->route('login')->with('erro', $mensagem);
        }

        return $proximo($request);
    }
}
