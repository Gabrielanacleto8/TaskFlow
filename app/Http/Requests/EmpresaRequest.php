<?php

namespace App\Http\Requests;

use App\Models\Empresa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmpresaRequest extends FormRequest
{
    /**
     * Autoriza antes de validar (a regra "unique" revelaria nomes cadastrados a quem não pode gerenciar empresas).
     */
    public function authorize(): bool
    {
        $empresa = $this->route('empresa');

        return $this->user()?->can($empresa instanceof Empresa ? 'update' : 'create', $empresa instanceof Empresa ? $empresa : Empresa::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nome' => trim((string) $this->input('nome')),
            'ativo' => $this->boolean('ativo'),
        ]);
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:150', Rule::unique('empresas', 'nome')->ignore($this->route('empresa'))],
            'ativo' => ['required', 'boolean'],
        ];
    }
}
