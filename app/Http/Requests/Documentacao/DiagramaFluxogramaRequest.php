<?php

namespace App\Http\Requests\Documentacao;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Diagrama exportado pelo construtor (formato do Drawflow).
 */
class DiagramaFluxogramaRequest extends FormRequest
{
    public const TIPOS_DE_ELEMENTO = ['inicio', 'fim', 'atividade', 'decisao', 'documento', 'processo', 'conector'];

    public const LIMITE_DE_ELEMENTOS = 300;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'dados' => ['required', 'array'],
            'dados.drawflow' => ['required', 'array'],
            'dados.drawflow.Home' => ['required', 'array'],
            'dados.drawflow.Home.data' => ['present', 'array', 'max:'.self::LIMITE_DE_ELEMENTOS],
            'dados.drawflow.Home.data.*.name' => ['required', Rule::in(self::TIPOS_DE_ELEMENTO)],
            'dados.drawflow.Home.data.*.data' => ['present', 'array'],
            'dados.drawflow.Home.data.*.data.rotulo' => ['nullable', 'string', 'max:200'],
            'dados.drawflow.Home.data.*.data.documento_id' => ['nullable', 'integer'],
            'dados.drawflow.Home.data.*.data.processo_id' => ['nullable', 'integer'],
            'dados.drawflow.Home.data.*.pos_x' => ['required', 'numeric'],
            'dados.drawflow.Home.data.*.pos_y' => ['required', 'numeric'],
        ];
    }

    public function messages(): array
    {
        return ['dados.drawflow.Home.data.max' => 'O fluxograma pode ter no máximo '.self::LIMITE_DE_ELEMENTOS.' elementos.'];
    }

    /**
     * Diagrama a gravar: o HTML de cada elemento é descartado (a tela o recria a partir do rótulo,
     * com o texto escapado), para que nada gravado seja injetado na página.
     *
     * @return array<string, mixed>
     */
    public function diagrama(): array
    {
        $dados = $this->validated('dados');

        foreach ($dados['drawflow']['Home']['data'] as $id => $elemento) {
            $dados['drawflow']['Home']['data'][$id]['html'] = '';
            $dados['drawflow']['Home']['data'][$id]['class'] = $elemento['name'];
            $dados['drawflow']['Home']['data'][$id]['data'] = array_intersect_key($elemento['data'] ?? [], array_flip(['rotulo', 'documento_id', 'processo_id']));
        }

        return ['drawflow' => ['Home' => $dados['drawflow']['Home']]];
    }
}
