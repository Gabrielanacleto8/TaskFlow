<?php

namespace App\Http\Controllers\Documentacao;

use App\Http\Controllers\Controller;
use App\Http\Requests\Documentacao\EtapaProcessoRequest;
use App\Models\Documento;
use App\Models\EtapaProcesso;
use App\Models\Processo;
use App\Models\Usuario;
use App\Services\Documentacao\ProcessoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Etapas de um processo: cadastro em modal, exclusão e reordenação (arrastar e soltar).
 */
class EtapaProcessoController extends Controller
{
    public function __construct(private readonly ProcessoService $processos) {}

    public function create(Request $request, Processo $processo): View
    {
        Gate::authorize('update', $processo);

        return $this->formulario($request, $processo, new EtapaProcesso);
    }

    public function store(EtapaProcessoRequest $request, Processo $processo): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $processo);

        $this->processos->salvarEtapa($processo, new EtapaProcesso, $request->validated());

        return $this->responderSucesso($request, 'Etapa incluída.');
    }

    public function edit(Request $request, Processo $processo, EtapaProcesso $etapa): View
    {
        Gate::authorize('update', $processo);
        $this->garantirQueAEtapaPertenceAoProcesso($processo, $etapa);

        return $this->formulario($request, $processo, $etapa->load('documentos:id'));
    }

    public function update(EtapaProcessoRequest $request, Processo $processo, EtapaProcesso $etapa): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $processo);
        $this->garantirQueAEtapaPertenceAoProcesso($processo, $etapa);

        $this->processos->salvarEtapa($processo, $etapa, $request->validated());

        return $this->responderSucesso($request, 'Etapa atualizada.');
    }

    public function destroy(Request $request, Processo $processo, EtapaProcesso $etapa): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $processo);
        $this->garantirQueAEtapaPertenceAoProcesso($processo, $etapa);

        $this->processos->excluirEtapa($processo, $etapa);

        return $this->responderSucesso($request, 'Etapa excluída.');
    }

    public function reordenar(Request $request, Processo $processo): JsonResponse
    {
        Gate::authorize('update', $processo);

        $dados = $request->validate([
            'etapas' => ['required', 'array', 'max:500'],
            'etapas.*' => ['integer', 'distinct'],
        ]);

        $this->processos->reordenarEtapas($processo, $dados['etapas']);

        return response()->json(['message' => 'Ordem das etapas atualizada.']);
    }

    private function formulario(Request $request, Processo $processo, EtapaProcesso $etapa): View
    {
        return view('documentacao.processos.etapa', [
            'processo' => $processo,
            'etapa' => $etapa,
            'usuarios' => Usuario::query()->where(fn ($q) => $q->where('ativo', true)->orWhere('id', $etapa->responsavel_id))->orderBy('nome')->get(['id', 'nome']),
            'documentosDisponiveis' => Documento::query()->visiveisPara($request->user())->orderBy('titulo')->limit(500)->get(['id', 'titulo']),
        ]);
    }

    private function garantirQueAEtapaPertenceAoProcesso(Processo $processo, EtapaProcesso $etapa): void
    {
        abort_unless($etapa->processo_id === $processo->id, Response::HTTP_NOT_FOUND);
    }
}
