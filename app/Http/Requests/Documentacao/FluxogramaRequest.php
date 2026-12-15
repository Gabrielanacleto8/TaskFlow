<?php

namespace App\Http\Requests\Documentacao;

use App\Models\Documento;
use App\Models\Processo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class FluxogramaRequest extends FormRequest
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
        ]);
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:200'],
            'descricao' => ['nullable', 'string', 'max:1000'],
            'processo_id' => ['nullable', 'integer'],
            'documento_id' => ['nullable', 'integer'],
        ];
    }

    /**
     * Só é possível vincular processos e documentos que o usuário enxerga.
     */
    public function after(): array
    {
        return [
            function (Validator $validador) {
                $usuario = $this->user();

                if ($this->filled('processo_id') && ! Processo::query()->visiveisPara($usuario)->whereKey($this->integer('processo_id'))->exists()) {
                    $validador->errors()->add('processo_id', 'Processo não encontrado.');
                }

                if ($this->filled('documento_id') && ! Documento::query()->visiveisPara($usuario)->whereKey($this->integer('documento_id'))->exists()) {
                    $validador->errors()->add('documento_id', 'Documento não encontrado.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return ['descricao' => 'descrição', 'processo_id' => 'processo', 'documento_id' => 'documento'];
    }
}
