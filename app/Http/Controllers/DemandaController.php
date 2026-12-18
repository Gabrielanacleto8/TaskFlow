<?php

namespace App\Http\Controllers;

use App\Enums\PrioridadeDemanda;
use App\Enums\StatusDemanda;
use App\Http\Requests\AlterarStatusDemandaRequest;
use App\Http\Requests\DemandaRequest;
use App\Http\Requests\FiltroDemandaRequest;
use App\Models\Demanda;
use App\Models\Documento;
use App\Models\Empresa;
use App\Models\Processo;
use App\Models\Usuario;
use App\Services\DemandaService;
use App\Tabelas\TabelaDoHistorico;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DemandaController extends Controller
{
    private const RELACIONAMENTOS_DA_LISTAGEM = ['empresa:id,nome', 'responsavel:id,nome'];

    /** Chave da sessão que guarda a última visualização escolhida no Acompanhamento. */
    private const CHAVE_DA_VISUALIZACAO = 'acompanhamento.visualizacao';

    public function __construct(private readonly DemandaService $demandaService) {}

    /**
     * Entrada do módulo Acompanhamento: abre a última visualização usada (quadro por padrão),
     * mantendo os filtros recebidos.
     */
    public function acompanhamento(Request $request): RedirectResponse
    {
        Gate::authorize('viewAny', Demanda::class);

        $rotaDaVisualizacao = $request->session()->get(self::CHAVE_DA_VISUALIZACAO) === 'tabela'
            ? 'demandas.index'
            : 'demandas.kanban';

        return redirect()->route($rotaDaVisualizacao, $request->query());
    }

    /**
     * Acompanhamento em tabela: só as demandas em aberto. As concluídas vão para o Histórico.
     */
    public function index(FiltroDemandaRequest $request): View
    {
        Gate::authorize('viewAny', Demanda::class);
        $request->session()->put(self::CHAVE_DA_VISUALIZACAO, 'tabela');

        return view('demandas.index', [
            ...$this->listagemPaginada($request, Demanda::query()->emAberto(), 'id'),
            // Resumo do topo da página ("8 em aberto · 2 atrasadas"), com os mesmos filtros da tabela.
            'totalDeAtrasadas' => Demanda::query()->emAberto()->filtrar($request->filtros())->atrasadas()->count(),
        ]);
    }

    /**
     * Histórico: demandas concluídas, das entregues mais recentemente para as mais antigas.
     */
    public function historico(Request $request): View
    {
        Gate::authorize('viewAny', Demanda::class);

        return view('demandas.historico', ['grade' => (new TabelaDoHistorico($request->user()))->definicao($request)]);
    }

    /**
     * Acompanhamento em quadro Kanban, com uma coluna por status.
     */
    public function kanban(FiltroDemandaRequest $request): View
    {
        Gate::authorize('viewAny', Demanda::class);
        $request->session()->put(self::CHAVE_DA_VISUALIZACAO, 'quadro');

        $filtros = $request->filtros();

        $demandasAbertas = Demanda::query()
            ->filtrar($filtros)
            ->emAberto()
            ->with(self::RELACIONAMENTOS_DA_LISTAGEM)
            ->withCount('imagens')
            ->ordenarPorPrioridade()
            ->orderByRaw('prazo IS NULL')
            ->orderBy('prazo')
            ->get();

        $demandasConcluidas = Demanda::query()
            ->filtrar($filtros)
            ->concluidas()
            ->with(self::RELACIONAMENTOS_DA_LISTAGEM)
            ->withCount('imagens')
            ->latest('concluida_em')
            ->limit(config('taskflow.limite_concluidas_kanban'))
            ->get();

        // Com filtro de status, o quadro mostra apenas as colunas escolhidas, na ordem do fluxo.
        $statusExibidos = isset($filtros['status'])
            ? array_values(array_filter(StatusDemanda::cases(), fn (StatusDemanda $status) => in_array($status->value, $filtros['status'], true)))
            : StatusDemanda::cases();

        return view('demandas.kanban', [
            'filtros' => $filtros,
            'statusExibidos' => $statusExibidos,
            'demandasPorStatus' => $demandasAbertas->concat($demandasConcluidas)
                ->groupBy(fn (Demanda $demanda) => $demanda->status->value),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Demanda::class);

        return view('demandas.formulario', [
            'demanda' => new Demanda(['prioridade' => PrioridadeDemanda::Media]),
            ...$this->opcoesDoFormulario(),
        ]);
    }

    public function store(DemandaRequest $request): JsonResponse|RedirectResponse
    {
        Gate::authorize('create', Demanda::class);

        $this->demandaService->criar($request->validated(), $request->user());

        return $this->responderSucesso($request, 'Demanda criada com sucesso.');
    }

    public function show(Demanda $demanda): View
    {
        Gate::authorize('view', $demanda);

        $demanda->load(['empresa', 'responsavel', 'imagens', 'historicoMovimentacoes.usuario:id,nome']);

        return view('demandas.detalhes', ['demanda' => $demanda, ...$this->documentacaoDaDemanda($demanda)]);
    }

    public function edit(Demanda $demanda): View
    {
        Gate::authorize('update', $demanda);

        return view('demandas.formulario', [
            'demanda' => $demanda,
            ...$this->opcoesDoFormulario($demanda),
        ]);
    }

    public function update(DemandaRequest $request, Demanda $demanda): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $demanda);

        $this->demandaService->atualizar($demanda, $request->validated(), $request->user());

        return $this->responderSucesso($request, 'Demanda atualizada com sucesso.');
    }

    public function destroy(Request $request, Demanda $demanda): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $demanda);

        $this->demandaService->excluir($demanda);

        return $this->responderSucesso($request, 'Demanda excluída com sucesso.');
    }

    public function alterarStatus(AlterarStatusDemandaRequest $request, Demanda $demanda): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $demanda);

        $this->demandaService->alterarStatus($demanda, $request->novoStatus(), $request->user());

        return $this->responderComCartao($request, $demanda, 'Status atualizado para "'.$demanda->status->rotulo().'".');
    }

    public function concluir(Request $request, Demanda $demanda): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $demanda);

        $this->demandaService->concluir($demanda, $request->user());

        return $this->responderComCartao($request, $demanda, 'Demanda finalizada e enviada para o Histórico.');
    }

    /**
     * Finaliza de uma vez as demandas selecionadas na tabela do Acompanhamento.
     * Só considera as demandas em aberto que o usuário pode acessar (escopo global por empresa).
     */
    public function finalizarEmLote(Request $request): JsonResponse|RedirectResponse
    {
        $dados = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer', 'distinct'],
        ], [
            'ids.required' => 'Selecione ao menos uma demanda.',
            'ids.min' => 'Selecione ao menos uma demanda.',
            'ids.max' => 'Selecione no máximo 200 demandas por vez.',
        ]);

        $demandas = Demanda::query()->emAberto()->whereKey($dados['ids'])->get();

        foreach ($demandas as $demanda) {
            Gate::authorize('update', $demanda);
        }

        $quantidade = $this->demandaService->finalizarEmLote($demandas, $request->user());

        $mensagem = $quantidade === 1
            ? '1 demanda finalizada e enviada para o Histórico.'
            : $quantidade.' demandas finalizadas e enviadas para o Histórico.';

        return $this->responderSucesso($request, $mensagem, ['finalizadas' => $quantidade]);
    }

    public function reabrir(Request $request, Demanda $demanda): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $demanda);

        $this->demandaService->reabrir($demanda, $request->user());

        return $this->responderComCartao($request, $demanda, 'Demanda reaberta e de volta ao Acompanhamento.');
    }

    /**
     * Devolve, junto com a mensagem, o cartão atualizado para que o Kanban
     * seja atualizado sem recarregar a página.
     */
    private function responderComCartao(Request $request, Demanda $demanda, string $mensagem): JsonResponse|RedirectResponse
    {
        $demanda->load(self::RELACIONAMENTOS_DA_LISTAGEM)->loadCount('imagens');

        return $this->responderSucesso($request, $mensagem, [
            'status' => $demanda->status->value,
            'cartao' => view('demandas.partes.cartao', ['demanda' => $demanda])->render(),
        ]);
    }

    /**
     * Empresas e usuários ativos, mais os vínculos atuais da demanda em edição
     * (que podem ter sido inativados depois do cadastro).
     *
     * Também traz os módulos e os solicitantes já usados, como sugestão.
     *
     * @return array{empresas: Collection, usuarios: Collection, modulosSugeridos: Collection, solicitantesSugeridos: Collection}
     */
    private function opcoesDoFormulario(?Demanda $demanda = null): array
    {
        return [
            'modulosSugeridos' => Demanda::query()
                ->whereNotNull('modulo')
                ->distinct()
                ->orderBy('modulo')
                ->limit(200)
                ->pluck('modulo'),
            'solicitantesSugeridos' => Demanda::query()
                ->whereNotNull('solicitante')
                ->distinct()
                ->orderBy('solicitante')
                ->limit(200)
                ->pluck('solicitante'),
            'empresas' => request()->user()->empresasAcessiveis()
                ->where(fn ($q) => $q->where('empresas.ativo', true)->orWhere('empresas.id', $demanda?->empresa_id))
                ->orderBy('empresas.nome')
                ->get(['empresas.id', 'empresas.nome', 'empresas.ativo']),
            'usuarios' => Usuario::query()
                ->where(fn (Builder $q) => $q->where('ativo', true)->orWhere('id', $demanda?->responsavel_id))
                ->orderBy('nome')
                ->get(['id', 'nome', 'ativo']),
        ];
    }

    /**
     * Consulta filtrada, ordenada e paginada (tabela do Acompanhamento e Histórico).
     *
     * @param  Builder<Demanda>  $consulta
     * @return array{demandas: LengthAwarePaginator, filtros: array<string, mixed>, ordenacao: array{coluna: string, direcao: string}}
     */
    private function listagemPaginada(FiltroDemandaRequest $request, Builder $consulta, string $colunaPadrao): array
    {
        $ordenacao = $request->ordenacao($colunaPadrao);

        $consulta->filtrar($request->filtros())->with(self::RELACIONAMENTOS_DA_LISTAGEM);
        $this->aplicarOrdenacao($consulta, $ordenacao['coluna'], $ordenacao['direcao']);

        return [
            'demandas' => $consulta->paginate($this->itensPorPagina())->withQueryString(),
            'filtros' => $request->filtros(),
            'ordenacao' => $ordenacao,
        ];
    }

    private function aplicarOrdenacao(Builder $consulta, string $coluna, string $direcao): void
    {
        match ($coluna) {
            'empresa' => $consulta->orderBy(
                Empresa::select('nome')->whereColumn('empresas.id', 'demandas.empresa_id'),
                $direcao,
            ),
            'responsavel' => $consulta->orderBy(
                Usuario::select('nome')->whereColumn('usuarios.id', 'demandas.responsavel_id'),
                $direcao,
            ),
            'prioridade' => $consulta->ordenarPorPrioridade($direcao),
            default => $consulta->orderBy($coluna, $direcao),
        };

        if ($coluna !== 'id') {
            $consulta->orderByDesc('id');
        }
    }

    /**
     * Documentos e processos vinculados (só os que o usuário pode ver) e as opções para novos vínculos.
     *
     * @return array<string, mixed>
     */
    private function documentacaoDaDemanda(Demanda $demanda): array
    {
        $usuario = auth()->user();

        if (! Gate::allows('viewAny', Documento::class)) {
            return ['documentacao' => null];
        }

        $documentos = $demanda->documentos()->visiveisPara($usuario)->orderBy('titulo')->get(['documentos.id', 'documentos.titulo', 'documentos.tipo', 'documentos.status']);
        $processos = Gate::allows('viewAny', Processo::class)
            ? $demanda->processos()->visiveisPara($usuario)->orderBy('nome')->get(['processos.id', 'processos.nome'])
            : collect();
        $podeVincular = Gate::allows('update', $demanda);

        return ['documentacao' => [
            'documentos' => $documentos,
            'processos' => $processos,
            'podeVincular' => $podeVincular,
            'documentosDisponiveis' => $podeVincular
                ? Documento::query()->visiveisPara($usuario)->whereNotIn('documentos.id', $documentos->pluck('id'))->orderBy('titulo')->limit(500)->get(['id', 'titulo'])
                : collect(),
            'processosDisponiveis' => $podeVincular && Gate::allows('viewAny', Processo::class)
                ? Processo::query()->visiveisPara($usuario)->whereNotIn('processos.id', $processos->pluck('id'))->orderBy('nome')->limit(500)->get(['id', 'nome'])
                : collect(),
        ]];
    }
}
