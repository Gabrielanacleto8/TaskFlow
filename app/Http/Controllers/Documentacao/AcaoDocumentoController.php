<?php

namespace App\Http\Controllers\Documentacao;

use App\Http\Controllers\Controller;
use App\Http\Requests\Documentacao\DecisaoDocumentoRequest;
use App\Http\Requests\Documentacao\SalvarRascunhoRequest;
use App\Models\Documento;
use App\Services\Documentacao\DocumentoService;
use App\Services\Documentacao\FluxoDeAprovacaoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Ações sobre um documento: salvamento do rascunho, cópia, arquivamento, favoritos,
 * decisões do fluxo de aprovação e registro da revisão periódica.
 */
class AcaoDocumentoController extends Controller
{
    public function __construct(
        private readonly DocumentoService $documentos,
        private readonly FluxoDeAprovacaoService $fluxo,
    ) {}

    /**
     * Salvamento automático do editor. Responde com a nova revisão do rascunho.
     */
    public function salvarRascunho(SalvarRascunhoRequest $request, Documento $documento): JsonResponse
    {
        Gate::authorize('update', $documento);

        $atualizado = $this->documentos->salvarRascunho(
            $documento,
            $request->validated('conteudo'),
            $request->validated('conteudo_html'),
            (int) $request->validated('revisao'),
            $request->validated('titulo'),
        );

        return response()->json([
            'message' => 'Rascunho salvo.',
            'revisao' => $atualizado->revisao_do_rascunho,
            'status' => $atualizado->status->value,
            'status_rotulo' => $atualizado->status->rotulo(),
            'salvo_em' => $atualizado->atualizado_em?->format('H:i'),
        ]);
    }

    public function duplicar(Request $request, Documento $documento): JsonResponse|RedirectResponse
    {
        Gate::authorize('duplicar', $documento);

        $copia = $this->documentos->duplicar($documento, $request->user());

        return $this->responderSucesso($request, 'Cópia criada como rascunho.', [
            'redirecionar' => route('documentacao.documentos.edit', $copia),
        ]);
    }

    public function arquivar(Request $request, Documento $documento): JsonResponse|RedirectResponse
    {
        Gate::authorize('arquivar', $documento);

        $this->documentos->arquivar($documento, $request->user(), $request->string('observacao')->limit(1000, '')->toString() ?: null);

        return $this->responderSucesso($request, 'Documento arquivado. Ele continua disponível na aba Arquivados.');
    }

    public function restaurar(Request $request, Documento $documento): JsonResponse|RedirectResponse
    {
        Gate::authorize('restaurar', $documento);

        $this->documentos->restaurar($documento, $request->user());

        return $this->responderSucesso($request, 'Documento restaurado.');
    }

    public function favoritar(Request $request, Documento $documento): JsonResponse|RedirectResponse
    {
        Gate::authorize('view', $documento);

        $favorito = $this->documentos->alternarFavorito($documento, $request->user());

        return $this->responderSucesso($request, $favorito ? 'Adicionado aos favoritos.' : 'Removido dos favoritos.', ['favorito' => $favorito]);
    }

    /**
     * Decisões do fluxo: cada uma tem sua própria regra de autorização na DocumentoPolicy.
     */
    public function decidir(DecisaoDocumentoRequest $request, Documento $documento): JsonResponse|RedirectResponse
    {
        $usuario = $request->user();
        $observacao = $request->validated('observacao');

        [$habilidade, $mensagem] = match ($request->validated('decisao')) {
            'enviar_para_revisao' => ['enviarParaRevisao', 'Documento enviado para o fluxo de aprovação.'],
            'aprovar_revisao' => ['revisar', 'Revisão aprovada. O documento aguarda a aprovação final.'],
            'devolver' => ['revisar', 'Documento devolvido ao autor para ajustes.'],
            'publicar' => ['aprovar', 'Documento aprovado e publicado. Uma nova versão foi registrada.'],
            'rejeitar' => ['aprovar', 'Publicação rejeitada.'],
        };

        Gate::authorize($habilidade, $documento);

        match ($request->validated('decisao')) {
            'enviar_para_revisao' => $this->fluxo->enviarParaRevisao($documento, $usuario, $observacao),
            'aprovar_revisao' => $this->fluxo->aprovarRevisao($documento, $usuario, $observacao),
            'devolver' => $this->fluxo->devolverParaAjustes($documento, $usuario, (string) $observacao),
            'publicar' => $this->fluxo->aprovarEPublicar($documento, $usuario, $observacao),
            'rejeitar' => $this->fluxo->rejeitar($documento, $usuario, (string) $observacao),
        };

        return $this->responderSucesso($request, $mensagem);
    }

    /**
     * Registra que o conteúdo publicado foi conferido e continua válido (reinicia o prazo).
     */
    public function registrarRevisaoPeriodica(Request $request, Documento $documento): JsonResponse|RedirectResponse
    {
        Gate::authorize('registrarRevisaoPeriodica', $documento);

        $observacao = $request->string('observacao')->trim()->limit(1000, '')->toString();

        $this->fluxo->registrarRevisaoPeriodica($documento, $request->user(), $observacao ?: null);

        return $this->responderSucesso($request, 'Revisão periódica registrada.');
    }
}
