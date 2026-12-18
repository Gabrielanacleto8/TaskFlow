<?php

namespace App\Http\Controllers;

use App\Exceptions\RegraDeNegocioException;
use App\Http\Requests\UsuarioRequest;
use App\Models\Empresa;
use App\Models\Usuario;
use App\Services\Autenticacao\SessaoDeLogin;
use App\Tabelas\TabelaDeUsuarios;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class UsuarioController extends Controller
{
    public function __construct(private readonly SessaoDeLogin $sessao) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Usuario::class);

        return view('usuarios.index', ['grade' => (new TabelaDeUsuarios($request->user()))->definicao($request)]);
    }

    public function create(): View
    {
        Gate::authorize('create', Usuario::class);

        return view('usuarios.formulario', [
            'usuario' => new Usuario(['ativo' => true, 'administrador' => false, 'acessa_todas_as_empresas' => false]),
            'empresas' => $this->empresasDisponiveis(),
            'empresasDoUsuario' => [],
        ]);
    }

    public function store(UsuarioRequest $request): JsonResponse|RedirectResponse
    {
        Gate::authorize('create', Usuario::class);

        DB::transaction(function () use ($request) {
            $usuario = Usuario::create($request->dadosDoUsuario());
            Log::info('Usuário criado.', ['evento' => 'usuario_criado', 'usuario_id' => $usuario->id, 'por' => $request->user()->id, 'administrador' => (bool) $usuario->administrador, 'ip' => $request->ip()]);
            $usuario->empresas()->sync($request->empresasDoUsuario());
            $usuario->definirPermissoesDoCofre($request->permissoesDoCofre());
        });

        return $this->responderSucesso($request, 'Usuário cadastrado com sucesso.');
    }

    public function edit(Usuario $usuario): View
    {
        Gate::authorize('update', $usuario);

        return view('usuarios.formulario', [
            'usuario' => $usuario,
            'empresas' => $this->empresasDisponiveis(),
            'empresasDoUsuario' => $usuario->empresas()->pluck('empresas.id')->all(),
        ]);
    }

    public function update(UsuarioRequest $request, Usuario $usuario): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $usuario);

        $antes = $this->situacaoDeAcesso($usuario);

        DB::transaction(function () use ($request, $usuario) {
            $usuario->update($request->dadosDoUsuario());
            $usuario->empresas()->sync($request->empresasDoUsuario());
            $usuario->definirPermissoesDoCofre($request->permissoesDoCofre());

            // Administrador redefine os dois fatores de quem perdeu o celular e os códigos de recuperação.
            if ($request->validated('redefinir_dois_fatores') && $usuario->temDoisFatoresAtivo()) {
                $usuario->forceFill([
                    'dois_fatores_segredo' => null,
                    'dois_fatores_codigos_recuperacao' => null,
                    'dois_fatores_confirmado_em' => null,
                    'dois_fatores_ultimo_passo' => null,
                ])->save();
                Log::warning('Autenticação em dois fatores redefinida por administrador.', ['usuario_id' => $usuario->id, 'por' => $request->user()->id]);
            }
        });

        $this->registrarMudancaDeAcesso($request, $usuario, $antes);

        // Senha nova: derruba as sessões abertas e o "manter conectado" do usuário.
        if ($usuario->wasChanged('senha')) {
            $this->sessao->encerrarOutrasSessoes($request, $usuario);
            Log::info('Senha de usuário alterada.', ['usuario_id' => $usuario->id, 'por' => $request->user()->id]);
        }

        return $this->responderSucesso($request, 'Usuário atualizado com sucesso.');
    }

    public function destroy(Request $request, Usuario $usuario): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $usuario);

        if ($usuario->possuiVinculos()) {
            throw new RegraDeNegocioException(
                'Este usuário possui demandas, movimentações ou credenciais do cofre vinculadas. Inative o usuário em vez de excluí-lo.'
            );
        }

        $usuario->delete();
        Log::warning('Usuário excluído.', ['evento' => 'usuario_excluido', 'usuario_id' => $usuario->id, 'por' => $request->user()->id, 'ip' => $request->ip()]);

        return $this->responderSucesso($request, 'Usuário excluído com sucesso.');
    }

    /**
     * Perfil e permissões do usuário (nunca senhas ou segredos), para auditar mudanças de acesso.
     *
     * @return array<string, mixed>
     */
    private function situacaoDeAcesso(Usuario $usuario): array
    {
        return [
            'administrador' => (bool) $usuario->administrador,
            'ativo' => (bool) $usuario->ativo,
            'acessa_todas_as_empresas' => (bool) $usuario->acessa_todas_as_empresas,
            'email' => $usuario->email,
            'empresas' => $usuario->empresas()->pluck('empresas.id')->sort()->values()->all(),
            'permissoes' => $usuario->permissoes()->pluck('permissao')->sort()->values()->all(),
        ];
    }

    private function registrarMudancaDeAcesso(Request $request, Usuario $usuario, array $antes): void
    {
        $depois = $this->situacaoDeAcesso($usuario->fresh() ?? $usuario);
        $mudancas = array_keys(array_filter($depois, fn ($valor, $campo) => $valor !== $antes[$campo], ARRAY_FILTER_USE_BOTH));

        if ($mudancas === []) {
            return;
        }

        // Elevar o perfil ou trocar o e-mail (que dá acesso à conta) merece atenção maior que ajustes comuns.
        $sensivel = (! $antes['administrador'] && $depois['administrador']) || in_array('email', $mudancas, true);

        Log::log($sensivel ? 'warning' : 'info', 'Acesso de usuário alterado.', [
            'evento' => 'acesso_alterado',
            'usuario_id' => $usuario->id,
            'por' => $request->user()->id,
            'ip' => $request->ip(),
            'campos' => $mudancas,
            'administrador' => ['de' => $antes['administrador'], 'para' => $depois['administrador']],
            'ativo' => ['de' => $antes['ativo'], 'para' => $depois['ativo']],
            'permissoes' => ['de' => $antes['permissoes'], 'para' => $depois['permissoes']],
        ]);
    }

    private function empresasDisponiveis()
    {
        return Empresa::query()->orderBy('nome')->get(['id', 'nome', 'ativo']);
    }
}
