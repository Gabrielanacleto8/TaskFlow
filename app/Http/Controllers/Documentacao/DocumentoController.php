<?php

namespace App\Http\Controllers\Documentacao;

use App\Enums\StatusDocumento;
use App\Enums\VisibilidadeDocumento;
use App\Http\Controllers\Controller;
use App\Http\Requests\Documentacao\DocumentoRequest;
use App\Http\Requests\Documentacao\FiltroDocumentoRequest;
use App\Models\CategoriaDocumento;
use App\Models\Demanda;
use App\Models\Documento;
use App\Models\ModeloDocumento;
use App\Models\Usuario;
use App\Services\Documentacao\DocumentoService;
use App\Services\Documentacao\SanitizadorDeConteudo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Documentos: listagem por área, criação (em branco, por modelo ou a partir de uma demanda),
 * leitura, editor, propriedades e exclusão.
 */
class DocumentoController extends Controller
{
    private const RELACIONAMENTOS_DA_LISTAGEM = ['categoria:id,nome', 'responsavel:id,nome', 'empresa:id,nome', 'tags:id,nome'];

    public function __construct(private readonly DocumentoService $documentos) {}

    public function index(FiltroDocumentoRequest $request): View
    {
        Gate::authorize('viewAny', Documento::class);

        $usuario = $request->user();
        $area = $request->area();
        $filtros = $request->filtros();
        $ordenacao = $request->ordenacao();

        $consulta = Documento::query()
            ->visiveisPara($usuario)
            ->filtrar($filtros)
            ->with(self::RELACIONAMENTOS_DA_LISTAGEM)
            ->withExists(['favoritadoPor as favorito' => fn (Builder $q) => $q->where('usuarios.id', $usuario->id)]);

        match ($area) {
            'favoritos' => $consulta->whereHas('favoritadoPor', fn (Builder $q) => $q->where('usuarios.id', $usuario->id)),
            'meus' => $consulta->where(fn (Builder $q) => $q->where('autor_id', $usuario->id)->orWhere('responsavel_id', $usuario->id)),
            'arquivados' => $consulta->where('status', StatusDocumento::Arquivado->value),
            null => null,
            default => $consulta->daArea($area),
        };

        // Arquivados ficam fora das listas, exceto na própria aba ou quando filtrados de propósito.
        if ($area !== 'arquivados' && ! in_array(StatusDocumento::Arquivado->value, $filtros['status'] ?? [], true)) {
            $consulta->where('status', '!=', StatusDocumento::Arquivado->value);
        }

        $this->aplicarOrdenacao($consulta, $ordenacao['coluna'], $ordenacao['direcao']);

        return view('documentacao.documentos.index', [
            'documentos' => $consulta->paginate($this->itensPorPagina())->withQueryString(),
            'filtros' => $filtros,
            'ordenacao' => $ordenacao,
            'area' => $area,
            ...$this->opcoesDeFiltro($usuario),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Documento::class);

        $demanda = $request->filled('demanda') ? Demanda::query()->find($request->integer('demanda')) : null;

        $documento = new Documento([
            'visibilidade' => VisibilidadeDocumento::Todos,
            'responsavel_id' => $request->user()->id,
            'tipo' => $request->query('tipo'),
            'titulo' => $demanda ? 'Documentação: '.$demanda->titulo : null,
            'resumo' => $demanda ? \Illuminate\Support\Str::limit((string) $demanda->descricao, 480) : null,
            'empresa_id' => $demanda?->empresa_id,
            'modulo' => $demanda?->modulo,
        ]);

        return view('documentacao.documentos.formulario', [
            'documento' => $documento,
            'demanda' => $demanda,
            'modelos' => ModeloDocumento::query()->ativos()->orderBy('nome')->get(['id', 'nome', 'descricao', 'tipo']),
            'modeloSelecionado' => $request->integer('modelo') ?: null,
            ...$this->opcoesDoFormulario($request->user()),
        ]);
    }

    public function store(DocumentoRequest $request): JsonResponse|RedirectResponse
    {
        Gate::authorize('create', Documento::class);

        $modelo = $request->filled('modelo_id') ? ModeloDocumento::query()->ativos()->findOrFail($request->integer('modelo_id')) : null;

        // A demanda passa pelo escopo de acesso por empresa: só vincula o que o usuário enxerga.
        $demanda = null;
        if ($request->filled('demanda_id')) {
            $demanda = Demanda::query()->findOrFail($request->integer('demanda_id'));
            Gate::authorize('update', $demanda);
        }

        $documento = $this->documentos->criar($request->propriedades(), $request->user(), $modelo, $demanda);

        return $this->responderSucesso($request, 'Documento criado. Escreva o conteúdo no editor.', [
            'redirecionar' => route('documentacao.documentos.edit', $documento),
        ]);
    }

    public function show(Request $request, Documento $documento, SanitizadorDeConteudo $sanitizador): View
    {
        Gate::authorize('view', $documento);

        $usuario = $request->user();
        $documento->load([
            'categoria:id,nome', 'empresa:id,nome', 'autor:id,nome', 'responsavel:id,nome', 'tags:id,nome',
            'versaoPublicada.usuario:id,nome', 'anexos', 'usuariosCompartilhados:id,nome',
            'processos' => fn ($q) => $q->visiveisPara($usuario)->select('processos.id', 'processos.nome'),
            'fluxogramas:id,nome,documento_id',
        ]);

        // Quem acompanha o rascunho lê o conteúdo em edição; os demais, a versão publicada.
        $podeVerRascunho = $documento->rascunhoVisivelPara($usuario);
        $lerVersaoPublicada = $documento->foiPublicado() && (! $podeVerRascunho || $request->query('ler') === 'publicada');
        $fonte = $lerVersaoPublicada ? $documento->versaoPublicada : $documento;

        return view('documentacao.documentos.show', [
            'documento' => $documento,
            'leitura' => $sanitizador->prepararParaLeitura((string) $fonte->conteudo_html),
            'tituloExibido' => $fonte->titulo,
            'lendoVersaoPublicada' => $lerVersaoPublicada,
            'podeVerRascunho' => $podeVerRascunho,
            'favorito' => $documento->favoritadoPor()->where('usuarios.id', $usuario->id)->exists(),
            'demandas' => $documento->demandas()->with('empresa:id,nome')->orderByDesc('documentos_demandas.criado_em')->get(['demandas.id', 'demandas.titulo', 'demandas.status', 'demandas.empresa_id']),
            'ultimasAcoes' => $documento->historico()->with('usuario:id,nome')->limit(5)->get(),
        ]);
    }

    /**
     * Editor do conteúdo (página inteira, com salvamento automático).
     */
    public function edit(Documento $documento): View
    {
        Gate::authorize('update', $documento);

        return view('documentacao.documentos.editor', [
            'documento' => $documento->load(['anexos', 'tags:id,nome']),
        ]);
    }

    /**
     * Formulário de propriedades (modal).
     */
    public function propriedades(Request $request, Documento $documento): View
    {
        Gate::authorize('update', $documento);

        return view('documentacao.documentos.formulario', [
            'documento' => $documento->load(['tags:id,nome', 'usuariosCompartilhados:id']),
            'demanda' => null,
            'modelos' => collect(),
            'modeloSelecionado' => null,
            ...$this->opcoesDoFormulario($request->user(), $documento),
        ]);
    }

    public function update(DocumentoRequest $request, Documento $documento): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $documento);

