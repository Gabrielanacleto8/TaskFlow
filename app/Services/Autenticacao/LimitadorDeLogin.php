<?php

namespace App\Services\Autenticacao;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Proteção contra força bruta no login, com três contadores:
 * - conta + IP: bloqueia o ataque comum, sem atrapalhar a mesma pessoa em outro lugar;
 * - conta (qualquer IP): bloqueia ataques distribuídos contra uma mesma conta;
 * - IP (qualquer conta): bloqueia a varredura de várias contas a partir de um endereço.
 *
 * Falhas e bloqueios ficam registrados no log (canal padrão) com e-mail e IP.
 */
class LimitadorDeLogin
{
    public function garantirQueNaoEstaBloqueado(Request $request, string $email): void
    {
        foreach ($this->limites($request, $email) as [$chave, $maximo]) {
            if (RateLimiter::tooManyAttempts($chave, $maximo)) {
                $segundos = RateLimiter::availableIn($chave);

                Log::warning('Login bloqueado por excesso de tentativas.', ['email' => $email, 'ip' => $request->ip(), 'contador' => explode(':', $chave)[1]]);

                throw ValidationException::withMessages([
                    'email' => 'Muitas tentativas de acesso. Tente novamente em '.max(1, (int) ceil($segundos / 60)).' minuto(s).',
                ])->status(429);
            }
        }
    }

    public function registrarFalha(Request $request, string $email, string $motivo): void
    {
        $janela = (int) config('taskflow.seguranca.login.janela_em_segundos');

        foreach ($this->limites($request, $email) as [$chave]) {
            RateLimiter::hit($chave, $janela);
        }

        Log::warning('Falha de login.', ['email' => $email, 'ip' => $request->ip(), 'motivo' => $motivo, 'agente' => mb_substr((string) $request->userAgent(), 0, 200)]);
    }

    public function registrarSucesso(Request $request, string $email, int $usuarioId): void
    {
        // Só o contador desta conta neste IP é zerado: um ataque distribuído continua sendo contado.
        RateLimiter::clear($this->limites($request, $email)[0][0]);

        Log::info('Login realizado.', ['usuario_id' => $usuarioId, 'ip' => $request->ip()]);
    }

    /**
     * @return array<int, array{0: string, 1: int}>
     */
    private function limites(Request $request, string $email): array
    {
        $limites = config('taskflow.seguranca.login');
        $conta = hash('sha256', mb_strtolower($email));

        return [
            ['login:conta-ip:'.$conta.'|'.$request->ip(), (int) $limites['tentativas_por_conta_e_ip']],
            ['login:conta:'.$conta, (int) $limites['tentativas_por_conta']],
            ['login:ip:'.$request->ip(), (int) $limites['tentativas_por_ip']],
        ];
    }
}
