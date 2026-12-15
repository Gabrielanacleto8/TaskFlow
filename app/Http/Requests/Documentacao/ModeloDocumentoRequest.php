<?php

namespace App\Http\Requests\Documentacao;

use App\Enums\TipoDocumento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ModeloDocumentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // O editor envia a estrutura em JSON dentro de um campo de texto.
        $conteudo = $this->input('conteudo');
        $decodificado = is_string($conteudo) && $conteudo !== '' ? json_decode($conteudo, true) : null;

        $this->merge([
            'nome' => trim((string) $this->input('nome')),
            'descricao' => trim((string) $this->input('descricao')) ?: null,
            'conteudo' => is_array($decodificado) ? $decodificado : null,
            'ativo' => $this->boolean('ativo'),
        ]);
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:100', Rule::unique('modelos_documentos', 'nome')->ignore($this->route('modelo'))],
            'descricao' => ['nullable', 'string', 'max:255'],
            'tipo' => ['required', Rule::enum(TipoDocumento::class)],
            'conteudo' => ['nullable', 'array'],
            'conteudo_html' => ['nullable', 'string', 'max:2000000'],
            'ativo' => ['required', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['descricao' => 'descrição', 'conteudo_html' => 'conteúdo'];
    }
}
