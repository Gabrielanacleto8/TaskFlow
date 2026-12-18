<?php

namespace App\Tabelas;

use App\Models\Usuario;
use App\Models\VisaoDeTabela;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Tabela de dados: a partir da definição de colunas, aplica busca, filtros por tipo, ordenação e
 * paginação no servidor e monta a definição usada pelo componente React (resources/js/grade).
 *
 * Tudo que vem do navegador é tratado como não confiável: colunas e opções desconhecidas são
 * ignoradas, datas e números são validados e a consulta base de cada tabela já aplica as regras
 * de acesso (o que o usuário pode ver). Cada tabela também autoriza o acesso (autorizar()).
 *
 * Parâmetros (página e endpoint de dados): busca, f[coluna] (filtros), ordenar, direcao, pagina, por_pagina.
 */
abstract class Tabela
{
    public const OPCOES_POR_PAGINA = [25, 50, 100, 250, 500];

    /** @var array<int, Coluna>|null */
    private ?array $colunasEmCache = null;

    public function __construct(protected readonly Usuario $usuario) {}

    /** Identificador usado nas URLs e nas visões salvas (ex.: "empresas"). */
    abstract public function chave(): string;

    abstract public function autorizar(): bool;

    /**
     * Consulta base com as regras de acesso e os relacionamentos da listagem.
     */
    abstract protected function consulta(Request $request): Builder;

    /**
     * @return array<int, Coluna>
     */
    abstract protected function definirColunas(): array;

    /**
     * Ações de cada linha (já filtradas pelas permissões do usuário).
     *
     * @return array<int, array<string, mixed>>
     */
    protected function acoes(Model $registro): array
    {
        return [];
    }

