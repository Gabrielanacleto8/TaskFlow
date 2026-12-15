<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImagemDemanda extends Model
{
    public const CREATED_AT = 'criado_em';

    public const UPDATED_AT = null;

    protected $table = 'imagens_demanda';

    protected $fillable = ['demanda_id', 'usuario_id', 'caminho', 'nome_original', 'tipo_mime', 'tamanho_em_bytes'];

    protected function casts(): array
    {
        return [
            'tamanho_em_bytes' => 'integer',
        ];
    }

    public function demanda(): BelongsTo
    {
        return $this->belongsTo(Demanda::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }
}
