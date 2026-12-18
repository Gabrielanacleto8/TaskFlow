<?php

namespace App\Http\Controllers;

use App\Enums\AcaoCofre;
use App\Enums\CampoSecreto;
use App\Enums\TipoCredencial;
use App\Http\Requests\CredencialRequest;
use App\Models\Credencial;
use App\Services\Cofre\RegistradorDoCofre;
use App\Tabelas\TabelaDeRegistrosDoCofre;
use App\Tabelas\TabelaDoCofre;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Cofre de senhas. Nenhuma tela recebe os segredos: listagem, detalhes e formulário mostram
 * apenas se cada campo está preenchido. O valor só sai por revelar(), que registra o acesso.
 */
class CredencialController extends Controller
{
    public function __construct(private readonly RegistradorDoCofre $registrador) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Credencial::class);

        return view('cofre.index', ['grade' => (new TabelaDoCofre($request->user()))->definicao($request)]);
    }

    public function show(Request $request, Credencial $credencial): View
    {
        Gate::authorize('view', $credencial);

        $credencial->load(['empresa:id,nome', 'dono:id,nome', 'atualizadoPor:id,nome']);

        $registros = $request->user()->can('verRegistros', $credencial)
            ? $credencial->registros()->with('usuario:id,nome')->latest('registrado_em')->latest('id')
                ->limit(config('taskflow.cofre.registros_nos_detalhes'))->get()
            : null;

        return view('cofre.detalhes', ['credencial' => $credencial, 'registros' => $registros]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Credencial::class);

        return view('cofre.formulario', [
            'credencial' => new Credencial(['tipo' => TipoCredencial::Sistema]),
            'empresas' => $this->empresasParaCompartilhar($request),
        ]);
    }

    public function store(CredencialRequest $request): JsonResponse|RedirectResponse
    {
        Gate::authorize('create', Credencial::class);

        DB::transaction(function () use ($request) {
            $credencial = new Credencial($request->dadosDaCredencial());
            $credencial->dono_id = $request->user()->id;
            $credencial->atualizado_por_id = $request->user()->id;
            $credencial->senha_alterada_em = $credencial->getAttributes()['senha'] !== null ? now() : null;
            $credencial->save();

            $this->registrador->registrar($request, $credencial, AcaoCofre::Criou);
        });

        return $this->responderSucesso($request, 'Credencial guardada no cofre.');
    }

    public function edit(Request $request, Credencial $credencial): View
    {
        Gate::authorize('update', $credencial);

        return view('cofre.formulario', [
            'credencial' => $credencial,
            'empresas' => $this->empresasParaCompartilhar($request),
        ]);
    }

    public function update(CredencialRequest $request, Credencial $credencial): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $credencial);

        DB::transaction(function () use ($request, $credencial) {
            $credencial->fill($request->dadosDaCredencial());

            // Uma credencial de empresa que vira privada passa a ser de quem a tornou privada
            // (senão ninguém mais conseguiria vê-la).
            if ($credencial->isDirty('empresa_id') && $credencial->empresa_id === null) {
                $credencial->dono_id = $request->user()->id;
            }

            if (array_key_exists('senha', $request->dadosDaCredencial())) {
                $credencial->senha_alterada_em = $credencial->getAttributes()['senha'] !== null ? now() : null;
            }

            $credencial->atualizado_por_id = $request->user()->id;
            $credencial->save();

            $this->registrador->registrar($request, $credencial, AcaoCofre::Editou);
        });

        return $this->responderSucesso($request, 'Credencial atualizada.');
    }

    public function destroy(Request $request, Credencial $credencial): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $credencial);

        DB::transaction(function () use ($request, $credencial) {
            $this->registrador->registrar($request, $credencial, AcaoCofre::Excluiu);
            $credencial->delete();
        });

        return $this->responderSucesso($request, 'Credencial excluída do cofre.');
    }

    /**
     * Entrega o valor de um campo secreto e registra quem o viu ou copiou.
     * Só por POST (protegido por CSRF), com limite de tentativas e sem cache (ver as rotas).
     */
    public function revelar(Request $request, Credencial $credencial): JsonResponse
    {
        Gate::authorize('view', $credencial);

        $dados = $request->validate([
            'campo' => ['required', Rule::enum(CampoSecreto::class)],
            'acao' => ['required', Rule::in(['revelar', 'copiar'])],
        ]);

        $campo = CampoSecreto::from($dados['campo']);
        $acao = $dados['acao'] === 'copiar' ? AcaoCofre::Copiou : AcaoCofre::Revelou;

        $this->registrador->registrar($request, $credencial, $acao, $campo);

        // O middleware cache.headers só atua em GET: aqui o "no-store" é definido na própria resposta.
        return response()->json(['valor' => $credencial->{$campo->value} ?? ''])
            ->header('Cache-Control', 'no-store, private')
            ->header('Pragma', 'no-cache');
    }

    /**
     * Registro geral de acessos (administradores). As credenciais privadas ficam de fora:
     * nem o título delas é exibido a outras pessoas.
     */
    public function registros(Request $request): View
    {
        Gate::authorize('verRegistroGeral', Credencial::class);

        return view('cofre.registros', ['grade' => (new TabelaDeRegistrosDoCofre($request->user()))->definicao($request)]);
    }

    /**
     * Empresas que o usuário pode escolher em "Quem pode ver" (vazio: só credenciais privadas).
     */
    private function empresasParaCompartilhar(Request $request)
    {
        $usuario = $request->user();

        return $usuario->can('compartilhar', Credencial::class)
            ? $usuario->empresasAcessiveis()->orderBy('empresas.nome')->get(['empresas.id', 'empresas.nome'])
            : collect();
    }
}
