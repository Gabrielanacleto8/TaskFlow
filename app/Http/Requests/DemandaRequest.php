<?php

namespace App\Http\Requests;

use App\Enums\PrioridadeDemanda;
use App\Enums\StatusDemanda;
use App\Enums\TipoDemanda;
use App\Models\Demanda;
use App\Models\Usuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Validator;

/**
 * Validação da criação e da edição de demandas.
 * A autorização é feita no controller, via DemandaPolicy.
 */
class DemandaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'modulo' => trim((string) $this->input('modulo')),
            'solicitante' => trim((string) $this->input('solicitante')) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'max:200'],
            'descricao' => ['nullable', 'string', 'max:10000'],
            'tipo' => ['required', Rule::enum(TipoDemanda::class)],
            'modulo' => ['required', 'string', 'max:100'],
            'solicitante' => ['nullable', 'string', 'max:120'],
            'empresa_id' => ['required', 'integer', $this->registroAtivoOuAtual('empresas', 'empresa_id')],
            'responsavel_id' => ['required', 'integer', $this->registroAtivoOuAtual('usuarios', 'responsavel_id')],
            'status' => ['required', Rule::enum(StatusDemanda::class)],
            'prioridade' => ['required', Rule::enum(PrioridadeDemanda::class)],
            'prazo' => ['nullable', 'date'],
            'imagens' => ['nullable', 'array', 'max:'.config('taskflow.imagens.limite_por_envio')],
            'imagens.*' => [
                'image',
                'mimes:'.implode(',', config('taskflow.imagens.extensoes_permitidas')),
                'max:'.config('taskflow.imagens.tamanho_maximo_kb'),
            ],
        ];
    }

    /**
     * Limite de imagens por demanda, somando as que ela já possui.
     */
    public function after(): array
    {
        return [
            function (Validator $validador) {
                $demandaEmEdicao = $this->route('demanda');
                $quantidadeAtual = $demandaEmEdicao instanceof Demanda ? $demandaEmEdicao->imagens()->count() : 0;
                $limite = config('taskflow.imagens.limite_por_demanda');

                if ($quantidadeAtual + count($this->file('imagens', [])) > $limite) {
                    $validador->errors()->add('imagens', "Cada demanda pode ter no máximo {$limite} imagens (já possui {$quantidadeAtual}).");
                }
            },
            function (Validator $validador) {
                if ($validador->errors()->hasAny(['empresa_id', 'responsavel_id'])) {
                    return;
                }

                $empresaId = $this->input('empresa_id');

                if (! $this->user()->podeAcessarEmpresa($empresaId)) {
                    $validador->errors()->add('empresa_id', 'Você não tem acesso a esta empresa.');

                    return;
                }

                // O responsável precisa enxergar a demanda que vai receber.
                $responsavel = Usuario::find($this->input('responsavel_id'));
                if ($responsavel && ! $responsavel->podeAcessarEmpresa($empresaId)) {
                    $validador->errors()->add('responsavel_id', "{$responsavel->nome} não tem acesso a esta empresa. Libere o acesso no cadastro do usuário.");
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'modulo.required' => 'Informe o módulo do sistema em que a demanda será feita.',
            'tipo.required' => 'Escolha o tipo da demanda: desenvolvimento novo, melhoria, correção ou treinamento.',
            'empresa_id.exists' => 'Selecione uma empresa ativa.',
            'imagens.max' => 'Envie no máximo :max imagens de cada vez.',
            'imagens.*.image' => 'O arquivo ":input" não é uma imagem válida.',
            'imagens.*.mimes' => 'Formatos aceitos: :values.',
            'imagens.*.max' => 'Cada imagem pode ter no máximo '.(int) (config('taskflow.imagens.tamanho_maximo_kb') / 1024).' MB.',
            'imagens.*.uploaded' => 'Uma das imagens não pôde ser enviada (provavelmente maior que o limite do servidor).',
            'responsavel_id.exists' => 'Selecione um responsável ativo.',
        ];
    }

    public function attributes(): array
    {
        return [
            'empresa_id' => 'empresa',
            'responsavel_id' => 'responsável',
            'modulo' => 'módulo',
        ];
    }

    /**
     * Empresas e usuários inativos não podem ser selecionados em novos cadastros.
     * Na edição, o vínculo atual é mantido mesmo que o registro tenha sido inativado depois.
     */
    private function registroAtivoOuAtual(string $tabela, string $campo): Exists
    {
        $regra = Rule::exists($tabela, 'id');
        $demandaEmEdicao = $this->route('demanda');

        if ($demandaEmEdicao instanceof Demanda) {
            $valorAtual = $demandaEmEdicao->getAttribute($campo);

            return $regra->where(fn ($consulta) => $consulta->where('ativo', true)->orWhere('id', $valorAtual));
        }

        return $regra->where('ativo', true);
    }
}
