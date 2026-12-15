<?php

namespace App\Http\Controllers\Documentacao;

use App\Enums\StatusDocumento;
use App\Http\Controllers\Controller;
use App\Models\Documento;
use App\Models\Fluxograma;
use App\Models\Processo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pesquisa global da documentação, agrupada por área. Cada grupo respeita as permissões
 * do usuário (mesmos escopos das listagens). Também atende à busca de documentos do editor (links internos).
 */
class PesquisaController extends Controller
{
    public function __invoke(Request $request): View
    {
        Gate::authorize('viewAny', Documento::class);

        $termo = trim(mb_substr((string) $request->query('termo'), 0, 100));
        $limite = (int) config('taskflow.documentacao.resultados_por_grupo_na_pesquisa');
        $grupos = [];

        if (mb_strlen($termo) >= 2) {
            $usuario = $request->user();
            $documentos = Documento::query()->visiveisPara($usuario)->pesquisar($termo)
                ->where('status', '!=', StatusDocumento::Arquivado->value)
                ->with('categoria:id,nome')
                ->latest('atualizado_em')
                ->limit($limite * 4)
                ->get();

            foreach (config('taskflow.documentacao.areas') as $chave => $area) {
                $grupos[$area['rotulo']] = [
                    'itens' => $documentos->filter(fn (Documento $d) => in_array($d->tipo->value, $area['tipos'], true))->take($limite)->values(),
                    'tipo' => 'documento',
                    'mais' => route('documentacao.documentos.index', ['area' => $chave, 'busca' => $termo]),
                ];
            }

            $semArea = $documentos->reject(fn (Documento $d) => collect(config('taskflow.documentacao.areas'))
                ->contains(fn ($area) => in_array($d->tipo->value, $area['tipos'], true)));
            if ($semArea->isNotEmpty()) {
                $grupos['Outros documentos'] = ['itens' => $semArea->take($limite)->values(), 'tipo' => 'documento', 'mais' => route('documentacao.documentos.index', ['busca' => $termo])];
            }

            if (Gate::allows('viewAny', Processo::class)) {
                $grupos['Processos'] = [
                    'itens' => Processo::query()->visiveisPara($usuario)->pesquisar($termo)->orderBy('nome')->limit($limite)->get(['id', 'nome', 'descricao']),
                    'tipo' => 'processo',
                    'mais' => route('documentacao.processos.index', ['busca' => $termo]),
                ];
            }

            if (Gate::allows('viewAny', Fluxograma::class)) {
                $grupos['Fluxogramas'] = [
                    'itens' => Fluxograma::query()->visiveisPara($usuario)->where('nome', 'like', '%'.addcslashes($termo, '\\%_').'%')->orderBy('nome')->limit($limite)->get(['id', 'nome', 'descricao']),
                    'tipo' => 'fluxograma',
                    'mais' => route('documentacao.fluxogramas.index', ['busca' => $termo]),
                ];
            }

            $grupos = array_filter($grupos, fn (array $grupo) => $grupo['itens']->isNotEmpty());
        }

        return view('documentacao.pesquisa', ['termo' => $termo, 'grupos' => $grupos]);
    }

    /**
     * Busca rápida (JSON) usada pelo editor para inserir links para outros documentos.
     */
    public function documentos(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Documento::class);

        $termo = trim(mb_substr((string) $request->query('termo'), 0, 100));

        /** @var Collection<int, Documento> $documentos */
        $documentos = Documento::query()->visiveisPara($request->user())
            ->when($termo !== '', fn ($consulta) => $consulta->pesquisar($termo))
            ->where('status', '!=', StatusDocumento::Arquivado->value)
            ->latest('atualizado_em')
            ->limit(10)
            ->get(['id', 'titulo', 'tipo']);

        return response()->json([
            'documentos' => $documentos->map(fn (Documento $documento) => [
                'id' => $documento->id,
                'titulo' => $documento->titulo,
                'tipo' => $documento->tipo->rotulo(),
                'url' => route('documentacao.documentos.show', $documento, false),
            ]),
        ]);
    }
}
