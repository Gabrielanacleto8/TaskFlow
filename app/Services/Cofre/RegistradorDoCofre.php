<?php

namespace App\Services\Cofre;

use App\Enums\AcaoCofre;
use App\Enums\CampoSecreto;
use App\Models\Credencial;
use App\Models\RegistroCofre;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Grava no histórico do cofre cada acesso ou alteração de uma credencial.
 * Nunca registra o valor dos segredos, apenas qual campo foi acessado.
 */
class RegistradorDoCofre
{
    public function registrar(Request $request, Credencial $credencial, AcaoCofre $acao, ?CampoSecreto $campo = null): RegistroCofre
    {
        return RegistroCofre::create([
            // Na exclusão, o vínculo fica nulo e o título copiado identifica a credencial.
            'credencial_id' => $acao === AcaoCofre::Excluiu ? null : $credencial->id,
            'titulo_da_credencial' => $credencial->titulo,
            'credencial_privada' => $credencial->ehPrivada(),
            'usuario_id' => $request->user()?->id,
            'acao' => $acao,
            'campo' => $campo,
            'ip' => $request->ip(),
            'navegador' => Str::limit((string) $request->userAgent(), 250, ''),
            'registrado_em' => now(),
        ]);
    }
}
