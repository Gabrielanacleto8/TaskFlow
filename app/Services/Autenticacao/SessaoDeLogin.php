<?php

namespace App\Services\Autenticacao;

use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Abertura e encerramento de sessões autenticadas.
 */
class SessaoDeLogin
{
    /** Chave da sessão com o login que aguarda o código do segundo fator. */
    public const CHAVE_DO_DESAFIO = 'login.dois_fatores';

    public function __construct(private readonly LimitadorDeLogin $limitador) {}

    public function iniciar(Request $request, Usuario $usuario, bool $lembrar): void
    {
        $request->session()->forget(self::CHAVE_DO_DESAFIO);

        Auth::guard('web')->login($usuario, $lembrar);
        $request->session()->regenerate();

        $this->limitador->registrarSucesso($request, $usuario->email, $usuario->id);
    }

    /**
     * Guarda o login pendente até o usuário informar o código do segundo fator.
     */
    public function aguardarSegundoFator(Request $request, Usuario $usuario, bool $lembrar): void
    {
        $request->session()->regenerate();
        $request->session()->put(self::CHAVE_DO_DESAFIO, [
            'usuario_id' => $usuario->id,
            'lembrar' => $lembrar,
            'expira_em' => now()->addSeconds((int) config('taskflow.seguranca.dois_fatores_validade_do_desafio_em_segundos'))->getTimestamp(),
        ]);
    }

    /**
     * Usuário do login pendente, se o desafio ainda for válido.
     *
     * @return array{usuario: Usuario, lembrar: bool}|null
     */
    public function desafioPendente(Request $request): ?array
    {
        $desafio = $request->session()->get(self::CHAVE_DO_DESAFIO);

        if (! is_array($desafio) || ($desafio['expira_em'] ?? 0) < now()->getTimestamp()) {
            $request->session()->forget(self::CHAVE_DO_DESAFIO);

            return null;
        }

        $usuario = Usuario::query()->whereKey($desafio['usuario_id'])->where('ativo', true)->first();

        return $usuario ? ['usuario' => $usuario, 'lembrar' => (bool) $desafio['lembrar']] : null;
    }

    /**
     * Depois de uma troca de senha: encerra as demais sessões do usuário e invalida o
     * cookie "manter conectado". Se quem trocou foi o próprio usuário, a sessão atual continua.
     */
    public function encerrarOutrasSessoes(Request $request, Usuario $usuario): void
    {
        $usuario->forceFill(['remember_token' => Str::random(60)])->saveQuietly();

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))
                ->where('user_id', $usuario->id)
                ->when($request->user()?->is($usuario), fn ($consulta) => $consulta->where('id', '!=', $request->session()->getId()))
                ->delete();
        }

        // Mantém a sessão atual válida para o middleware "auth.session" (que compara o hash da senha).
        if ($request->user()?->is($usuario)) {
            $request->session()->put('password_hash_'.Auth::getDefaultDriver(), $usuario->getAuthPassword());
        }
    }
}
