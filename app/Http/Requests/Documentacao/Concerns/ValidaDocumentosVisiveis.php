<?php

namespace App\Http\Requests\Documentacao\Concerns;

use App\Models\Documento;
use Illuminate\Validation\Validator;

/**
 * Só é possível vincular documentos que o usuário pode ver.
 */
trait ValidaDocumentosVisiveis
{
    protected function validarDocumentosVisiveis(Validator $validador, string $campo = 'documentos'): void
    {
        $ids = array_unique(array_map('intval', (array) $this->input($campo, [])));

        if ($ids === [] || $validador->errors()->has($campo) || $validador->errors()->has($campo.'.*')) {
            return;
        }

        $visiveis = Documento::query()->visiveisPara($this->user())->whereIn('documentos.id', $ids)->count();

        if ($visiveis !== count($ids)) {
            $validador->errors()->add($campo, 'Um ou mais documentos escolhidos não existem ou não estão acessíveis para você.');
        }
    }
}
