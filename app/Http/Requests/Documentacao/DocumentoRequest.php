<?php

namespace App\Http\Requests\Documentacao;

use App\Enums\PermissaoDocumentacao;
use App\Enums\TipoDocumento;
use App\Enums\VisibilidadeDocumento;
use App\Models\Documento;
use App\Models\Usuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Propriedades do documento (criação e edição). O conteúdo vem pelo editor (SalvarRascunhoRequest).
 * A autorização é feita no controller, via DocumentoPolicy.
 */
class DocumentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Tags chegam como texto separado por vírgulas.
        $tags = $this->input('tags');
        if (is_string($tags)) {
            $this->merge(['tags' => array_values(array_filter(array_map('trim', explode(',', $tags)), fn ($tag) => $tag !== ''))]);
        }

        foreach (['sistema', 'projeto', 'modulo', 'resumo'] as $campo) {
            if ($this->has($campo)) {
                $this->merge([$campo => trim((string) $this->input($campo)) ?: null]);
            }
        }
    }

    public function rules(): array
    {
        $documento = $this->documentoEmEdicao();

        return [
            'titulo' => ['required', 'string', 'max:200'],
            'resumo' => ['nullable', 'string', 'max:500'],
            'tipo' => ['required', Rule::enum(TipoDocumento::class)],
            'categoria_id' => ['nullable', 'integer', Rule::exists('categorias_documentos', 'id')
                ->where(fn ($consulta) => $consulta->where('ativo', true)->orWhere('id', $documento?->categoria_id))],
            'empresa_id' => ['nullable', 'integer', 'exists:empresas,id', Rule::requiredIf($this->input('visibilidade') === VisibilidadeDocumento::Empresa->value)],
            'responsavel_id' => ['nullable', 'integer', Rule::exists('usuarios', 'id')
                ->where(fn ($consulta) => $consulta->where('ativo', true)->orWhere('id', $documento?->responsavel_id))],
            'visibilidade' => ['required', Rule::enum(VisibilidadeDocumento::class)],
            'usuarios_compartilhados' => ['nullable', 'array', 'max:200', Rule::requiredIf($this->input('visibilidade') === VisibilidadeDocumento::Usuarios->value)],
            'usuarios_compartilhados.*' => ['integer', 'distinct', 'exists:usuarios,id'],
            'tags' => ['nullable', 'array', 'max:20'],
            'tags.*' => ['string', 'max:50'],
            'sistema' => ['nullable', 'string', 'max:100'],
            'projeto' => ['nullable', 'string', 'max:100'],
            'modulo' => ['nullable', 'string', 'max:100'],
            'frequencia_revisao_em_dias' => ['nullable', 'integer', Rule::in(array_keys(config('taskflow.documentacao.revisao.frequencias')))],
            'proxima_revisao_em' => ['nullable', 'date'],
            // Somente na criação.
            'modelo_id' => ['nullable', 'integer', Rule::exists('modelos_documentos', 'id')->where('ativo', true)],
            'demanda_id' => ['nullable', 'integer'],
        ];
    }

    /**
     * Empresa precisa ser acessível ao usuário (ninguém publica para uma empresa que não enxerga).
     */
    public function after(): array
    {
        return [
            function (Validator $validador) {
                if (! $validador->errors()->has('empresa_id') && $this->filled('empresa_id') && ! $this->user()->podeAcessarEmpresa($this->input('empresa_id'))) {
                    $validador->errors()->add('empresa_id', 'Você não tem acesso a esta empresa.');
                }
            },
            // O responsável também conduz a revisão: trocá-lo é restrito a quem aprova documentos e ao autor.
            function (Validator $validador) {
                $documento = $this->documentoEmEdicao();

                if ($documento === null || ! $this->has('responsavel_id') || $validador->errors()->has('responsavel_id')) {
                    return;
                }

                $novoResponsavel = $this->filled('responsavel_id') ? (int) $this->input('responsavel_id') : null;

                if ($novoResponsavel !== $documento->responsavel_id && ! self::podeAlterarResponsavel($this->user(), $documento)) {
                    $validador->errors()->add('responsavel_id', 'Somente o autor ou quem aprova documentos pode trocar o responsável.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'empresa_id.required' => 'Escolha a empresa com quem o documento será compartilhado.',
            'usuarios_compartilhados.required' => 'Escolha ao menos um usuário para compartilhar.',
        ];
    }

    public function attributes(): array
    {
        return [
            'titulo' => 'título',
            'categoria_id' => 'categoria',
            'empresa_id' => 'empresa',
            'responsavel_id' => 'responsável',
            'usuarios_compartilhados' => 'usuários',
            'frequencia_revisao_em_dias' => 'frequência de revisão',
            'proxima_revisao_em' => 'próxima revisão',
            'modelo_id' => 'modelo',
        ];
    }

    /**
     * Propriedades gravadas no documento (sem modelo e demanda, usados só na criação).
     *
     * @return array<string, mixed>
     */
    public function propriedades(): array
    {
        $dados = $this->safe()->except(['modelo_id', 'demanda_id']);
        $dados['tags'] ??= [];
        $dados['usuarios_compartilhados'] ??= [];

        return $dados;
    }

    public static function podeAlterarResponsavel(Usuario $usuario, Documento $documento): bool
    {
        return $documento->autor_id === $usuario->id || $usuario->temPermissao(PermissaoDocumentacao::AprovarDocumentos);
    }

    private function documentoEmEdicao(): ?Documento
    {
        $documento = $this->route('documento');

        return $documento instanceof Documento ? $documento : null;
    }
}
