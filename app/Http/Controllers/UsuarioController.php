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

        return $this->responderSucesso($request, 'Usuário excluído com sucesso.');
    }

    private function empresasDisponiveis()
    {
        return Empresa::query()->orderBy('nome')->get(['id', 'nome', 'ativo']);
    }
}
