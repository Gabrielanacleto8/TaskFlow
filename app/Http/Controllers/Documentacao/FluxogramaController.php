<?php

namespace App\Http\Controllers\Documentacao;

use App\Http\Controllers\Controller;
use App\Http\Requests\Documentacao\DiagramaFluxogramaRequest;
use App\Http\Requests\Documentacao\FluxogramaRequest;
use App\Models\Documento;
use App\Models\Fluxograma;
use App\Models\Processo;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FluxogramaController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Fluxograma::class);

        $busca = trim(mb_substr((string) $request->query('busca'), 0, 100));

        return view('documentacao.fluxogramas.index', [
            'fluxogramas' => Fluxograma::query()
                ->visiveisPara($request->user())
                ->with(['processo:id,nome', 'documento:id,titulo', 'usuario:id,nome'])
                ->when($busca !== '', fn ($q) => $q->pesquisar($busca))
                ->latest('atualizado_em')
                ->paginate($this->itensPorPagina())
                ->withQueryString(),
            'busca' => $busca,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Fluxograma::class);

        return view('documentacao.fluxogramas.formulario', [
            'fluxograma' => new Fluxograma([
                'processo_id' => $request->integer('processo') ?: null,
                'documento_id' => $request->integer('documento') ?: null,
            ]),
            ...$this->opcoes($request->user()),
        ]);
    }

    public function store(FluxogramaRequest $request): JsonResponse|RedirectResponse
    {
        Gate::authorize('create', Fluxograma::class);

        $fluxograma = new Fluxograma($request->validated());
        $fluxograma->usuario_id = $request->user()->id;
        $fluxograma->dados = ['drawflow' => ['Home' => ['data' => []]]];
        $fluxograma->save();

        return $this->responderSucesso($request, 'Fluxograma criado. Monte o diagrama.', [
            'redirecionar' => route('documentacao.fluxogramas.show', $fluxograma),
        ]);
    }

    /**
     * Construtor do diagrama (somente leitura para quem não pode editar).
     */
    public function show(Request $request, Fluxograma $fluxograma): View
    {
        Gate::authorize('view', $fluxograma);

        $usuario = $request->user();

        return view('documentacao.fluxogramas.show', [
            'fluxograma' => $fluxograma->load(['processo:id,nome', 'documento:id,titulo']),
            'podeEditar' => Gate::allows('update', $fluxograma),
            // Vínculos que os elementos "documento" e "processo" podem apontar.
            'documentosDisponiveis' => Documento::query()->visiveisPara($usuario)->orderBy('titulo')->limit(500)->get(['id', 'titulo'])
                ->map(fn (Documento $d) => ['id' => $d->id, 'nome' => $d->titulo, 'url' => route('documentacao.documentos.show', $d)]),
            'processosDisponiveis' => Gate::allows('viewAny', Processo::class)
                ? Processo::query()->visiveisPara($usuario)->orderBy('nome')->limit(500)->get(['id', 'nome'])
                    ->map(fn (Processo $p) => ['id' => $p->id, 'nome' => $p->nome, 'url' => route('documentacao.processos.show', $p)])
                : collect(),
        ]);
    }

    public function edit(Request $request, Fluxograma $fluxograma): View
    {
        Gate::authorize('update', $fluxograma);

        return view('documentacao.fluxogramas.formulario', ['fluxograma' => $fluxograma, ...$this->opcoes($request->user())]);
    }

    public function update(FluxogramaRequest $request, Fluxograma $fluxograma): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $fluxograma);

        $fluxograma->update($request->validated());

        return $this->responderSucesso($request, 'Fluxograma atualizado.');
    }

    public function salvarDiagrama(DiagramaFluxogramaRequest $request, Fluxograma $fluxograma): JsonResponse
    {
        Gate::authorize('update', $fluxograma);

        $fluxograma->dados = $request->diagrama();
        $fluxograma->save();

        return response()->json(['message' => 'Fluxograma salvo.', 'salvo_em' => $fluxograma->atualizado_em?->format('H:i')]);
    }

    public function destroy(Request $request, Fluxograma $fluxograma): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $fluxograma);

        $fluxograma->delete();

        return $this->responderSucesso($request, 'Fluxograma excluído.', ['redirecionar' => route('documentacao.fluxogramas.index')]);
    }

    /**
     * @return array<string, mixed>
     */
    private function opcoes(Usuario $usuario): array
    {
        return [
            'processos' => Processo::query()->visiveisPara($usuario)->orderBy('nome')->limit(500)->get(['id', 'nome']),
            'documentos' => Documento::query()->visiveisPara($usuario)->orderBy('titulo')->limit(500)->get(['id', 'titulo']),
        ];
    }
}
