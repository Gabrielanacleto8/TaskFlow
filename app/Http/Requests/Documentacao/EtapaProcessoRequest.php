<?php

namespace App\Http\Requests\Documentacao;

use App\Http\Requests\Documentacao\Concerns\ValidaDocumentosVisiveis;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class EtapaProcessoRequest extends FormRequest
{
    use ValidaDocumentosVisiveis;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'titulo' => trim((string) $this->input('titulo')),
            'descricao' => trim((string) $this->input('descricao')) ?: null,
            'observacoes' => trim((string) $this->input('observacoes')) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'max:200'],
            'descricao' => ['nullable', 'string', 'max:5000'],
            'responsavel_id' => ['nullable', 'integer', 'exists:usuarios,id'],
            'prazo_em_dias' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'observacoes' => ['nullable', 'string', 'max:5000'],
            'documentos' => ['nullable', 'array', 'max:50'],
            'documentos.*' => ['integer', 'distinct'],
        ];
    }

    public function after(): array
    {
        return [fn (Validator $validador) => $this->validarDocumentosVisiveis($validador)];
    }

    public function attributes(): array
    {
        return ['titulo' => 'título', 'descricao' => 'descrição', 'responsavel_id' => 'responsável', 'prazo_em_dias' => 'prazo', 'observacoes' => 'observações'];
    }
}
