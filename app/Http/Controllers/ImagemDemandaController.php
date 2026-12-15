<?php

namespace App\Http\Controllers;

use App\Models\Demanda;
use App\Models\ImagemDemanda;
use App\Services\ImagemDemandaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Entrega e exclusão das imagens. Quem pode ver a demanda vê as imagens;
 * quem pode editá-la pode excluí-las.
 */
class ImagemDemandaController extends Controller
{
    public function __construct(private readonly ImagemDemandaService $imagemDemandaService) {}

    public function show(Demanda $demanda, ImagemDemanda $imagem): StreamedResponse
    {
        Gate::authorize('view', $demanda);
        $this->garantirQueAImagemPertenceADemanda($demanda, $imagem);

        return $this->imagemDemandaService->disco()->response($imagem->caminho, $imagem->nome_original, [
            'Content-Type' => $imagem->tipo_mime,
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }

    public function destroy(Request $request, Demanda $demanda, ImagemDemanda $imagem): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $demanda);
        $this->garantirQueAImagemPertenceADemanda($demanda, $imagem);

        $this->imagemDemandaService->excluir($imagem);

        return $this->responderSucesso($request, 'Imagem excluída.');
    }

    /**
     * Impede acessar a imagem de uma demanda pela URL de outra.
     */
    private function garantirQueAImagemPertenceADemanda(Demanda $demanda, ImagemDemanda $imagem): void
    {
        abort_unless($imagem->demanda_id === $demanda->id, Response::HTTP_NOT_FOUND);
    }
}
