<?php

namespace App\Http\Controllers\Documentacao;

use App\Http\Controllers\Controller;
use App\Http\Requests\Documentacao\ModeloDocumentoRequest;
use App\Models\ModeloDocumento;
use App\Services\Documentacao\SanitizadorDeConteudo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Modelos de documento: estrutura inicial do editor ao criar um documento.
 * O HTML é higienizado no servidor, como no conteúdo dos documentos.
 */
class ModeloDocumentoController extends Controller
{
    public function __construct(private readonly SanitizadorDeConteudo $sanitizador) {}

    public function index(): View
    {
        Gate::authorize('viewAny', ModeloDocumento::class);

        return view('documentacao.modelos.index', [
            'modelos' => ModeloDocumento::query()->orderByDesc('ativo')->orderBy('nome')->get(['id', 'nome', 'descricao', 'tipo', 'ativo', 'atualizado_em']),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', ModeloDocumento::class);

        return view('documentacao.modelos.formulario', ['modelo' => new ModeloDocumento(['ativo' => true])]);
    }

    public function store(ModeloDocumentoRequest $request): JsonResponse|RedirectResponse
    {
        Gate::authorize('create', ModeloDocumento::class);

        ModeloDocumento::create([...$this->dados($request), 'usuario_id' => $request->user()->id]);

        return $this->responderSucesso($request, 'Modelo cadastrado.', ['redirecionar' => route('documentacao.modelos.index')]);
    }

    public function edit(ModeloDocumento $modelo): View
    {
        Gate::authorize('update', $modelo);

        return view('documentacao.modelos.formulario', ['modelo' => $modelo]);
    }

    public function update(ModeloDocumentoRequest $request, ModeloDocumento $modelo): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $modelo);

        $modelo->update($this->dados($request));

        return $this->responderSucesso($request, 'Modelo atualizado.', ['redirecionar' => route('documentacao.modelos.index')]);
    }

    public function destroy(Request $request, ModeloDocumento $modelo): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $modelo);

        // Documentos criados a partir do modelo guardam uma cópia do conteúdo: excluir o modelo não os afeta.
        $modelo->delete();

        return $this->responderSucesso($request, 'Modelo excluído.');
    }

    /**
     * @return array<string, mixed>
     */
    private function dados(ModeloDocumentoRequest $request): array
    {
        return [
            ...$request->safe()->only(['nome', 'descricao', 'tipo', 'conteudo', 'ativo']),
            'conteudo_html' => $this->sanitizador->higienizar($request->validated('conteudo_html')),
        ];
    }
}
