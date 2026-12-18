<?php

namespace App\Http\Controllers\Documentacao;

use App\Exceptions\RegraDeNegocioException;
use App\Http\Controllers\Controller;
use App\Models\Demanda;
use App\Models\Documento;
use App\Models\Processo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Vínculos entre demandas e a documentação (documentos e processos).
 *
 * A demanda passa pelo escopo de acesso por empresa (quem não a enxerga recebe 404);
 * do lado da demanda é preciso poder editá-la, e do lado do documento, poder editá-lo.
 */
class VinculoDemandaController extends Controller
{
    /**
     * Na demanda: vincula um documento ou um processo.
     */
    public function vincularNaDemanda(Request $request, Demanda $demanda): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $demanda);

        $dados = $request->validate([
            'documento_id' => ['nullable', 'required_without:processo_id', 'integer'],
            'processo_id' => ['nullable', 'required_without:documento_id', 'integer'],
        ], ['required_without' => 'Escolha um documento ou um processo.']);

        if (! empty($dados['documento_id'])) {
            $documento = Documento::query()->findOrFail($dados['documento_id']);
            Gate::authorize('view', $documento);
            $this->vincularDocumento($documento, $demanda, $request);

            return $this->responderSucesso($request, 'Documento vinculado à demanda.');
        }

        $processo = Processo::query()->findOrFail($dados['processo_id']);
        Gate::authorize('view', $processo);
        $demanda->processos()->syncWithoutDetaching([$processo->id => ['usuario_id' => $request->user()->id]]);

        return $this->responderSucesso($request, 'Processo vinculado à demanda.');
    }

    public function desvincularDocumentoDaDemanda(Request $request, Demanda $demanda, Documento $documento): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $demanda);
        Gate::authorize('view', $documento);

        $demanda->documentos()->detach($documento->id);

        return $this->responderSucesso($request, 'Vínculo removido.');
    }

    public function desvincularProcessoDaDemanda(Request $request, Demanda $demanda, Processo $processo): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $demanda);
        Gate::authorize('view', $processo);

        $demanda->processos()->detach($processo->id);

        return $this->responderSucesso($request, 'Vínculo removido.');
    }

    /**
     * No documento: vincula uma demanda pelo número.
     */
    public function vincularNoDocumento(Request $request, Documento $documento): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $documento);

        $dados = $request->validate(['demanda_id' => ['required', 'integer']], ['demanda_id.required' => 'Informe o número da demanda.']);

        // O escopo global limita às demandas das empresas que o usuário acessa.
        $demanda = Demanda::query()->find($dados['demanda_id']);
        if ($demanda === null) {
            throw new RegraDeNegocioException('Demanda #'.$dados['demanda_id'].' não encontrada.');
        }

        $this->vincularDocumento($documento, $demanda, $request);

        return $this->responderSucesso($request, 'Demanda #'.$demanda->id.' vinculada.');
    }

    public function desvincularDemandaDoDocumento(Request $request, Documento $documento, Demanda $demanda): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $documento);

        $documento->demandas()->detach($demanda->id);

        return $this->responderSucesso($request, 'Vínculo removido.');
    }

    private function vincularDocumento(Documento $documento, Demanda $demanda, Request $request): void
    {
        $documento->demandas()->syncWithoutDetaching([$demanda->id => ['usuario_id' => $request->user()->id]]);
    }
}