    /** Ação do clique (ou Enter) na linha. */
    protected function abrir(Model $registro): ?array
    {
        return null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function acoesEmMassa(): array
    {
        return [Acao::emMassa('exportar', 'Exportar CSV', 'exportar', 'baixar')];
    }

    protected function buscar(Builder $consulta, string $termo): void {}

    /**
     * Ajustes que dependem do estado (busca e filtros), aplicados depois deles.
     *
     * @param  array<string, mixed>  $estado
     */
    protected function ajustarConsulta(Builder $consulta, array $estado): void {}

    /**
     * Textos da tela: busca (placeholder; nulo esconde a busca), vazio, singular e plural.
     *
     * @return array<string, string|null>
     */
    protected function textos(): array
    {
        return ['busca' => null, 'vazio' => 'Nenhum registro encontrado.', 'singular' => 'registro', 'plural' => 'registros'];
    }

    /** @return array{coluna: string, direcao: string} */
    protected function ordenacaoPadrao(): array
    {
        return ['coluna' => $this->colunas()[0]->id, 'direcao' => 'asc'];
    }

    protected function porPaginaPadrao(): int
    {
        return 25;
    }

    protected function porPaginaMaximo(): int
    {
        return 500;
    }

    /**
     * Parâmetros fixos da tela (ex.: a aba da documentação), repassados ao endpoint de dados.
     *
     * @return array<string, string>
     */
    protected function contexto(Request $request): array
    {
        return [];
    }

    /**
     * Parâmetros antigos da URL convertidos em filtros (links de outras telas, ex.: ?categoria_id[]=3).
     *
     * @return array<string, mixed>
     */
    protected function filtrosDeParametrosAntigos(Request $request): array
    {
        return [];
    }

    /**
     * @return array<int, Coluna>
     */
    public function colunas(): array
    {
        return $this->colunasEmCache ??= $this->definirColunas();
    }

    /**
     * Linhas da página pedida, com o total.
     *
     * @return array<string, mixed>
     */
    public function dados(Request $request, ?array $estado = null): array
    {
        $estado ??= $this->estadoDaRequisicao($request);
        $consulta = $this->consulta($request);

        if ($estado['busca'] !== '') {
            $this->buscar($consulta, $estado['busca']);
        }

        foreach ($this->colunas() as $coluna) {
            if (array_key_exists($coluna->id, $estado['filtros'])) {
                $coluna->filtrar($consulta, $estado['filtros'][$coluna->id]);
            }
        }

        $this->ajustarConsulta($consulta, $estado);

        $colunaDeOrdem = $this->coluna($estado['ordenar']);
        $colunaDeOrdem?->ordenar($consulta, $estado['direcao']);
        $consulta->orderByDesc($consulta->getModel()->getQualifiedKeyName());

        $pagina = $consulta->paginate($estado['porPagina'], ['*'], 'pagina', $estado['pagina']);

        return [
            'linhas' => array_map(fn (Model $registro) => $this->linha($registro), $pagina->items()),
            'total' => $pagina->total(),
            'pagina' => $pagina->currentPage(),
            'ultimaPagina' => $pagina->lastPage(),
            'porPagina' => $pagina->perPage(),
        ];
    }

    /**
     * Definição completa para a tela: colunas, estado inicial, primeira página e visões salvas.
     *
     * @return array<string, mixed>
     */
    public function definicao(Request $request): array
    {
        $visoes = VisaoDeTabela::query()->where('usuario_id', $this->usuario->id)->where('tabela', $this->chave())->orderBy('nome')->get();
        $visaoPadrao = $visoes->firstWhere('padrao', true);

        // Sem estado na URL, a visão marcada como padrão define filtros, busca e ordenação.
        $estado = $this->temEstadoNaUrl($request) || ! $visaoPadrao
            ? $this->estadoDaRequisicao($request)
            : $this->normalizarEstado($visaoPadrao->estado);

        return [
            'chave' => $this->chave(),
            'urlDados' => route('tabelas.dados', ['tabela' => $this->chave(), ...$this->contexto($request)]),
            'urlVisoes' => route('tabelas.visoes.store', ['tabela' => $this->chave()]),
            'colunas' => array_map(fn (Coluna $coluna) => $coluna->toArray(), $this->colunas()),
            'acoesEmMassa' => array_values($this->acoesEmMassa()),
            'textos' => $this->textos(),
            'opcoesPorPagina' => array_values(array_filter(self::OPCOES_POR_PAGINA, fn ($opcao) => $opcao <= $this->porPaginaMaximo())),
            'ordenacaoPadrao' => $this->ordenacaoPadrao(),
            'porPaginaPadrao' => $this->porPaginaPadrao(),
            'estado' => $estado,
            'dados' => $this->dados($request, $estado),
            'visoes' => $visoes->map(fn (VisaoDeTabela $visao) => $visao->paraTela())->values()->all(),
            'visaoAtiva' => $this->temEstadoNaUrl($request) ? null : $visaoPadrao?->id,
        ];
    }

    /**
     * Estado vindo da URL (validado): busca, filtros, ordenação e paginação.
     *
     * @return array{busca: string, filtros: array<string, mixed>, ordenar: string, direcao: string, pagina: int, porPagina: int}
     */
    public function estadoDaRequisicao(Request $request): array
    {
        return $this->normalizarEstado([
            'busca' => $request->query('busca'),
            'filtros' => [...$this->filtrosDeParametrosAntigos($request), ...(array) $request->query('f', [])],
            'ordenar' => $request->query('ordenar'),
            'direcao' => $request->query('direcao'),
            'pagina' => $request->query('pagina'),
            'porPagina' => $request->query('por_pagina'),
        ]);
    }

    /**
     * @param  array<string, mixed>  $estado
     * @return array{busca: string, filtros: array<string, mixed>, ordenar: string, direcao: string, pagina: int, porPagina: int}
     */
    public function normalizarEstado(array $estado): array
    {
        $padrao = $this->ordenacaoPadrao();
        $ordenar = is_string($estado['ordenar'] ?? null) && $this->coluna($estado['ordenar'])?->ehOrdenavel() ? $estado['ordenar'] : $padrao['coluna'];
        $direcao = in_array($estado['direcao'] ?? null, ['asc', 'desc'], true) ? $estado['direcao'] : $padrao['direcao'];
        $porPagina = (int) ($estado['porPagina'] ?? 0);

        $filtros = [];
        foreach ((array) ($estado['filtros'] ?? []) as $id => $valor) {
            $coluna = $this->coluna((string) $id);
            if ($coluna?->ehFiltravel() && ($normalizado = $this->normalizarFiltro($coluna, $valor)) !== null) {
                $filtros[$coluna->id] = $normalizado;
            }
        }

        return [
            'busca' => is_string($estado['busca'] ?? null) ? mb_substr(trim($estado['busca']), 0, 100) : '',
            'filtros' => $filtros,
            'ordenar' => $ordenar,
            'direcao' => $direcao,
            'pagina' => max(1, (int) ($estado['pagina'] ?? 1)),
            'porPagina' => in_array($porPagina, self::OPCOES_POR_PAGINA, true) && $porPagina <= $this->porPaginaMaximo() ? $porPagina : $this->porPaginaPadrao(),
        ];
    }

    private function normalizarFiltro(Coluna $coluna, mixed $valor): mixed
    {
        switch ($coluna->tipoDoFiltro()) {
            case 'lista':
                $valores = array_slice(array_values(array_unique(array_filter(array_map(
                    fn ($item) => is_scalar($item) ? trim((string) $item) : '',
                    (array) $valor,
                ), fn ($item) => $item !== ''))), 0, 100);
                if ($coluna->opcoes() !== []) {
                    $valores = array_values(array_filter($valores, fn ($item) => array_key_exists($item, $coluna->opcoes())));
                }

                return $valores === [] ? null : $valores;

            case 'texto':
                $texto = is_scalar($valor) ? mb_substr(trim((string) $valor), 0, 100) : '';

                return $texto === '' ? null : $texto;

            case 'booleano':
                // Aceita o valor já normalizado (visões salvas guardam true/false) e o da URL ("1"/"0").
                if (is_bool($valor)) {
                    return $valor;
                }

                return match (is_scalar($valor) ? (string) $valor : '') {
                    '1', 'true' => true,
                    '0', 'false' => false,
                    default => null,
                };

            case 'numero':
                $intervalo = array_filter([
                    'min' => is_numeric($valor['min'] ?? null) ? (float) $valor['min'] : null,
                    'max' => is_numeric($valor['max'] ?? null) ? (float) $valor['max'] : null,
                ], fn ($numero) => $numero !== null);

                return $intervalo === [] ? null : $intervalo;

            case 'data':
                $periodo = array_filter([
                    'de' => $this->dataValida($valor['de'] ?? null),
                    'ate' => $this->dataValida($valor['ate'] ?? null),
                ]);

                return $periodo === [] ? null : $periodo;
        }

        return null;
    }

    private function dataValida(mixed $valor): ?string
    {
        if (! is_string($valor)) {
            return null;
        }

        $data = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);

        return $data && $data->format('Y-m-d') === $valor ? $valor : null;
    }

    private function temEstadoNaUrl(Request $request): bool
    {
        return $request->hasAny(['busca', 'f', 'ordenar', 'direcao', 'pagina', 'por_pagina'])
            || $this->filtrosDeParametrosAntigos($request) !== [];
    }

    private function coluna(string $id): ?Coluna
    {
        foreach ($this->colunas() as $coluna) {
            if ($coluna->id === $id) {
                return $coluna;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function linha(Model $registro): array
    {
        $celulas = [];
        foreach ($this->colunas() as $coluna) {
            $celulas[$coluna->id] = $coluna->valorPara($registro);
        }

        return [
            'id' => $registro->getKey(),
            'celulas' => $celulas,
            'acoes' => array_values($this->acoes($registro)),
            'abrir' => $this->abrir($registro),
        ];
    }
}
