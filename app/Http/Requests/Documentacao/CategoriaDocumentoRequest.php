<?php

namespace App\Http\Requests\Documentacao;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoriaDocumentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nome' => trim((string) $this->input('nome')),
            'descricao' => trim((string) $this->input('descricao')) ?: null,
            'ativo' => $this->boolean('ativo'),
        ]);
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:100', Rule::unique('categorias_documentos', 'nome')->ignore($this->route('categoria'))],
            'descricao' => ['nullable', 'string', 'max:255'],
            'ativo' => ['required', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['descricao' => 'descrição'];
    }
}
