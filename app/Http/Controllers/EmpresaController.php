<?php

namespace App\Http\Controllers;

use App\Exceptions\RegraDeNegocioException;
use App\Http\Requests\EmpresaRequest;
use App\Models\Credencial;
use App\Models\Empresa;
use App\Tabelas\TabelaDeEmpresas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EmpresaController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Empresa::class);

        return view('empresas.index', ['grade' => (new TabelaDeEmpresas($request->user()))->definicao($request)]);
    }

    public function create(): View
    {
        Gate::authorize('create', Empresa::class);

        return view('empresas.formulario', ['empresa' => new Empresa(['ativo' => true])]);
    }

    public function store(EmpresaRequest $request): JsonResponse|RedirectResponse
    {
        Gate::authorize('create', Empresa::class);

        Empresa::create($request->validated());

        return $this->responderSucesso($request, 'Empresa cadastrada com sucesso.');
    }

    public function edit(Empresa $empresa): View
    {
        Gate::authorize('update', $empresa);

        return view('empresas.formulario', ['empresa' => $empresa]);
    }

    public function update(EmpresaRequest $request, Empresa $empresa): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $empresa);

        $empresa->update($request->validated());

        return $this->responderSucesso($request, 'Empresa atualizada com sucesso.');
    }

    public function destroy(Request $request, Empresa $empresa): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $empresa);

        if ($empresa->demandas()->exists()) {
            throw new RegraDeNegocioException(
                'Esta empresa possui demandas vinculadas. Transfira ou exclua as demandas antes, ou apenas inative a empresa.'
            );
        }

        if (Credencial::query()->where('empresa_id', $empresa->id)->exists()) {
            throw new RegraDeNegocioException(
                'Esta empresa possui credenciais no cofre de senhas. Exclua ou mova as credenciais antes, ou apenas inative a empresa.'
            );
        }

        $empresa->delete();

        return $this->responderSucesso($request, 'Empresa excluída com sucesso.');
    }
}
