<?php

namespace App\Http\Controllers\Documentacao;

use App\Exceptions\RegraDeNegocioException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Documentacao\CategoriaDocumentoRequest;
use App\Models\CategoriaDocumento;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CategoriaDocumentoController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', CategoriaDocumento::class);

        $busca = trim((string) $request->query('busca'));

        return view('documentacao.categorias.index', [
            'categorias' => CategoriaDocumento::query()
                ->withCount('documentos')
                ->when($busca !== '', fn ($consulta) => $consulta->where('nome', 'like', '%'.addcslashes($busca, '\\%_').'%'))
                ->orderBy('nome')
                ->paginate($this->itensPorPagina())
                ->withQueryString(),
            'busca' => $busca,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', CategoriaDocumento::class);

        return view('documentacao.categorias.formulario', ['categoria' => new CategoriaDocumento(['ativo' => true])]);
    }

    public function store(CategoriaDocumentoRequest $request): JsonResponse|RedirectResponse
    {
        Gate::authorize('create', CategoriaDocumento::class);

        CategoriaDocumento::create($request->validated());

        return $this->responderSucesso($request, 'Categoria cadastrada.');
    }

    public function edit(CategoriaDocumento $categoria): View
    {
        Gate::authorize('update', $categoria);

        return view('documentacao.categorias.formulario', ['categoria' => $categoria]);
    }

    public function update(CategoriaDocumentoRequest $request, CategoriaDocumento $categoria): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $categoria);

        $categoria->update($request->validated());

        return $this->responderSucesso($request, 'Categoria atualizada.');
    }

    public function destroy(Request $request, CategoriaDocumento $categoria): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $categoria);

        if ($categoria->documentos()->exists()) {
            throw new RegraDeNegocioException('Esta categoria possui documentos. Mova os documentos para outra categoria ou apenas inative-a.');
        }

        $categoria->delete();

        return $this->responderSucesso($request, 'Categoria excluída.');
    }
}