        $this->documentos->atualizarPropriedades($documento, $request->propriedades());

        return $this->responderSucesso($request, 'Propriedades atualizadas.');
    }

    public function destroy(Request $request, Documento $documento): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $documento);

        $this->documentos->excluir($documento);

        return $this->responderSucesso($request, 'Documento excluído.', ['redirecionar' => route('documentacao.documentos.index')]);
    }

    /**
     * @return array<string, mixed>
     */
    private function opcoesDoFormulario(Usuario $usuario, ?Documento $documento = null): array
    {
        return [
            'categorias' => CategoriaDocumento::query()
                ->where(fn (Builder $q) => $q->where('ativo', true)->orWhere('id', $documento?->categoria_id))
                ->orderBy('nome')->get(['id', 'nome']),
            'empresas' => $usuario->empresasAcessiveis()->orderBy('empresas.nome')->get(['empresas.id', 'empresas.nome']),
            'usuarios' => Usuario::query()
                ->where(fn (Builder $q) => $q->where('ativo', true)->orWhere('id', $documento?->responsavel_id))
                ->orderBy('nome')->get(['id', 'nome']),
            'sistemasSugeridos' => Documento::query()->visiveisPara($usuario)->whereNotNull('sistema')->distinct()->orderBy('sistema')->limit(100)->pluck('sistema'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function opcoesDeFiltro(Usuario $usuario): array
    {
        return [
            'categoriasParaFiltro' => CategoriaDocumento::query()->orderBy('nome')->pluck('nome', 'id')->all(),
            'responsaveisParaFiltro' => Usuario::query()->orderBy('nome')->pluck('nome', 'id')->all(),
            'empresasParaFiltro' => $usuario->empresasAcessiveis()->orderBy('empresas.nome')->pluck('empresas.nome', 'empresas.id')->all(),
        ];
    }

    private function aplicarOrdenacao(Builder $consulta, string $coluna, string $direcao): void
    {
        match ($coluna) {
            'categoria' => $consulta->orderBy(CategoriaDocumento::select('nome')->whereColumn('categorias_documentos.id', 'documentos.categoria_id'), $direcao),
            'responsavel' => $consulta->orderBy(Usuario::select('nome')->whereColumn('usuarios.id', 'documentos.responsavel_id'), $direcao),
            default => $consulta->orderBy('documentos.'.$coluna, $direcao),
        };

        $consulta->orderByDesc('documentos.id');
    }
}
