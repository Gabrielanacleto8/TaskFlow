<?php

namespace App\Http\Controllers\Documentacao;

use App\Enums\StatusProcesso;
use App\Http\Controllers\Controller;
use App\Http\Requests\Documentacao\ProcessoRequest;
use App\Models\Documento;
use App\Models\Processo;
use App\Models\Usuario;
use App\Services\Documentacao\ProcessoService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProcessoController extends Controller
{
    public function __construct(private readonly ProcessoService $processos) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Processo::class);

        $filtros = $request->validate([
            'busca' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(StatusProcesso::class)],
            'empresa_id' => ['nullable', 'integer'],
        ]);

        $processos = Processo::query()
            ->visiveisPara($request->user())
            ->with(['empresa:id,nome', 'responsavel:id,nome'])
            ->withCount('etapas')
            ->when($filtros['busca'] ?? null, fn (Builder $q, $termo) => $q->pesquisar($termo))
            ->when($filtros['status'] ?? null, fn (Builder $q, $status) => $q->where('status', $status))
            ->when($filtros['empresa_id'] ?? null, fn (Builder $q, $id) => $q->where('empresa_id', $id))
            ->orderBy('nome')
            ->paginate($this->itensPorPagina())
            ->withQueryString();

        return view('documentacao.processos.index', [
            'processos' => $processos,
            'filtros' => $filtros,
            'empresas' => $request->user()->empresasAcessiveis()->orderBy('empresas.nome')->pluck('empresas.nome', 'empresas.id'),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Processo::class);

        return view('documentacao.processos.formulario', [
            'processo' => new Processo(['status' => StatusProcesso::EmElaboracao, 'responsavel_id' => $request->user()->id]),
            ...$this->opcoesDoFormulario($request->user()),
        ]);
    }

    public function store(ProcessoRequest $request): JsonResponse|RedirectResponse
    {
        Gate::authorize('create', Processo::class);

        $processo = $this->processos->salvar(new Processo, $request->validated());

        return $this->responderSucesso($request, 'Processo cadastrado. Agora inclua as etapas.', [
            'redirecionar' => route('documentacao.processos.show', $processo),
        ]);
    }

    public function show(Request $request, Processo $processo): View
    {
        Gate::authorize('view', $processo);

        $usuario = $request->user();
        $processo->load([
            'empresa:id,nome', 'responsavel:id,nome', 'participantes:id,nome',
            'documentos' => fn ($q) => $q->visiveisPara($usuario)->select('documentos.id', 'documentos.titulo', 'documentos.tipo', 'documentos.status'),
            'etapas.responsavel:id,nome',
            'etapas.documentos' => fn ($q) => $q->visiveisPara($usuario)->select('documentos.id', 'documentos.titulo'),
            'fluxogramas:id,nome,processo_id',
            'demandas:id,titulo,status',
        ]);

        return view('documentacao.processos.show', ['processo' => $processo]);
    }

    public function edit(Request $request, Processo $processo): View
    {
        Gate::authorize('update', $processo);

        return view('documentacao.processos.formulario', [
            'processo' => $processo->load(['participantes:id', 'documentos:id']),
            ...$this->opcoesDoFormulario($request->user(), $processo),
        ]);
    }

    public function update(ProcessoRequest $request, Processo $processo): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $processo);

        $this->processos->salvar($processo, $request->validated());

        return $this->responderSucesso($request, 'Processo atualizado.');
    }

    public function destroy(Request $request, Processo $processo): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $processo);

        $processo->delete();

        return $this->responderSucesso($request, 'Processo excluído.', ['redirecionar' => route('documentacao.processos.index')]);
    }

    /**
     * @return array<string, mixed>
     */
    private function opcoesDoFormulario(Usuario $usuario, ?Processo $processo = null): array
    {
        return [
            'empresas' => $usuario->empresasAcessiveis()->orderBy('empresas.nome')->get(['empresas.id', 'empresas.nome']),
            'usuarios' => Usuario::query()->where(fn ($q) => $q->where('ativo', true)->orWhere('id', $processo?->responsavel_id))->orderBy('nome')->get(['id', 'nome']),
            'documentosDisponiveis' => Documento::query()->visiveisPara($usuario)->orderBy('titulo')->limit(500)->get(['id', 'titulo']),
        ];
    }
}
