<?php

namespace App\Http\Controllers\Documentacao;

use App\Http\Controllers\Controller;
use App\Http\Requests\Documentacao\AnexoDocumentoRequest;
use App\Models\AnexoDocumento;
use App\Models\Documento;
use App\Services\Documentacao\AnexoDocumentoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Anexos (e imagens do editor) guardados no disco privado. Só quem vê o documento baixa;
 * só quem edita envia ou exclui. Nada fica acessível por URL pública.
 */
class AnexoDocumentoController extends Controller
{
    public function __construct(private readonly AnexoDocumentoService $anexos) {}

    public function store(AnexoDocumentoRequest $request, Documento $documento): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $documento);

        $criados = $this->anexos->armazenar($documento, $request->file('arquivos'), $request->user());

        return $this->responderSucesso($request, count($criados) === 1 ? 'Anexo enviado.' : count($criados).' anexos enviados.', [
            'anexos' => array_map(fn (AnexoDocumento $anexo) => [
                'id' => $anexo->id,
                'nome' => $anexo->nome_original,
                'tamanho' => $anexo->tamanhoLegivel(),
                'imagem' => $anexo->eImagem(),
                'url' => route('documentacao.anexos.show', [$documento, $anexo]),
                'url_exclusao' => route('documentacao.anexos.destroy', [$documento, $anexo]),
            ], $criados),
        ]);
    }

    public function show(Request $request, Documento $documento, AnexoDocumento $anexo): StreamedResponse
    {
        Gate::authorize('view', $documento);
        $this->garantirQueOAnexoPertenceAoDocumento($documento, $anexo);

        // Formatos que o navegador não deve interpretar são sempre baixados.
        $disposicao = $anexo->podeSerExibidoNoNavegador() && ! $request->boolean('baixar') ? 'inline' : 'attachment';

        return $this->anexos->disco()->response($anexo->caminho, $anexo->nome_original, [
            'Content-Type' => $anexo->tipo_mime,
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox",
        ], $disposicao);
    }

    public function destroy(Request $request, Documento $documento, AnexoDocumento $anexo): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $documento);
        $this->garantirQueOAnexoPertenceAoDocumento($documento, $anexo);

        $this->anexos->excluir($anexo);

        return $this->responderSucesso($request, 'Anexo excluído.');
    }

    private function garantirQueOAnexoPertenceAoDocumento(Documento $documento, AnexoDocumento $anexo): void
    {
        abort_unless($anexo->documento_id === $documento->id, Response::HTTP_NOT_FOUND);
    }
}
