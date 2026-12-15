<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnexoDocumento extends Model
{
    public const CREATED_AT = 'criado_em';

    public const UPDATED_AT = null;

    protected $table = 'anexos_documentos';

    protected $fillable = ['documento_id', 'usuario_id', 'caminho', 'nome_original', 'tipo_mime', 'tamanho_em_bytes'];

    public function documento(): BelongsTo
    {
        return $this->belongsTo(Documento::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }

    public function eImagem(): bool
    {
        return str_starts_with($this->tipo_mime, 'image/');
    }

    public function podeSerExibidoNoNavegador(): bool
    {
        return in_array($this->tipo_mime, config('taskflow.documentacao.anexos.exibicao_no_navegador'), true);
    }

    public function tamanhoLegivel(): string
    {
        $bytes = $this->tamanho_em_bytes;

        return match (true) {
            $bytes >= 1048576 => number_format($bytes / 1048576, 1, ',', '.').' MB',
            $bytes >= 1024 => number_format($bytes / 1024, 0, ',', '.').' KB',
            default => $bytes.' B',
        };
    }
}
