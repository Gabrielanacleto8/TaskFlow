<?php

namespace App\Services;

use App\Enums\StatusDemanda;
use App\Enums\TipoDemanda;
use App\Models\Demanda;
use App\Models\Empresa;
use App\Models\Usuario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Monta os dados dos indicadores e gráficos do dashboard. Todas as consultas
 * recebem os mesmos filtros gerais, para que números e gráficos sempre concordem.
 */
class IndicadoresDoDashboardService
{
    /**
     * Quantidade de demandas por status, na ordem do fluxo (status sem demandas aparecem com zero).
     *
     * @param  array<string, mixed>  $filtros
     * @return array<string, int> valor do status => quantidade
     */
    public function totaisPorStatus(array $filtros): array
    {
        $totais = Demanda::query()
            ->filtrar($filtros)
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->toBase()
            ->pluck('total', 'status');

        return $this->preencherTodosOsStatus(fn (StatusDemanda $status) => (int) ($totais[$status->value] ?? 0));
    }

    /**
     * Demandas por empresa, divididas por status. As empresas além do limite viram "Outras".
     *
     * @param  array<string, mixed>  $filtros
     * @return Collection<int, array{nome: string, totaisPorStatus: array<string, int>, total: int}>
     */
    public function distribuicaoPorEmpresa(array $filtros): Collection
    {
        return $this->distribuicaoPorStatusAgrupada($filtros, 'empresa_id', Empresa::class, 'Outras empresas');
    }

    /**
     * Demandas por responsável, divididas por status. Os responsáveis além do limite viram "Outros".
     *
     * @param  array<string, mixed>  $filtros
     * @return Collection<int, array{nome: string, totaisPorStatus: array<string, int>, total: int}>
     */
    public function distribuicaoPorResponsavel(array $filtros): Collection
    {
        return $this->distribuicaoPorStatusAgrupada($filtros, 'responsavel_id', Usuario::class, 'Outros responsáveis');
    }

    /**
     * Demandas por tipo (desenvolvimento novo, melhoria, correção), divididas por status.
     * Todos os tipos aparecem, mesmo sem demandas, na ordem do cadastro.
     *
     * @param  array<string, mixed>  $filtros
     * @return Collection<int, array{nome: string, totaisPorStatus: array<string, int>, total: int}>
     */
    public function distribuicaoPorTipo(array $filtros): Collection
    {
        $linhas = Demanda::query()
            ->filtrar($filtros)
            ->selectRaw('tipo, status, COUNT(*) AS total')
            ->groupBy('tipo', 'status')
            ->toBase()
            ->get()
            ->groupBy('tipo');

        return collect(TipoDemanda::cases())->map(fn (TipoDemanda $tipo) => $this->montarGrupo(
            $tipo->rotulo(),
            $linhas->get($tipo->value, collect())->pluck('total', 'status')->map(fn ($total) => (int) $total)->all(),
        ));
    }

    /**
     * Demandas em aberto (todas as não concluídas, de qualquer data) e indicadores dos
     * últimos N dias (config taskflow.dashboard.dias_do_periodo_recente): abertas e entregues
     * no período, tempo médio da abertura à entrega e quantas das abertas já foram resolvidas.
     *
     * @param  array<string, mixed>  $filtros
     * @return array{dias: int, emAberto: int, abertas: int, entregues: int, mediaDeDiasAteAEntrega: float|null, resolvidasDasAbertas: int, percentualResolvido: int|null}
     */
    public function indicadoresDoPeriodoRecente(array $filtros): array
    {
        $dias = (int) config('taskflow.dashboard.dias_do_periodo_recente');
        $inicio = CarbonImmutable::today()->subDays($dias - 1);

        $emAberto = Demanda::query()->filtrar($filtros)->where('status', '!=', StatusDemanda::Concluida->value)->count();
        $abertas = Demanda::query()->filtrar($filtros)->where('criado_em', '>=', $inicio)->count();
        $resolvidasDasAbertas = Demanda::query()->filtrar($filtros)
            ->where('criado_em', '>=', $inicio)
            ->where('status', StatusDemanda::Concluida->value)
            ->count();

        $entregas = Demanda::query()->filtrar($filtros)
            ->where('concluida_em', '>=', $inicio)
            ->selectRaw('COUNT(*) AS total, AVG(TIMESTAMPDIFF(SECOND, criado_em, concluida_em)) AS segundos_em_media')
            ->toBase()
            ->first();

        return [
            'dias' => $dias,
            'emAberto' => $emAberto,
            'abertas' => $abertas,
            'entregues' => (int) $entregas->total,
            'mediaDeDiasAteAEntrega' => $entregas->segundos_em_media === null ? null : round($entregas->segundos_em_media / 86400, 1),
            'resolvidasDasAbertas' => $resolvidasDasAbertas,
            'percentualResolvido' => $abertas > 0 ? (int) round($resolvidasDasAbertas * 100 / $abertas) : null,
        ];
    }

