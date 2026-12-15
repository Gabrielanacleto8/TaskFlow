<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\Usuario;
use App\Services\Autenticacao\LimitadorDeLogin;
use App\Services\Autenticacao\SessaoDeLogin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AutenticacaoController extends Controller
{
    public function __construct(
        private readonly LimitadorDeLogin $limitador,
        private readonly SessaoDeLogin $sessao,
    ) {}

    public function exibirFormulario(): View
    {
        return view('autenticacao.login');
    }

    public function entrar(LoginRequest $request): RedirectResponse
    {
        $email = mb_strtolower($request->validated('email'));
        $this->limitador->garantirQueNaoEstaBloqueado($request, $email);

        $credenciais = ['email' => $email, 'password' => $request->validated('senha'), 'ativo' => true];

        // Valida sem abrir a sessão: quem usa dois fatores ainda precisa informar o código.
        if (! Auth::guard('web')->validate($credenciais)) {
            $this->limitador->registrarFalha($request, $email, 'credenciais_invalidas');

            throw ValidationException::withMessages([
                'email' => 'E-mail ou senha inválidos, ou usuário inativo.',
            ]);
        }

        /** @var Usuario $usuario */
        $usuario = Auth::guard('web')->getLastAttempted();
        Auth::guard('web')->getProvider()->rehashPasswordIfRequired($usuario, $credenciais);

        if ($usuario->temDoisFatoresAtivo()) {
            $this->sessao->aguardarSegundoFator($request, $usuario, $request->boolean('lembrar'));

            return redirect()->route('login.dois-fatores');
        }

        $this->sessao->iniciar($request, $usuario, $request->boolean('lembrar'));

        return redirect()->intended(route('dashboard'));
    }

    public function sair(Request $request): RedirectResponse
    {
        Log::info('Logout.', ['usuario_id' => $request->user()?->id, 'ip' => $request->ip()]);

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
