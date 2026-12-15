<?php

namespace App\Http\Requests\Documentacao;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validação dos anexos: extensão, MIME real do conteúdo e tamanho (configuráveis).
 */
class AnexoDocumentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $configuracao = config('taskflow.documentacao.anexos');

        return [
            'arquivos' => ['required', 'array', 'max:'.$configuracao['limite_por_envio']],
            'arquivos.*' => [
                'file',
                'extensions:'.implode(',', $configuracao['extensoes_permitidas']),
                'mimes:'.implode(',', $configuracao['extensoes_permitidas']),
                'max:'.$configuracao['tamanho_maximo_kb'],
            ],
        ];
    }

    public function messages(): array
    {
        $configuracao = config('taskflow.documentacao.anexos');

        return [
            'arquivos.required' => 'Escolha ao menos um arquivo.',
            'arquivos.max' => 'Envie no máximo :max arquivos de cada vez.',
            'arquivos.*.extensions' => 'Formato não permitido. Aceitos: '.implode(', ', $configuracao['extensoes_permitidas']).'.',
            'arquivos.*.mimes' => 'O conteúdo do arquivo ":input" não corresponde a um formato permitido.',
            'arquivos.*.max' => 'Cada arquivo pode ter no máximo '.(int) ($configuracao['tamanho_maximo_kb'] / 1024).' MB.',
            'arquivos.*.uploaded' => 'Um dos arquivos não pôde ser enviado (provavelmente maior que o limite do servidor).',
        ];
    }
}