    /**
     * Demandas abertas e encerradas em cada mês, do mais antigo ao atual, com a razão
     * encerradas ÷ abertas (acima de 100% = a equipe entregou mais do que recebeu).
     *
     * @param  array<string, mixed>  $filtros
     * @return Collection<int, array{inicio: CarbonImmutable, abertas: int, encerradas: int, percentualEncerrado: int|null}>
     */
    public function evolucaoMensal(array $filtros): Collection
    {
        $quantidadeDeMeses = (int) config('taskflow.dashboard.meses_na_evolucao');
        $inicioDoPeriodo = CarbonImmutable::today()->startOfMonth()->subMonths($quantidadeDeMeses - 1);

        $contarPorMes = fn (string $coluna) => Demanda::query()
            ->filtrar($filtros)
            ->where($coluna, '>=', $inicioDoPeriodo)
            ->selectRaw("DATE_FORMAT({$coluna}, '%Y-%m') AS mes, COUNT(*) AS total")
            ->groupByRaw("DATE_FORMAT({$coluna}, '%Y-%m')")
            ->toBase()
            ->pluck('total', 'mes');

        $abertasPorMes = $contarPorMes('criado_em');
        $encerradasPorMes = $contarPorMes('concluida_em');

        return collect(range(0, $quantidadeDeMeses - 1))->map(function (int $indice) use ($inicioDoPeriodo, $abertasPorMes, $encerradasPorMes) {
            $inicioDoMes = $inicioDoPeriodo->addMonths($indice);
            $abertas = (int) ($abertasPorMes[$inicioDoMes->format('Y-m')] ?? 0);
            $encerradas = (int) ($encerradasPorMes[$inicioDoMes->format('Y-m')] ?? 0);

            return [
                'inicio' => $inicioDoMes,
                'abertas' => $abertas,
                'encerradas' => $encerradas,
                'percentualEncerrado' => $abertas > 0 ? (int) round($encerradas * 100 / $abertas) : null,
            ];
        });
    }

    /**
     * Módulos com mais demandas (módulo + empresa), com a participação de cada um no total.
     * Demandas sem módulo informado não entram.
     *
     * @param  array<string, mixed>  $filtros
     * @return array{itens: Collection<int, array{nome: string, detalhe: string, total: int, percentual: float}>, total: int, demais: int}
     */
    public function modulosMaisSolicitados(array $filtros): array
    {
        $linhas = Demanda::query()
            ->filtrar($filtros)
            ->whereNotNull('modulo')
            ->selectRaw('modulo, empresa_id, COUNT(*) AS total')
            ->groupBy('modulo', 'empresa_id')
            ->orderByDesc('total')
            ->orderBy('modulo')
            ->toBase()
            ->get();

        $nomesDasEmpresas = Empresa::query()->whereKey($linhas->pluck('empresa_id')->unique())->pluck('nome', 'id');

        return $this->montarRanking($linhas->map(fn ($linha) => [
            'nome' => $linha->modulo,
            'detalhe' => $nomesDasEmpresas[$linha->empresa_id] ?? '—',
            'total' => (int) $linha->total,
        ]));
    }

    /**
     * Quem mais solicita: o solicitante informado na demanda (a pessoa que pediu),
     * agrupado com a empresa. Demandas sem solicitante não entram.
     *
     * @param  array<string, mixed>  $filtros
     * @return array{itens: Collection<int, array{nome: string, detalhe: string, total: int, percentual: float}>, total: int, demais: int}
     */
    public function quemMaisSolicita(array $filtros): array
    {
        $linhas = Demanda::query()
            ->filtrar($filtros)
            ->whereNotNull('solicitante')
            ->whereRaw("TRIM(solicitante) <> ''")
            ->selectRaw('TRIM(solicitante) AS nome, empresa_id, COUNT(*) AS total')
            ->groupByRaw('TRIM(solicitante), empresa_id')
            ->orderByDesc('total')
            ->orderBy('nome')
            ->toBase()
            ->get();

        $nomesDasEmpresas = Empresa::query()->whereKey($linhas->pluck('empresa_id')->unique())->pluck('nome', 'id');

        return $this->montarRanking($linhas->map(fn ($linha) => [
            'nome' => $linha->nome,
            'detalhe' => $nomesDasEmpresas[$linha->empresa_id] ?? '—',
            'total' => (int) $linha->total,
        ]));
    }

    /**
     * Limita o ranking e calcula a participação de cada item no total (incluindo os que ficaram de fora).
     *
     * @param  Collection<int, array{nome: string, detalhe: string, total: int}>  $itens
     */
    private function montarRanking(Collection $itens): array
    {
        $total = (int) $itens->sum('total');
        $limite = (int) config('taskflow.dashboard.limite_do_ranking');

        return [
            'itens' => $itens->take($limite)->map(fn (array $item) => [
                ...$item,
                'percentual' => $total > 0 ? round($item['total'] * 100 / $total, 1) : 0.0,
            ])->values(),
            'total' => $total,
            'demais' => max(0, $itens->count() - $limite),
        ];
    }

