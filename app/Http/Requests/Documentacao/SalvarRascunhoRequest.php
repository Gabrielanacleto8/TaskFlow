<?php

namespace App\Http\Requests\Documentacao;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Conteúdo enviado pelo editor no salvamento automático.
 */
class SalvarRascunhoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'titulo' => ['nullable', 'string', 'max:200'],
            'conteudo' => ['nullable', 'array'],
            // Limite generoso: o HTML é derivado do JSON e higienizado no servidor.
            'conteudo_html' => ['nullable', 'string', 'max:2000000'],
            'revisao' => ['required', 'integer', 'min:0'],
        ];
    }
}
