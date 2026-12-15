<?php

namespace App\Http\Controllers\Documentacao;

use App\Enums\StatusDocumento;
use App\Http\Controllers\Controller;
use App\Http\Requests\Documentacao\FiltroDocumentoRequest;
use App\Models\CategoriaDocumento;
use App\Models\Documento;
use App\Models\Processo;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Visão geral da Central de Documentação: indicadores, alertas de revisão e últimos modificados,
 * sempre limitados ao que o usuário pode ver e aos filtros escolhidos.
 */
class VisaoGeralController extends Controller
{
    private const DIAS_DE_ATUALIZACAO_RECENTE = 7;

    private const LIMITE_DOS_ULTIMOS_MODIFICADOS = 10;

    public function __invoke(FiltroDocumentoRequest $request): View
    {
        Gate::authorize('viewAny', Documento::class);

        $usuario = $request->user();
        $filtros = $request->filtros();
        $base = fn () => Documento::query()->visiveisPara($usuario)->filtrar($filtros);

        // Uma consulta para todas as contagens por status.
        $porStatus = $base()->select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status');
        $hoje = today();
        $antecedencia = (int) config('taskflow.documentacao.revisao.dias_de_antecedencia_do_alerta');
        $ativos = fn () => $base()->where('status', '!=', StatusDocumento::Arquivado->value);

        $indicadores = [
            'total' => (int) $porStatus->sum(),
            'publicados' => (int) ($porStatus[StatusDocumento::Publicado->value] ?? 0),
            'em_elaboracao' => (int) (($porStatus[StatusDocumento::Rascunho->value] ?? 0) + ($porStatus[StatusDocumento::Rejeitado->value] ?? 0)),
            'em_revisao' => (int) ($porStatus[StatusDocumento::EmRevisao->value] ?? 0),
            'aguardando_aprovacao' => (int) ($porStatus[StatusDocumento::AguardandoAprovacao->value] ?? 0),
            'arquivados' => (int) ($porStatus[StatusDocumento::Arquivado->value] ?? 0),
            'revisao_vencida' => $ativos()->whereNotNull('proxima_revisao_em')->whereDate('proxima_revisao_em', '<', $hoje)->count(),
            'revisao_proxima' => $ativos()->whereDate('proxima_revisao_em', '>=', $hoje)->whereDate('proxima_revisao_em', '<=', $hoje->copy()->addDays($antecedencia))->count(),
            'sem_responsavel' => $ativos()->whereNotNull('versao_publicada_id')->whereNull('responsavel_id')->count(),
            'atualizados_recentemente' => $base()->where('atualizado_em', '>=', now()->subDays(self::DIAS_DE_ATUALIZACAO_RECENTE))->count(),
            'processos' => Gate::allows('viewAny', Processo::class)
                ? Processo::query()->visiveisPara($usuario)->when($filtros['empresa_id'] ?? null, fn ($q, $ids) => $q->whereIn('empresa_id', $ids))->count()
                : null,
        ];

        return view('documentacao.visao-geral', [
            'indicadores' => $indicadores,
            'diasDeAtualizacaoRecente' => self::DIAS_DE_ATUALIZACAO_RECENTE,
            'ultimosModificados' => $base()
                ->with(['categoria:id,nome', 'responsavel:id,nome'])
                ->latest('atualizado_em')->latest('id')
                ->limit(self::LIMITE_DOS_ULTIMOS_MODIFICADOS)
                ->get(),
            'filtros' => $filtros,
            'categoriasParaFiltro' => CategoriaDocumento::query()->orderBy('nome')->pluck('nome', 'id')->all(),
            'responsaveisParaFiltro' => Usuario::query()->orderBy('nome')->pluck('nome', 'id')->all(),
            'empresasParaFiltro' => $usuario->empresasAcessiveis()->orderBy('empresas.nome')->pluck('empresas.nome', 'empresas.id')->all(),
        ]);
    }
}
