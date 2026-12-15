<?php

namespace App\Http\Controllers\Documentacao;

use App\Enums\PermissaoDocumentacao;
use App\Enums\StatusDocumento;
use App\Http\Controllers\Controller;
use App\Models\Documento;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Pendências do fluxo de aprovação e alertas de revisão periódica.
 */
class AprovacaoController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Documento::class);

        $usuario = $request->user();
        $aprova = $usuario->temPermissao(PermissaoDocumentacao::AprovarDocumentos);
        $base = fn () => Documento::query()->visiveisPara($usuario)->with(['autor:id,nome', 'responsavel:id,nome', 'categoria:id,nome'])->oldest('atualizado_em');

        // Revisão: o responsável pelo documento ou quem aprova. Aprovação final: quem aprova.
        $paraRevisar = $base()->where('status', StatusDocumento::EmRevisao->value)
            ->when(! $aprova, fn (Builder $q) => $q->where('responsavel_id', $usuario->id))
            ->limit(100)->get();

        $paraAprovar = $aprova
            ? $base()->where('status', StatusDocumento::AguardandoAprovacao->value)
                ->when(! config('taskflow.documentacao.fluxo.autor_pode_aprovar'), fn (Builder $q) => $q->where('autor_id', '!=', $usuario->id))
                ->limit(100)->get()
            : collect();

        // Documentos do usuário que estão no fluxo ou voltaram para ajustes.
        $meusEmAndamento = $base()
            ->where(fn (Builder $q) => $q->where('autor_id', $usuario->id)->orWhere('responsavel_id', $usuario->id))
            ->whereIn('status', [StatusDocumento::EmRevisao->value, StatusDocumento::AguardandoAprovacao->value, StatusDocumento::Rejeitado->value])
            ->limit(100)->get();

        return view('documentacao.aprovacoes', compact('paraRevisar', 'paraAprovar', 'meusEmAndamento'));
    }

    public function revisoes(Request $request): View
    {
        Gate::authorize('viewAny', Documento::class);

        $situacao = $request->validate(['situacao' => ['nullable', Rule::in(['vencida', 'proxima', 'sem_responsavel'])]])['situacao'] ?? 'vencida';
        $hoje = today();
        $antecedencia = (int) config('taskflow.documentacao.revisao.dias_de_antecedencia_do_alerta');

        $documentos = Documento::query()
            ->visiveisPara($request->user())
            ->where('status', '!=', StatusDocumento::Arquivado->value)
            ->with(['responsavel:id,nome', 'categoria:id,nome'])
            ->when($situacao === 'vencida', fn (Builder $q) => $q->whereDate('proxima_revisao_em', '<', $hoje)->orderBy('proxima_revisao_em'))
            ->when($situacao === 'proxima', fn (Builder $q) => $q->whereDate('proxima_revisao_em', '>=', $hoje)
                ->whereDate('proxima_revisao_em', '<=', $hoje->copy()->addDays($antecedencia))->orderBy('proxima_revisao_em'))
            ->when($situacao === 'sem_responsavel', fn (Builder $q) => $q->whereNotNull('versao_publicada_id')->whereNull('responsavel_id')->orderBy('titulo'))
            ->paginate($this->itensPorPagina())
            ->withQueryString();

        return view('documentacao.revisoes', ['documentos' => $documentos, 'situacao' => $situacao, 'antecedencia' => $antecedencia]);
    }
}
