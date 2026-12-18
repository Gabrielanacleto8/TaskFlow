<?php

namespace App\Http\Requests;

use App\Enums\CampoSecreto;
use App\Enums\TipoCredencial;
use App\Models\Credencial;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Cadastro e edição de credenciais do cofre.
 *
 * Na edição, os campos secretos vêm vazios (o formulário nunca os recebe): vazio mantém o valor
 * atual, e "limpar[]" apaga o campo. Os segredos não passam por trim (espaços podem fazer parte da senha).
 */
class CredencialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'titulo' => trim((string) $this->input('titulo')),
            'endereco' => trim((string) $this->input('endereco')) ?: null,
            'empresa_id' => $this->filled('empresa_id') ? $this->input('empresa_id') : null,
            'limpar' => array_values(array_filter((array) $this->input('limpar', []), 'filled')),
        ]);
    }

    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'max:150'],
            'tipo' => ['required', Rule::enum(TipoCredencial::class)],
            'endereco' => ['nullable', 'string', 'max:255'],
            'usuario' => ['nullable', 'string', 'max:255'],
            'senha' => ['nullable', 'string', 'max:1000'],
            'anotacoes' => ['nullable', 'string', 'max:5000'],
            'empresa_id' => ['nullable', 'integer', Rule::exists('empresas', 'id')],
            'limpar' => ['array'],
            'limpar.*' => [Rule::enum(CampoSecreto::class)],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validador) {
                if ($validador->errors()->isNotEmpty()) {
                    return;
                }

                $usuario = $this->user();
                $empresaId = $this->input('empresa_id');
                $mudouParaEmpresa = $empresaId !== null && (int) $empresaId !== $this->credencialEmEdicao()?->empresa_id;

                // Credenciais de empresa ficam visíveis a outras pessoas: exigem permissão de gerenciar
                // e acesso à empresa escolhida.
                if ($mudouParaEmpresa && (! $usuario->can('compartilhar', Credencial::class) || ! $usuario->podeAcessarEmpresa($empresaId))) {
                    $validador->errors()->add('empresa_id', 'Você não pode guardar credenciais para esta empresa.');
                }

                if (! $this->credencialEmEdicao() && ! $this->filled('usuario') && ! $this->filled('senha') && ! $this->filled('anotacoes')) {
                    $validador->errors()->add('senha', 'Informe ao menos o usuário, a senha ou as anotações.');
                }
            },
        ];
    }

    /**
     * Dados a gravar: os campos secretos só entram quando preenchidos ou marcados para limpar.
     *
     * @return array<string, mixed>
     */
    public function dadosDaCredencial(): array
    {
        $dados = $this->safe()->only(['titulo', 'tipo', 'endereco', 'empresa_id']);

        foreach (CampoSecreto::cases() as $campo) {
            if (in_array($campo->value, $this->validated('limpar', []), true)) {
                $dados[$campo->value] = null;
            } elseif ($this->filled($campo->value)) {
                $dados[$campo->value] = (string) $this->input($campo->value);
            }
        }

        return $dados;
    }

    public function attributes(): array
    {
        return [
            'titulo' => 'título',
            'endereco' => 'endereço',
            'usuario' => 'usuário',
            'anotacoes' => 'anotações',
            'empresa_id' => 'quem pode ver',
        ];
    }

    private function credencialEmEdicao(): ?Credencial
    {
        $credencial = $this->route('credencial');

        return $credencial instanceof Credencial ? $credencial : null;
    }
}
