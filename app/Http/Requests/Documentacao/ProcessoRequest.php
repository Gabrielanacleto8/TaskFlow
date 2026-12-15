<?php

namespace App\Http\Requests\Documentacao;

use App\Enums\StatusProcesso;
use App\Http\Requests\Documentacao\Concerns\ValidaDocumentosVisiveis;
use App\Models\Processo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProcessoRequest extends FormRequest
{
    use ValidaDocumentosVisiveis;

    private const CAMPOS_DE_TEXTO = ['descricao', 'objetivo', 'departamento', 'prerequisitos', 'regras_de_execucao', 'condicoes', 'resultado_esperado'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $dados = ['nome' => trim((string) $this->input('nome'))];
        foreach (self::CAMPOS_DE_TEXTO as $campo) {
            $dados[$campo] = trim((string) $this->input($campo)) ?: null;
        }

        $this->merge($dados);
    }

    public function rules(): array
    {
        $processo = $this->route('processo');
        $responsavelAtual = $processo instanceof Processo ? $processo->responsavel_id : null;

        return [
            'nome' => ['required', 'string', 'max:200'],
            'descricao' => ['nullable', 'string', 'max:5000'],
            'objetivo' => ['nullable', 'string', 'max:5000'],
            'empresa_id' => ['nullable', 'integer', 'exists:empresas,id'],
            'departamento' => ['nullable', 'string', 'max:100'],
            'responsavel_id' => ['required', 'integer', Rule::exists('usuarios', 'id')
                ->where(fn ($consulta) => $consulta->where('ativo', true)->orWhere('id', $responsavelAtual))],
            'participantes' => ['nullable', 'array', 'max:100'],
            'participantes.*' => ['integer', 'distinct', 'exists:usuarios,id'],
            'prerequisitos' => ['nullable', 'string', 'max:5000'],
            'regras_de_execucao' => ['nullable', 'string', 'max:5000'],
            'condicoes' => ['nullable', 'string', 'max:5000'],
            'resultado_esperado' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::enum(StatusProcesso::class)],
            'documentos' => ['nullable', 'array', 'max:100'],
            'documentos.*' => ['integer', 'distinct'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validador) {
                if ($this->filled('empresa_id') && ! $validador->errors()->has('empresa_id') && ! $this->user()->podeAcessarEmpresa($this->input('empresa_id'))) {
                    $validador->errors()->add('empresa_id', 'Você não tem acesso a esta empresa.');
                }

                $this->validarDocumentosVisiveis($validador);
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'descricao' => 'descrição', 'empresa_id' => 'empresa', 'responsavel_id' => 'responsável',
            'prerequisitos' => 'pré-requisitos', 'regras_de_execucao' => 'regras de execução', 'condicoes' => 'condições',
        ];
    }
}