    /**
     * Demandas criadas e concluídas por semana (domingo a sábado, calendário pt-BR), da mais antiga para a atual.
     *
     * @param  array<string, mixed>  $filtros
     * @return Collection<int, array{inicio: CarbonImmutable, criadas: int, concluidas: int}>
     */
    public function evolucaoSemanal(array $filtros): Collection
    {
        $quantidadeDeSemanas = config('taskflow.dashboard.semanas_na_evolucao');
        $inicioDoPeriodo = CarbonImmutable::today()->startOfWeek()->subWeeks($quantidadeDeSemanas - 1);

        $criadasPorDia = $this->contarPorDia($filtros, 'criado_em', $inicioDoPeriodo);
        $concluidasPorDia = $this->contarPorDia($filtros, 'concluida_em', $inicioDoPeriodo);

        return collect(range(0, $quantidadeDeSemanas - 1))->map(function (int $indice) use ($inicioDoPeriodo, $criadasPorDia, $concluidasPorDia) {
            $inicioDaSemana = $inicioDoPeriodo->addWeeks($indice);
            $somarSemana = fn (Collection $porDia) => (int) $porDia
                ->filter(fn ($total, string $dia) => $dia >= $inicioDaSemana->toDateString() && $dia <= $inicioDaSemana->endOfWeek()->toDateString())
                ->sum();

            return [
                'inicio' => $inicioDaSemana,
                'criadas' => $somarSemana($criadasPorDia),
                'concluidas' => $somarSemana($concluidasPorDia),
            ];
        });
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @param  class-string<Empresa|Usuario>  $modelo
     */
    private function distribuicaoPorStatusAgrupada(array $filtros, string $coluna, string $modelo, string $rotuloDoRestante): Collection
    {
        $linhas = Demanda::query()
            ->filtrar($filtros)
            ->selectRaw("{$coluna} AS chave, status, COUNT(*) AS total")
            ->groupBy($coluna, 'status')
            ->toBase()
            ->get();

        $nomes = $modelo::query()->whereKey($linhas->pluck('chave')->unique())->pluck('nome', 'id');

        $grupos = $linhas->groupBy('chave')
            ->map(fn (Collection $linhasDoGrupo, $chave) => $this->montarGrupo(
                $nomes[$chave] ?? '—',
                $linhasDoGrupo->pluck('total', 'status')->map(fn ($total) => (int) $total)->all(),
            ))
            ->sortBy([['total', 'desc'], ['nome', 'asc']])
            ->values();

        $limite = config('taskflow.dashboard.limite_de_grupos');

        if ($grupos->count() <= $limite) {
            return $grupos;
        }

        // Agrupa o restante em uma única linha, para não exibir dezenas de barras.
        $restante = $grupos->slice($limite - 1);
        $somaDoRestante = [];

        foreach (StatusDemanda::cases() as $status) {
            $somaDoRestante[$status->value] = $restante->sum(fn (array $grupo) => $grupo['totaisPorStatus'][$status->value]);
        }

        return $grupos->take($limite - 1)->push($this->montarGrupo($rotuloDoRestante.' ('.$restante->count().')', $somaDoRestante));
    }

    /**
     * @param  array<string, int>  $totaisDoGrupo
     * @return array{nome: string, totaisPorStatus: array<string, int>, total: int}
     */
    private function montarGrupo(string $nome, array $totaisDoGrupo): array
    {
        $totaisPorStatus = $this->preencherTodosOsStatus(fn (StatusDemanda $status) => $totaisDoGrupo[$status->value] ?? 0);

        return ['nome' => $nome, 'totaisPorStatus' => $totaisPorStatus, 'total' => array_sum($totaisPorStatus)];
    }

    /**
     * @param  callable(StatusDemanda): int  $obterTotal
     * @return array<string, int>
     */
    private function preencherTodosOsStatus(callable $obterTotal): array
    {
        $totais = [];

        foreach (StatusDemanda::cases() as $status) {
            $totais[$status->value] = $obterTotal($status);
        }

        return $totais;
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return Collection<string, int> data (Y-m-d) => quantidade
     */
    private function contarPorDia(array $filtros, string $colunaDeData, CarbonImmutable $inicio): Collection
    {
        return Demanda::query()
            ->filtrar($filtros)
            ->where($colunaDeData, '>=', $inicio)
            ->selectRaw("DATE({$colunaDeData}) AS dia, COUNT(*) AS total")
            ->groupByRaw("DATE({$colunaDeData})")
            ->toBase()
            ->pluck('total', 'dia')
            ->map(fn ($total) => (int) $total);
    }
}
