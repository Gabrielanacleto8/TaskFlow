<?php

namespace App\Http\Requests\Documentacao;

use App\Enums\StatusDocumento;
use App\Enums\TipoDocumento;
use App\Http\Requests\Concerns\NormalizaFiltrosEmLista;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros da listagem de documentos e da visão geral.
 */
class FiltroDocumentoRequest extends FormRequest
{
    use NormalizaFiltrosEmLista;

    public const FILTROS_DE_LISTA = ['empresa_id', 'categoria_id', 'tipo', 'responsavel_id', 'status', 'sistema'];

    public const COLUNAS_ORDENAVEIS = ['titulo', 'tipo', 'categoria', 'status', 'responsavel', 'atualizado_em', 'proxima_revisao_em'];

    /** Áreas: as de config (por tipo) e as pessoais. */
    public const AREAS_PESSOAIS = ['favoritos' => 'Favoritos', 'meus' => 'Meus documentos', 'arquivados' => 'Arquivados'];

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
            'area' => ['nullable', Rule::in([...array_keys(config('taskflow.documentacao.areas')), ...array_keys(self::AREAS_PESSOAIS)])],
            'empresa_id' => ['nullable', 'array'],
            'empresa_id.*' => ['integer'],
            'categoria_id' => ['nullable', 'array'],
            'categoria_id.*' => ['integer'],
            'tipo' => ['nullable', 'array'],
            'tipo.*' => [Rule::enum(TipoDocumento::class)],
            'responsavel_id' => ['nullable', 'array'],
            'responsavel_id.*' => ['integer'],
            'status' => ['nullable', 'array'],
            'status.*' => [Rule::enum(StatusDocumento::class)],
            'sistema' => ['nullable', 'array'],
            'sistema.*' => ['string', 'max:100'],
            'tag' => ['nullable', 'string', 'max:50'],
            'data_inicial' => ['nullable', 'date'],
            'data_final' => ['nullable', 'date', 'after_or_equal:data_inicial'],
            'busca' => ['nullable', 'string', 'max:100'],
            'ordenar' => ['nullable', Rule::in(self::COLUNAS_ORDENAVEIS)],
            'direcao' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }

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
            $this->safe()->except(['ordenar', 'direcao', 'area']),
            fn ($valor) => $valor !== null && $valor !== '' && $valor !== [],
        );
    }

    public function area(): ?string
    {
        return $this->validated('area');
    }

    /**
     * @return array{coluna: string, direcao: string}
     */
    public function ordenacao(): array
    {
        return [
            'coluna' => $this->validated('ordenar') ?? 'atualizado_em',
            'direcao' => $this->validated('direcao') ?? 'desc',
        ];
    }
}
