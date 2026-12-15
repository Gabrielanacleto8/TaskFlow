<?php

namespace App\Models;

use App\Enums\TipoDocumento;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ModeloDocumento extends Model
{
    use HasFactory;

    public const CREATED_AT = 'criado_em';

    public const UPDATED_AT = 'atualizado_em';

    protected $table = 'modelos_documentos';

    protected $fillable = ['nome', 'descricao', 'tipo', 'conteudo', 'conteudo_html', 'ativo', 'usuario_id'];

    protected function casts(): array
    {
        return [
            'tipo' => TipoDocumento::class,
            'conteudo' => 'array',
            'ativo' => 'boolean',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }

    public function scopeAtivos(Builder $consulta): void
    {
        $consulta->where('ativo', true);
    }
}
