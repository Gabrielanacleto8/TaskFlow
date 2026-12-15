<?php

namespace App\Http\Requests;

use App\Enums\PrioridadeDemanda;
use App\Enums\StatusDemanda;
use App\Enums\TipoDemanda;
use App\Http\Requests\Concerns\NormalizaFiltrosEmLista;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros gerais compartilhados pelo dashboard, Kanban e tabela.
 *
 * Os filtros por lista (empresa, responsável, tipo, status, prioridade e situação do prazo)
 * aceitam vários valores, como na filtragem de colunas do Excel. Também aceitam um valor
 * único ou valores separados por vírgula, usados pelos selects do bloco de filtros.
 */
class FiltroDemandaRequest extends FormRequest
{
    use NormalizaFiltrosEmLista;

    /** Colunas pelas quais a tabela de demandas pode ser ordenada. */
    public const COLUNAS_ORDENAVEIS = ['id', 'titulo', 'tipo', 'modulo', 'solicitante', 'empresa', 'responsavel', 'status', 'prioridade', 'prazo', 'criado_em', 'concluida_em'];

    /** Filtros que recebem uma lista de valores. */
    public const FILTROS_DE_LISTA = ['empresa_id', 'responsavel_id', 'tipo', 'modulo', 'status', 'prioridade', 'situacao_prazo'];

    public const OPCOES_DE_SITUACAO_DO_PRAZO = [
        'atrasadas' => 'Atrasadas',
        'no_prazo' => 'No prazo',
        'sem_prazo' => 'Sem prazo',
    ];

    public const OPCOES_DE_CONCLUSAO = [
        'abertas' => 'Somente abertas',
        'concluidas' => 'Somente concluídas',
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizarFiltrosEmLista(self::FILTROS_DE_LISTA);
    }

    public function rules(): array
    {
        return [
            'empresa_id' => ['nullable', 'array', 'max:200'],
            'empresa_id.*' => ['integer', 'exists:empresas,id'],
            'responsavel_id' => ['nullable', 'array', 'max:200'],
            'responsavel_id.*' => ['integer', 'exists:usuarios,id'],
            'modulo' => ['nullable', 'array', 'max:200'],
            'modulo.*' => ['string', 'max:100'],
            'tipo' => ['nullable', 'array'],
            'tipo.*' => [Rule::enum(TipoDemanda::class)],
            'status' => ['nullable', 'array'],
            'status.*' => [Rule::enum(StatusDemanda::class)],
            'prioridade' => ['nullable', 'array'],
            'prioridade.*' => [Rule::enum(PrioridadeDemanda::class)],
            'situacao_prazo' => ['nullable', 'array'],
            'situacao_prazo.*' => [Rule::in(array_keys(self::OPCOES_DE_SITUACAO_DO_PRAZO))],
            'data_inicial' => ['nullable', 'date'],
            'data_final' => ['nullable', 'date', 'after_or_equal:data_inicial'],
            'concluida_de' => ['nullable', 'date'],
            'concluida_ate' => ['nullable', 'date', 'after_or_equal:concluida_de'],
            'conclusao' => ['nullable', Rule::in(array_keys(self::OPCOES_DE_CONCLUSAO))],
            'busca' => ['nullable', 'string', 'max:100'],
            'ordenar' => ['nullable', Rule::in(self::COLUNAS_ORDENAVEIS)],
            'direcao' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }

    public function attributes(): array
    {
        return [
            'empresa_id' => 'empresa',
            'responsavel_id' => 'responsável',
            'empresa_id.*' => 'empresa',
            'responsavel_id.*' => 'responsável',
            'tipo.*' => 'tipo',
            'modulo.*' => 'módulo',
            'status.*' => 'status',
            'prioridade.*' => 'prioridade',
            'situacao_prazo' => 'situação do prazo',
            'situacao_prazo.*' => 'situação do prazo',
            'data_inicial' => 'data inicial',
            'data_final' => 'data final',
            'concluida_de' => 'concluída de',
            'concluida_ate' => 'concluída até',
        ];
    }

    /**
     * Em caso de filtro inválido, volta para a mesma página sem os parâmetros,
     * evitando redirecionamentos em ciclo.
     */
    protected function getRedirectUrl(): string
    {
        return $this->url();
    }

    /**
     * @return array<string, mixed>
     */
    public function filtros(): array
    {
        return array_filter(
            $this->safe()->except(['ordenar', 'direcao']),
            fn ($valor) => $valor !== null && $valor !== '' && $valor !== [],
        );
    }

    /**
     * @return array{coluna: string, direcao: string}
     */
    public function ordenacao(string $colunaPadrao = 'id'): array
    {
        return [
            'coluna' => $this->validated('ordenar') ?? $colunaPadrao,
            'direcao' => $this->validated('direcao') ?? 'desc',
        ];
    }
}
