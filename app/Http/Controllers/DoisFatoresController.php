<?php

namespace App\Http\Controllers;

use App\Services\Autenticacao\AutenticadorTotp;
use App\Services\Autenticacao\LimitadorDeLogin;
use App\Services\Autenticacao\SessaoDeLogin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Autenticação em dois fatores: o desafio do login e a configuração na conta do usuário.
 */
class DoisFatoresController extends Controller
{
    /** Chave da sessão com o segredo gerado e ainda não confirmado. */
    private const CHAVE_DO_SEGREDO_PENDENTE = 'dois_fatores.segredo_pendente';

    /** Códigos errados aceitos por login pendente antes de exigir a senha de novo. */
    private const TENTATIVAS_POR_DESAFIO = 5;

    public function __construct(
        private readonly AutenticadorTotp $totp,
        private readonly SessaoDeLogin $sessao,
        private readonly LimitadorDeLogin $limitador,
    ) {}

    // ---------- Desafio do login ----------

    public function desafio(Request $request): View|RedirectResponse
    {
        if ($this->sessao->desafioPendente($request) === null) {
            return redirect()->route('login')->with('erro', 'Informe o e-mail e a senha novamente.');
        }

        return view('autenticacao.dois-fatores');
    }

    public function confirmarDesafio(Request $request): RedirectResponse
    {
        $desafio = $this->sessao->desafioPendente($request);
        if ($desafio === null) {
            return redirect()->route('login')->with('erro', 'O tempo para informar o código expirou. Entre novamente.');
        }

        $dados = $request->validate(['codigo' => ['required', 'string', 'max:20']], ['codigo.required' => 'Informe o código.']);
        $usuario = $desafio['usuario'];
        $chave = 'login:dois-fatores:'.$usuario->id;

        if (! $this->totp->validarCodigoDoUsuario($usuario, $dados['codigo'])) {
            RateLimiter::hit($chave, (int) config('taskflow.seguranca.login.janela_em_segundos'));
            $this->limitador->registrarFalha($request, $usuario->email, 'codigo_dois_fatores_invalido');

            if (RateLimiter::tooManyAttempts($chave, self::TENTATIVAS_POR_DESAFIO)) {
                $request->session()->forget(SessaoDeLogin::CHAVE_DO_DESAFIO);

                return redirect()->route('login')->with('erro', 'Muitos códigos inválidos. Entre novamente com e-mail e senha.');
            }

            throw ValidationException::withMessages(['codigo' => 'Código inválido ou já utilizado.']);
        }

        RateLimiter::clear($chave);
        $this->sessao->iniciar($request, $usuario, $desafio['lembrar']);

        return redirect()->intended(route('dashboard'));
    }

    // ---------- Configuração na conta ----------

    public function seguranca(Request $request): View
    {
        $usuario = $request->user();
        $segredo = null;

        if (! $usuario->temDoisFatoresAtivo()) {
            $segredo = $request->session()->get(self::CHAVE_DO_SEGREDO_PENDENTE) ?? $this->totp->gerarSegredo();
            $request->session()->put(self::CHAVE_DO_SEGREDO_PENDENTE, $segredo);
        }

        return view('conta.seguranca', [
            'usuario' => $usuario,
            'segredo' => $segredo,
            'segredoFormatado' => $segredo ? trim(chunk_split($segredo, 4, ' ')) : null,
            'uriDeConfiguracao' => $segredo ? $this->totp->uriDeConfiguracao($usuario->email, $segredo) : null,
            'codigosDeRecuperacao' => $request->session()->get('codigos_recuperacao'),
            'codigosRestantes' => count($usuario->dois_fatores_codigos_recuperacao ?? []),
            'obrigatorio' => (bool) config('taskflow.seguranca.dois_fatores_obrigatorio_para_administradores') && $usuario->administrador,
        ]);
    }

    public function ativar(Request $request): RedirectResponse
    {
        $usuario = $request->user();
        $dados = $request->validate(['codigo' => ['required', 'string', 'max:20']], ['codigo.required' => 'Informe o código exibido no aplicativo.']);
        $segredo = $request->session()->get(self::CHAVE_DO_SEGREDO_PENDENTE);

        if ($usuario->temDoisFatoresAtivo()) {
            return redirect()->route('conta.seguranca');
        }

        $passo = $segredo ? $this->totp->passoDoCodigo($segredo, $dados['codigo']) : null;
        if ($passo === null) {
            throw ValidationException::withMessages(['codigo' => 'Código inválido. Confira o relógio do celular e tente com o código atual.']);
        }

        $usuario->forceFill([
            'dois_fatores_segredo' => $segredo,
            'dois_fatores_confirmado_em' => now(),
            'dois_fatores_ultimo_passo' => $passo,
        ])->save();
        $codigos = $this->totp->gerarCodigosDeRecuperacao($usuario);

        $request->session()->forget(self::CHAVE_DO_SEGREDO_PENDENTE);
        Log::info('Autenticação em dois fatores ativada.', ['usuario_id' => $usuario->id, 'ip' => $request->ip()]);

        return redirect()->route('conta.seguranca')
            ->with('sucesso', 'Autenticação em dois fatores ativada.')
            ->with('codigos_recuperacao', $codigos);
    }

    public function regenerarCodigos(Request $request): RedirectResponse
    {
        $request->validate(['senha_atual' => ['required', 'current_password']], ['senha_atual.current_password' => 'Senha incorreta.']);
        $usuario = $request->user();
        abort_unless($usuario->temDoisFatoresAtivo(), 404);

        $codigos = $this->totp->gerarCodigosDeRecuperacao($usuario);
        Log::info('Códigos de recuperação de dois fatores gerados novamente.', ['usuario_id' => $usuario->id, 'ip' => $request->ip()]);

        return redirect()->route('conta.seguranca')
            ->with('sucesso', 'Novos códigos de recuperação gerados. Os anteriores deixaram de valer.')
            ->with('codigos_recuperacao', $codigos);
    }

    public function desativar(Request $request): RedirectResponse
    {
        $request->validate(['senha_atual' => ['required', 'current_password']], ['senha_atual.current_password' => 'Senha incorreta.']);
        $usuario = $request->user();

        $usuario->forceFill([
            'dois_fatores_segredo' => null,
            'dois_fatores_codigos_recuperacao' => null,
            'dois_fatores_confirmado_em' => null,
            'dois_fatores_ultimo_passo' => null,
        ])->save();
        Log::warning('Autenticação em dois fatores desativada pelo próprio usuário.', ['usuario_id' => $usuario->id, 'ip' => $request->ip()]);

        return redirect()->route('conta.seguranca')->with('sucesso', 'Autenticação em dois fatores desativada.');
    }
}
