<?php

namespace App\Services\Documentacao;

use App\Enums\AcaoDocumento;
use App\Enums\StatusDocumento;
use App\Models\Documento;
use App\Models\HistoricoDocumento;
use App\Models\Usuario;
use App\Models\VersaoDocumento;

/**
 * Registro único do que acontece com um documento: quem, quando, o quê e por quê.
 */
class HistoricoDeDocumentoService
{
    public function registrar(
        Documento $documento,
        Usuario $usuario,
        AcaoDocumento $acao,
        ?StatusDocumento $statusAnterior,
        ?StatusDocumento $statusNovo,
        ?string $observacao = null,
        ?VersaoDocumento $versao = null,
    ): HistoricoDocumento {
        return HistoricoDocumento::create([
            'documento_id' => $documento->id,
            'usuario_id' => $usuario->id,
            'acao' => $acao,
            'status_anterior' => $statusAnterior,
            'status_novo' => $statusNovo,
            'versao_id' => $versao?->id,
            'observacao' => $observacao !== null && trim($observacao) !== '' ? trim($observacao) : null,
            'registrado_em' => now(),
        ]);
    }
}
