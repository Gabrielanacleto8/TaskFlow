<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Fotografia imutável do documento no momento de uma publicação.
 */
class VersaoDocumento extends Model
{
    public const CREATED_AT = 'criado_em';

    public const UPDATED_AT = null;

    protected $table = 'versoes_documentos';

    protected $fillable = ['documento_id', 'numero', 'titulo', 'resumo', 'conteudo', 'conteudo_html', 'conteudo_texto', 'usuario_id', 'observacao'];

    protected function casts(): array
    {
        return ['conteudo' => 'array'];
    }

    public function documento(): BelongsTo
    {
        return $this->belongsTo(Documento::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }
}
