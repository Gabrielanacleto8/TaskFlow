<?php

namespace App\Http\Requests;

use App\Enums\PermissaoDocumentacao;
use App\Models\Usuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class UsuarioRequest extends FormRequest
{
    /**
     * Autoriza antes de validar: sem isso, as regras "unique" revelariam e-mails cadastrados a quem não é administrador.
     */
    public function authorize(): bool
    {
        $usuario = $this->route('usuario');

        return $this->user()?->can($usuario instanceof Usuario ? 'update' : 'create', $usuario instanceof Usuario ? $usuario : Usuario::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nome' => trim((string) $this->input('nome')),
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'ativo' => $this->boolean('ativo'),
            'administrador' => $this->boolean('administrador'),
            'acessa_todas_as_empresas' => $this->boolean('acessa_todas_as_empresas'),
            'redefinir_dois_fatores' => $this->boolean('redefinir_dois_fatores'),
            'empresas' => array_values(array_filter((array) $this->input('empresas', []), 'filled')),
            'cofre' => array_values(array_filter((array) $this->input('cofre', []), 'filled')),
        ]);
    }

    public function rules(): array
    {
        $usuarioEmEdicao = $this->usuarioEmEdicao();

        return [
            'nome' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:191', Rule::unique('usuarios', 'email')->ignore($usuarioEmEdicao)],
            // Na edição, a senha só é alterada quando informada.
            'senha' => [$usuarioEmEdicao ? 'nullable' : 'required', 'string', 'confirmed', Password::defaults()],
            'ativo' => ['required', 'boolean'],
            'administrador' => ['required', 'boolean'],
            'acessa_todas_as_empresas' => ['required', 'boolean'],
            'redefinir_dois_fatores' => ['boolean'],
            'empresas' => ['array'],
            'empresas.*' => ['integer', 'distinct', Rule::exists('empresas', 'id')],
            'cofre' => ['array'],
            'cofre.*' => [Rule::in(array_map(fn (PermissaoDocumentacao $permissao) => $permissao->value, PermissaoDocumentacao::doCofre()))],
        ];
    }

    /**
     * Impede que o usuário autenticado se inative ou remova o próprio acesso de administrador.
     */
    public function after(): array
    {
        return [
            function (Validator $validador) {
                if (! $this->usuarioEmEdicao()?->is($this->user())) {
                    return;
                }

                if (! $this->boolean('ativo')) {
                    $validador->errors()->add('ativo', 'Você não pode inativar o seu próprio usuário.');
                }

                if (! $this->boolean('administrador')) {
                    $validador->errors()->add('administrador', 'Você não pode remover o seu próprio acesso de administrador.');
                }

                if ($this->boolean('redefinir_dois_fatores')) {
                    $validador->errors()->add('redefinir_dois_fatores', 'Para desativar os seus próprios dois fatores, use a tela Segurança da conta.');
                }
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function dadosDoUsuario(): array
    {
        $dados = $this->safe()->only(['nome', 'email', 'ativo', 'administrador', 'acessa_todas_as_empresas']);

        if ($this->filled('senha')) {
            $dados['senha'] = $this->validated('senha');
        }

        return $dados;
    }

    /**
     * Empresas vinculadas. Quem acessa todas (ou é administrador) não precisa de vínculos.
     *
     * @return array<int, int>
     */
    public function empresasDoUsuario(): array
    {
        if ($this->validated('administrador') || $this->validated('acessa_todas_as_empresas')) {
            return [];
        }

        return array_map('intval', $this->validated('empresas', []));
    }

    /**
     * Permissões do Cofre de senhas marcadas no formulário.
     *
     * @return array<int, string>
     */
    public function permissoesDoCofre(): array
    {
        return $this->validated('cofre', []);
    }

    public function attributes(): array
    {
        return [
            'acessa_todas_as_empresas' => 'acesso a todas as empresas',
            'empresas' => 'empresas',
            'empresas.*' => 'empresa',
        ];
    }

    private function usuarioEmEdicao(): ?Usuario
    {
        $usuario = $this->route('usuario');

        return $usuario instanceof Usuario ? $usuario : null;
    }
}
