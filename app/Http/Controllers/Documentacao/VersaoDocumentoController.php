<?php

namespace App\Http\Controllers\Documentacao;

use App\Http\Controllers\Controller;
use App\Models\Documento;
use App\Models\VersaoDocumento;
use App\Services\Documentacao\FluxoDeAprovacaoService;
use App\Services\Documentacao\SanitizadorDeConteudo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Histórico de versões (uma por publicação, imutáveis), comparação e restauração.
 */
class VersaoDocumentoController extends Controller
{
    public function index(Request $request, Documento $documento): View
    {
        Gate::authorize('view', $documento);

        return view('documentacao.versoes.index', [
            'documento' => $documento,
            'versoes' => $documento->versoes()->with('usuario:id,nome')->get(['id', 'documento_id', 'numero', 'titulo', 'usuario_id', 'observacao', 'criado_em']),
            'historico' => $documento->historico()->with(['usuario:id,nome', 'versao:id,numero'])->get(),
            'podeVerRascunho' => $documento->rascunhoVisivelPara($request->user()),
        ]);
    }

    public function show(Documento $documento, VersaoDocumento $versao, SanitizadorDeConteudo $sanitizador): View
    {
        Gate::authorize('view', $documento);
        $this->garantirQueAVersaoPertenceAoDocumento($documento, $versao);

        return view('documentacao.versoes.show', [
            'documento' => $documento,
            'versao' => $versao->load('usuario:id,nome'),
            'leitura' => $sanitizador->prepararParaLeitura((string) $versao->conteudo_html),
        ]);
    }

    /**
     * Compara duas versões (ou uma versão e o rascunho atual). A diferença é calculada no navegador
     * sobre o texto, e exibida como texto (nunca como HTML).
     */
    public function comparar(Request $request, Documento $documento): View
    {
        Gate::authorize('view', $documento);

        $podeVerRascunho = $documento->rascunhoVisivelPara($request->user());
        $versoes = $documento->versoes()->get(['id', 'documento_id', 'numero', 'titulo', 'conteudo_texto', 'criado_em']);

        $dados = $request->validate([
            'de' => ['nullable', 'string', 'max:20'],
            'para' => ['nullable', 'string', 'max:20'],
        ]);

        $resolver = function (?string $chave, ?VersaoDocumento $padrao) use ($versoes, $documento, $podeVerRascunho) {
            if ($chave === 'rascunho' && $podeVerRascunho) {
                return ['chave' => 'rascunho', 'rotulo' => 'Rascunho atual', 'titulo' => $documento->titulo, 'texto' => (string) $documento->conteudo_texto];
            }

            $versao = $versoes->firstWhere('id', (int) $chave) ?? $padrao;

            return $versao ? ['chave' => (string) $versao->id, 'rotulo' => 'Versão '.$versao->numero, 'titulo' => $versao->titulo, 'texto' => (string) $versao->conteudo_texto] : null;
        };

        $de = $resolver($dados['de'] ?? null, $versoes->get(1) ?? $versoes->first());
        $para = $resolver($dados['para'] ?? ($podeVerRascunho ? 'rascunho' : null), $versoes->first());

        return view('documentacao.versoes.comparar', [
            'documento' => $documento,
            'versoes' => $versoes,
            'podeVerRascunho' => $podeVerRascunho,
            'de' => $de,
            'para' => $para,
        ]);
    }

    public function restaurar(Request $request, Documento $documento, VersaoDocumento $versao, FluxoDeAprovacaoService $fluxo): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $documento);
        $this->garantirQueAVersaoPertenceAoDocumento($documento, $versao);

        $fluxo->restaurarVersao($documento, $versao, $request->user());

        return $this->responderSucesso($request, 'Versão '.$versao->numero.' trazida para o rascunho. Publique para que os leitores a vejam.', [
            'redirecionar' => route('documentacao.documentos.edit', $documento),
        ]);
    }

    private function garantirQueAVersaoPertenceAoDocumento(Documento $documento, VersaoDocumento $versao): void
    {
        abort_unless($versao->documento_id === $documento->id, Response::HTTP_NOT_FOUND);
    }
}
