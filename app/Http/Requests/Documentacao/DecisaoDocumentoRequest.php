<?php

namespace App\Http\Requests\Documentacao;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Decisões do fluxo de aprovação. Devolver e rejeitar exigem observação (o autor precisa saber o porquê).
 */
class DecisaoDocumentoRequest extends FormRequest
{
    public const DECISOES = ['enviar_para_revisao', 'aprovar_revisao', 'devolver', 'publicar', 'rejeitar'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'decisao' => ['required', Rule::in(self::DECISOES)],
            'observacao' => ['nullable', 'string', 'max:1000', Rule::requiredIf(in_array($this->input('decisao'), ['devolver', 'rejeitar'], true))],
        ];
    }

    public function messages(): array
    {
        return ['observacao.required' => 'Explique o motivo para o autor.'];
    }
}
